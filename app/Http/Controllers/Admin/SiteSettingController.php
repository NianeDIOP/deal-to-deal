<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\SettingChange;
use App\Models\User;
use App\Support\Notify;
use App\Support\Phone;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Paramètres du site, réservés au super administrateur : identité et contact,
 * ouverture du site et des inscriptions, règles de fonctionnement, serveur d'e-mails
 * et équipe d'administration. Mot de passe demandé, historique, e-mail aux super administrateurs.
 */
class SiteSettingController extends Controller
{
    private const PREFIXES = ['Site ·%', 'E-mails ·%', 'Équipe ·%', 'Google ·%'];

    public function edit(Request $request): Response
    {
        $contact = SiteSettings::contact();

        return Inertia::render('Admin/Settings/Site', [
            'site' => [
                'name' => SiteSettings::name(),
                'contact_email' => $contact['email'] ?? '',
                'contact_phone' => $contact['phone'] ?? '',
                'contact_whatsapp' => $contact['whatsapp'] ?? '',
                'address' => $contact['address'] ?? '',
                'hours' => $contact['hours'] ?? '',
                'company' => array_map(fn ($v) => $v ?? '', SiteSettings::company()),
                'social' => array_map(fn ($v) => $v ?? '', SiteSettings::social()),
                'signup_buyers' => SiteSettings::signupOpen('acheteur'),
                'signup_suppliers' => SiteSettings::signupOpen('fournisseur'),
                'maintenance' => SiteSettings::maintenance(),
                'maintenance_message' => Setting::value('site.maintenance_message') ?? '',
                'rules' => collect(SiteSettings::RULES)->mapWithKeys(fn ($r, $key) => [$key => SiteSettings::rule($key)]),
            ],
            'companyFields' => SiteSettings::COMPANY,
            'socialFields' => SiteSettings::SOCIAL,
            'rules' => collect(SiteSettings::RULES)->map(fn ($r, $key) => ['key' => $key, 'label' => $r[0], 'min' => $r[1], 'max' => $r[2]])->values(),
            'mail' => [
                'custom' => SiteSettings::mailCustom(),
                ...collect(SiteSettings::MAIL)->mapWithKeys(fn ($m, $key) => [$key => $m[1] ? '' : (SiteSettings::mail($key) ?? '')]),
                'password_hint' => SiteSettings::mailHint('password'),
                // Ce qui sert vraiment aujourd'hui : réglage ci-dessus, ou fichier .env du serveur.
                'current' => config('mail.default') === 'smtp'
                    ? 'Serveur '.config('mail.mailers.smtp.host').' (port '.config('mail.mailers.smtp.port').')'
                    : 'Aucun envoi réel : les e-mails sont seulement notés dans le journal du serveur ('.config('mail.default').').',
            ],
            'google' => [
                'client_id' => SiteSettings::google('client_id') ?? '',
                'secret_hint' => ($secret = SiteSettings::google('client_secret')) ? '••••'.mb_substr($secret, -4) : null,
                'redirect' => SiteSettings::googleRedirect(),
                'origin' => rtrim((string) config('app.url'), '/'),
                'ready' => SiteSettings::googleReady(),
                'feature_on' => \App\Support\Features::on('login_google'),
            ],
            'team' => User::where('role', Role::Admin)->orderByDesc('is_super_admin')->orderBy('name')->get()
                ->map(fn (User $u) => [
                    'id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'phone' => $u->phone,
                    'is_super_admin' => (bool) $u->is_super_admin, 'is_active' => (bool) $u->is_active,
                    'is_me' => $u->is($request->user()),
                ]),
            'myEmail' => $request->user()->email,
            'history' => SettingChange::with('user:id,name')
                ->where(fn ($q) => collect(self::PREFIXES)->each(fn ($p) => $q->orWhere('summary', 'like', $p)))
                ->latest('id')->take(15)->get()
                ->map(fn (SettingChange $c) => ['id' => $c->id, 'summary' => $c->summary, 'by' => $c->user?->name ?? 'Compte supprimé', 'at' => $c->created_at->toIso8601String()]),
        ]);
    }

    /** Identité, contact, ouverture du site et règles de fonctionnement. */
    public function update(Request $request): RedirectResponse
    {
        $rules = [];
        foreach (SiteSettings::RULES as $key => [$label, $min, $max]) {
            $rules["rules.{$key}"] = ['required', 'integer', "min:{$min}", "max:{$max}"];
        }
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'name' => ['required', 'string', 'max:60'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_whatsapp' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:160'],
            'hours' => ['nullable', 'string', 'max:120'],
            'signup_buyers' => ['boolean'],
            'signup_suppliers' => ['boolean'],
            'maintenance' => ['boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:500'],
            'company' => ['array'],
            'company.*' => ['nullable', 'string', 'max:80'],
            'social' => ['array'],
            'social.*' => ['nullable', 'url:https', 'max:255'],
            ...$rules,
        ], ['social.*.url' => 'Collez l\'adresse complète de la page, qui commence par https://.'], ['current_password' => 'mot de passe', 'name' => 'nom du site', 'contact_email' => 'e-mail de contact']);

        foreach (['contact_phone' => 'téléphone', 'contact_whatsapp' => 'WhatsApp'] as $field => $label) {
            if (filled($data[$field] ?? null)) {
                $phone = Phone::normalize($data[$field]);
                if ($phone === null || ($field === 'contact_whatsapp' && ! str_starts_with($phone, '7'))) {
                    throw ValidationException::withMessages([$field => "Indiquez un numéro sénégalais à 9 chiffres pour le {$label}, par exemple 77 123 45 67."]);
                }
                $data[$field] = Phone::format($phone);
            }
        }

        $bool = fn ($v) => ! empty($v) ? '1' : '0';
        $clean = fn ($v) => ($v = trim((string) $v)) === '' ? null : $v;
        $values = [
            'site.name' => trim($data['name']),
            'site.contact_email' => $clean($data['contact_email'] ?? null),
            'site.contact_phone' => $clean($data['contact_phone'] ?? null),
            'site.contact_whatsapp' => $clean($data['contact_whatsapp'] ?? null),
            'site.address' => $clean($data['address'] ?? null),
            'site.hours' => $clean($data['hours'] ?? null),
            'site.signup.acheteur' => $bool($data['signup_buyers'] ?? false),
            'site.signup.fournisseur' => $bool($data['signup_suppliers'] ?? false),
            'site.maintenance' => $bool($data['maintenance'] ?? false),
            'site.maintenance_message' => $clean($data['maintenance_message'] ?? null),
        ];
        foreach (SiteSettings::RULES as $key => $r) {
            $values["rules.{$key}"] = (string) (int) $data['rules'][$key];
        }
        $extra = [];
        foreach (['company' => SiteSettings::COMPANY, 'social' => SiteSettings::SOCIAL] as $group => $fields) {
            foreach ($fields as $key => $label) {
                $value = $clean($data[$group][$key] ?? null);
                if ((string) $value !== (string) Setting::value("site.{$group}.{$key}")) {
                    $extra[] = "Site · {$label} : ".($value ?? 'effacé');
                }
                $values["site.{$group}.{$key}"] = $value;
            }
        }

        $onOff = fn ($v) => $v === '1' ? 'ouvertes' : 'fermées';
        $labels = [
            'site.name' => ['Nom du site', null],
            'site.contact_email' => ['E-mail de contact', null],
            'site.contact_phone' => ['Téléphone de contact', null],
            'site.contact_whatsapp' => ['WhatsApp de contact', null],
            'site.address' => ['Adresse', null],
            'site.hours' => ['Horaires', null],
            'site.signup.acheteur' => ['Inscriptions des acheteurs', $onOff],
            'site.signup.fournisseur' => ['Inscriptions des fournisseurs', $onOff],
            'site.maintenance' => ['Site', fn ($v) => $v === '1' ? 'en pause' : 'ouvert'],
            'site.maintenance_message' => ['Message de pause', fn ($v) => $v ? 'modifié' : 'par défaut'],
        ];
        $old = [
            'site.name' => SiteSettings::name(),
            'site.signup.acheteur' => SiteSettings::signupOpen('acheteur') ? '1' : '0',
            'site.signup.fournisseur' => SiteSettings::signupOpen('fournisseur') ? '1' : '0',
            'site.maintenance' => SiteSettings::maintenance() ? '1' : '0',
        ];
        $changes = [];
        foreach ($labels as $key => [$label, $show]) {
            $before = (string) ($old[$key] ?? Setting::value($key));
            $after = (string) $values[$key];
            if ($before !== $after) {
                $show ??= fn ($v) => $v === '' ? 'vide' : $v;
                $changes[] = $key === 'site.maintenance_message'
                    ? "Site · {$label} : {$show($after)}"
                    : "Site · {$label} : {$show($before)} → {$show($after)}";
            }
        }
        foreach (SiteSettings::RULES as $key => [$label]) {
            if (SiteSettings::rule($key) !== (int) $values["rules.{$key}"]) {
                $changes[] = "Site · {$label} : ".SiteSettings::rule($key).' → '.$values["rules.{$key}"];
            }
        }

        $changes = [...$changes, ...$extra];

        return $this->save($request, $values, $changes, 'Paramètres du site modifiés', 'Paramètres du site enregistrés.');
    }

    /** Serveur d'envoi des e-mails (SMTP : OVHcloud, Brevo, etc.). */
    public function mail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'custom' => ['boolean'],
            'host' => ['nullable', 'required_if:custom,true', 'string', 'max:255'],
            'port' => ['nullable', 'required_if:custom,true', 'integer', 'min:1', 'max:65535'],
            'encryption' => ['nullable', Rule::in(['tls', 'ssl'])],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:500'],
            'from_address' => ['nullable', 'required_if:custom,true', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:60'],
        ], ['required_if' => 'Ce champ est nécessaire pour envoyer les e-mails par votre serveur.'],
            ['current_password' => 'mot de passe', 'host' => 'serveur SMTP', 'from_address' => 'adresse d\'expédition']);

        $values = ['mail.custom' => ! empty($data['custom']) ? '1' : '0'];
        $changes = [];
        if ($values['mail.custom'] !== (SiteSettings::mailCustom() ? '1' : '0')) {
            $changes[] = 'E-mails · Serveur d\'envoi : '.($values['mail.custom'] === '1' ? 'réglé ici' : 'celui du fichier .env');
        }
        foreach (SiteSettings::MAIL as $key => [$label, $secret]) {
            $value = trim((string) ($data[$key] ?? ''));
            if ($secret) {
                if ($value !== '') {
                    $values["mail.{$key}"] = Crypt::encryptString($value);
                    $changes[] = "E-mails · {$label} : nouveau mot de passe enregistré";
                }
            } elseif ($value !== (string) SiteSettings::mail($key)) {
                $values["mail.{$key}"] = $value === '' ? null : $value;
                $changes[] = "E-mails · {$label} : ".($value === '' ? 'effacé' : $value);
            }
        }

        return $this->save($request, $values, $changes, 'Serveur d\'e-mails modifié', 'Réglages des e-mails enregistrés.');
    }

    /** Clés « Connexion avec Google » (console Google Cloud → Identifiants → ID client OAuth). */
    public function google(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'client_id' => ['nullable', 'string', 'max:255', 'regex:/^[0-9A-Za-z\-]+\.apps\.googleusercontent\.com$/'],
            'client_secret' => ['nullable', 'string', 'max:255'],
            'clear' => ['boolean'],
        ], ['client_id.regex' => 'L\'ID client se termine par .apps.googleusercontent.com.'],
            ['current_password' => 'mot de passe', 'client_id' => 'ID client', 'client_secret' => 'code secret']);

        if (! empty($data['clear'])) {
            return $this->save($request, ['google.client_id' => null, 'google.client_secret' => null],
                ['Google · Connexion avec Google : clés effacées'], 'Connexion avec Google coupée', 'Clés Google effacées.');
        }
        $values = [];
        $changes = [];
        $id = trim((string) ($data['client_id'] ?? ''));
        if ($id !== (string) SiteSettings::google('client_id')) {
            $values['google.client_id'] = $id === '' ? null : $id;
            $changes[] = 'Google · ID client : '.($id === '' ? 'effacé' : $id);
        }
        $secret = trim((string) ($data['client_secret'] ?? ''));
        if ($secret !== '') {
            $values['google.client_secret'] = Crypt::encryptString($secret);
            $changes[] = 'Google · Code secret : nouveau code enregistré';
        }

        return $this->save($request, $values, $changes, 'Connexion avec Google modifiée', 'Clés Google enregistrées.');
    }

    /** E-mail d'essai, envoyé tout de suite (sans file d'attente) pour voir l'erreur éventuelle. */
    public function testMail(Request $request): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'email', 'max:255']], [], ['to' => 'adresse']);
        Mail::purge();

        try {
            Mail::raw('Ceci est un e-mail d\'essai de '.config('app.name').'. Si vous le lisez, l\'envoi des e-mails fonctionne.', function ($m) use ($data) {
                $m->to($data['to'])->subject('E-mail d\'essai · '.config('app.name'));
            });
        } catch (Throwable $e) {
            return back()->with('error', 'L\'envoi a échoué : '.mb_strimwidth($e->getMessage(), 0, 240, '…'));
        }

        return back()->with('success', config('mail.default') === 'smtp'
            ? "E-mail d'essai envoyé à {$data['to']}. Pensez à regarder dans les indésirables."
            : 'Aucun serveur d\'envoi réglé : l\'e-mail a seulement été noté dans le journal du serveur.');
    }

    private function save(Request $request, array $values, array $changes, string $title, string $done): RedirectResponse
    {
        if (! $changes) {
            return back()->with('success', 'Aucun changement.');
        }
        DB::transaction(function () use ($request, $values, $changes) {
            Setting::put($values);
            foreach ($changes as $summary) {
                SettingChange::create(['user_id' => $request->user()->id, 'summary' => $summary, 'ip' => $request->ip()]);
            }
        });
        // Les tâches d'arrière-plan relisent les réglages au redémarrage.
        try {
            Artisan::call('queue:restart');
        } catch (Throwable $e) {
            report($e);
        }
        Notify::siteSettingsChanged($request->user(), $title, $changes, '/admin/parametres/site');

        return back()->with('success', $done);
    }
}
