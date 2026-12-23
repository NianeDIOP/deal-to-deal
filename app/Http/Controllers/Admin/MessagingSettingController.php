<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Messaging\Messenger;
use App\Messaging\MessagingSettings;
use App\Messaging\Templates;
use App\Models\OutboundMessage;
use App\Models\Setting;
use App\Models\SettingChange;
use App\Support\Notify;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Messages WhatsApp et SMS : clés des services, mode test ou réel, message d'essai
 * et journal des envois avec leur coût estimé. Réservé au super administrateur.
 * Comme pour les paiements : mot de passe demandé, historique, e-mail aux super administrateurs.
 */
class MessagingSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        $month = OutboundMessage::where('created_at', '>=', now()->startOfMonth())->get(['channel', 'status', 'segments']);

        return Inertia::render('Admin/Settings/Messages', [
            'settings' => [
                'mode' => MessagingSettings::mode(),
                'whatsapp' => MessagingSettings::enabled('whatsapp'),
                'sms' => MessagingSettings::enabled('sms'),
                'sender_name' => MessagingSettings::senderName() ?? '',
            ],
            'keys' => collect(MessagingSettings::KEYS)->map(fn (array $keys, string $channel) => collect($keys)->map(fn (array $k, string $name) => [
                'name' => $name, 'label' => $k[0], 'secret' => $k[1],
                // Une clé secrète n'est jamais renvoyée : seulement ses 4 derniers caractères.
                'value' => $k[1] ? '' : (MessagingSettings::key($channel, $name) ?? ''),
                'hint' => $k[1] ? MessagingSettings::hint($channel, $name) : null,
            ])->values()),
            'configured' => ['whatsapp' => MessagingSettings::configured('whatsapp'), 'sms' => MessagingSettings::configured('sms')],
            'templates' => collect(Templates::ALL)->map(fn (array $t, string $name) => [
                'name' => $name, 'label' => $t['label'], 'text' => $t['text'], 'important' => $t['important'],
            ])->values(),
            'month' => collect(Messenger::CHANNELS)->map(fn (string $label, string $channel) => [
                'channel' => $channel, 'label' => $label,
                'sent' => $month->where('channel', $channel)->where('status', OutboundMessage::SENT)->count(),
                'failed' => $month->where('channel', $channel)->where('status', OutboundMessage::FAILED)->count(),
                'simulated' => $month->where('channel', $channel)->where('status', OutboundMessage::SIMULATED)->count(),
                'cost' => (int) round($month->where('channel', $channel)->where('status', OutboundMessage::SENT)
                    ->sum(fn ($m) => $channel === 'sms' ? $m->segments * config('messaging.cost.sms') : config('messaging.cost.whatsapp'))),
            ])->values(),
            'costs' => config('messaging.cost'),
            'journal' => OutboundMessage::with('user:id,name,role')->latest('id')->take(40)->get()->map(fn (OutboundMessage $m) => [
                'id' => $m->id, 'channel' => $m->channel, 'to' => Phone::format($m->to), 'template' => $m->template,
                'body' => $m->body, 'status' => $m->status, 'segments' => $m->segments, 'error' => $m->error,
                'user' => $m->user?->name, 'at' => $m->created_at->toIso8601String(),
            ]),
            'myPhone' => $request->user()->login_phone ? Phone::format($request->user()->login_phone) : '',
            'history' => SettingChange::with('user:id,name')->where('summary', 'like', 'Messages%')->latest('id')->take(10)->get()
                ->map(fn (SettingChange $c) => ['id' => $c->id, 'summary' => $c->summary, 'by' => $c->user?->name ?? 'Compte supprimé', 'at' => $c->created_at->toIso8601String()]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (MessagingSettings::KEYS as $channel => $keys) {
            foreach (array_keys($keys) as $key) {
                $rules["keys.{$channel}.{$key}"] = ['nullable', 'string', 'max:1000'];
            }
        }
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'mode' => ['required', Rule::in(['test', 'live'])],
            'whatsapp' => ['boolean'],
            'sms' => ['boolean'],
            // Nom affiché sur le SMS : 11 caractères au plus, lettres et chiffres (règle des opérateurs).
            'sender_name' => ['nullable', 'string', 'max:11', 'regex:/^[A-Za-z0-9 ]+$/'],
            ...$rules,
        ], ['sender_name.regex' => 'Le nom de l\'expéditeur ne peut contenir que des lettres, des chiffres et des espaces.'],
            ['current_password' => 'mot de passe', 'sender_name' => 'nom de l\'expéditeur']);

        // Clés saisies. Un champ secret laissé vide garde la clé enregistrée.
        $values = [
            'messaging.mode' => $data['mode'],
            'messaging.whatsapp.enabled' => ! empty($data['whatsapp']) ? '1' : '0',
            'messaging.sms.enabled' => ! empty($data['sms']) ? '1' : '0',
            'messaging.sms.sender_name' => trim((string) ($data['sender_name'] ?? '')) ?: null,
        ];
        $replaced = [];
        foreach (MessagingSettings::KEYS as $channel => $keys) {
            foreach ($keys as $key => [$label, $secret]) {
                $value = trim((string) data_get($data, "keys.{$channel}.{$key}"));
                if ($key === 'sender' && $value !== '') {
                    $value = Phone::normalize($value) ?? throw ValidationException::withMessages(["keys.sms.sender" => 'Indiquez le numéro sénégalais à 9 chiffres du compte Orange Developer.']);
                }
                if ($secret) {
                    if ($value !== '') {
                        $values["messaging.{$channel}.{$key}"] = Crypt::encryptString($value);
                        $replaced[] = "{$label} : nouvelle clé enregistrée";
                    }
                } elseif ($value !== (string) MessagingSettings::key($channel, $key)) {
                    $values["messaging.{$channel}.{$key}"] = $value ?: null;
                    $replaced[] = "{$label} : ".($value ?: 'effacé');
                }
            }
        }

        // Vrais envois : chaque canal allumé doit avoir toutes ses clés.
        if ($data['mode'] === 'live') {
            foreach (Messenger::CHANNELS as $channel => $label) {
                if ($values["messaging.{$channel}.enabled"] !== '1') {
                    continue;
                }
                foreach (MessagingSettings::KEYS[$channel] as $key => [$keyLabel]) {
                    if (! isset($values["messaging.{$channel}.{$key}"]) && ! MessagingSettings::key($channel, $key)) {
                        throw ValidationException::withMessages(["keys.{$channel}.{$key}" => "Saisissez « {$keyLabel} » pour envoyer de vrais messages {$label}."]);
                    }
                    if (array_key_exists("messaging.{$channel}.{$key}", $values) && $values["messaging.{$channel}.{$key}"] === null) {
                        throw ValidationException::withMessages(["keys.{$channel}.{$key}" => "« {$keyLabel} » est nécessaire pour envoyer de vrais messages {$label}."]);
                    }
                }
            }
        }

        $changes = $this->describe($values, $replaced);
        if (! $changes) {
            return back()->with('success', 'Aucun changement.');
        }
        DB::transaction(function () use ($request, $values, $changes) {
            Setting::put($values);
            foreach ($changes as $summary) {
                SettingChange::create(['user_id' => $request->user()->id, 'summary' => $summary, 'ip' => $request->ip()]);
            }
        });
        Notify::messagingSettingsChanged($request->user(), $changes);

        return back()->with('success', 'Paramètres des messages enregistrés.');
    }

    /** Message d'essai, qui part vraiment, même en mode test : vers le numéro choisi, par le canal choisi. */
    public function test(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'channel' => ['required', Rule::in(array_keys(Messenger::CHANNELS))],
            'phone' => ['required', 'string', 'max:30'],
        ]);
        $phone = Phone::normalize($data['phone']);
        if ($phone === null || ! str_starts_with($phone, '7')) {
            throw ValidationException::withMessages(['phone' => 'Indiquez un numéro de mobile sénégalais, par exemple 77 123 45 67.']);
        }
        if (! MessagingSettings::enabled($data['channel'])) {
            throw ValidationException::withMessages(['channel' => 'Activez d\'abord ce canal et enregistrez.']);
        }

        $record = Messenger::send($phone, 'essai', [now()->locale('fr')->isoFormat('D MMMM à HH:mm')], $request->user(), force: true, only: $data['channel']);

        return $record?->status === OutboundMessage::SENT
            ? back()->with('success', 'Message d\'essai envoyé. Vérifiez le téléphone.')
            : back()->with('error', 'L\'envoi a échoué : '.($record?->error ?? 'canal indisponible').'.');
    }

    private function describe(array $values, array $replaced): array
    {
        $label = fn (string $v) => $v === '1' ? 'activé' : 'coupé';
        $old = [
            'messaging.mode' => MessagingSettings::mode(),
            'messaging.whatsapp.enabled' => MessagingSettings::enabled('whatsapp') ? '1' : '0',
            'messaging.sms.enabled' => MessagingSettings::enabled('sms') ? '1' : '0',
            'messaging.sms.sender_name' => MessagingSettings::senderName(),
        ];
        $format = [
            'messaging.mode' => ['Mode', fn ($v) => $v === 'live' ? 'vrais envois' : 'test (rien ne part)'],
            'messaging.whatsapp.enabled' => ['WhatsApp', $label],
            'messaging.sms.enabled' => ['SMS', $label],
            'messaging.sms.sender_name' => ['Nom de l\'expéditeur SMS', fn ($v) => $v ?: 'numéro'],
        ];
        $lines = [];
        foreach ($format as $key => [$name, $show]) {
            if ((string) $old[$key] !== (string) $values[$key]) {
                $lines[] = "Messages · {$name} : {$show((string) $old[$key])} → {$show((string) $values[$key])}";
            }
        }

        return [...$lines, ...array_map(fn ($r) => "Messages · {$r}", $replaced)];
    }
}
