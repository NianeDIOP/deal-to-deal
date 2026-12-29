<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Setting;
use App\Models\SettingChange;
use App\Payments\Payments;
use App\Support\Commissions;
use App\Support\Notify;
use App\Support\PaymentSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Réglages des paiements et des frais, par le super administrateur.
 * Les clés secrètes sont chiffrées et ne reviennent jamais vers la page :
 * on n'en montre que les 4 derniers caractères. Chaque enregistrement demande
 * le mot de passe, est noté dans l'historique et signalé par e-mail.
 */
class PaymentSettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Admin/Settings/Payment', [
            'settings' => [
                'provider' => PaymentSettings::provider(),
                'mode' => PaymentSettings::mode(),
                'methods' => array_map(fn (PaymentMethod $m) => $m->value, PaymentSettings::enabledMethods()),
                'cod_max' => PaymentSettings::cashOnDeliveryMax(),
                'commission_percent' => round(PaymentSettings::commissionRate() * 100, 2),
                'delivery_fee' => PaymentSettings::deliveryFee(),
                'free_delivery_threshold' => PaymentSettings::freeDeliveryThreshold(),
                // Taux propre à chaque catégorie, en %. Vide : elle prend celui de sa catégorie parente, puis le taux général.
                'category_commissions' => Category::pluck('commission_rate', 'id')
                    ->map(fn ($rate) => $rate === null ? null : round($rate * 100, 2)),
            ],
            'categories' => Category::roots()->with('children:id,parent_id,name,position')->get(['id', 'name', 'position'])
                ->map(fn (Category $c) => [
                    'id' => $c->id, 'name' => $c->name,
                    'children' => $c->children->map(fn (Category $child) => ['id' => $child->id, 'name' => $child->name])->values(),
                ]),
            'providers' => collect(PaymentSettings::PROVIDERS)->map(fn ($label, $value) => [
                'value' => $value,
                'label' => $label,
                'keys' => collect(PaymentSettings::KEYS[$value] ?? [])->map(fn ($keyLabel, $key) => [
                    'name' => $key, 'label' => $keyLabel, 'hint' => PaymentSettings::secretHint($value, $key),
                ])->values(),
            ])->values(),
            'methods' => collect(PaymentMethod::cases())->map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()]),
            'notifyUrls' => ['paydunya' => Payments::notificationUrl('paydunya'), 'paytech' => Payments::notificationUrl('paytech')],
            'simulator' => ! app()->isProduction() && config('marketplace.payment_simulator'),
            'httpsWarning' => ! str_starts_with((string) config('app.url'), 'https://'),
            'history' => SettingChange::with('user:id,name')->where('summary', 'not like', 'Messages%')->where('summary', 'not like', 'Site ·%')->where('summary', 'not like', 'E-mails ·%')->where('summary', 'not like', 'Équipe ·%')->latest('id')->take(15)->get()->map(fn (SettingChange $c) => [
                'id' => $c->id, 'summary' => $c->summary, 'by' => $c->user?->name ?? 'Compte supprimé', 'at' => $c->created_at->toIso8601String(),
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $keyRules = [];
        foreach (PaymentSettings::KEYS as $provider => $keys) {
            foreach (array_keys($keys) as $key) {
                $keyRules["keys.{$provider}.{$key}"] = ['nullable', 'string', 'max:500'];
            }
        }
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'provider' => ['required', Rule::in(array_keys(PaymentSettings::PROVIDERS))],
            'mode' => ['required', Rule::in(['test', 'live'])],
            'methods' => ['required', 'array', 'min:1'],
            'methods.*' => [Rule::enum(PaymentMethod::class)],
            'cod_max' => ['required', 'integer', 'min:0', 'max:100000000'],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'delivery_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'free_delivery_threshold' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'category_commissions' => ['nullable', 'array'],
            'category_commissions.*' => ['nullable', 'numeric', 'min:0', 'max:50'],
            ...$keyRules,
        ], [
            'methods.required' => 'Gardez au moins un moyen de paiement.',
            'methods.min' => 'Gardez au moins un moyen de paiement.',
        ], [
            'current_password' => 'mot de passe', 'provider' => 'agrégateur', 'mode' => 'mode', 'methods' => 'moyens de paiement',
            'cod_max' => 'plafond du paiement à la livraison', 'commission_percent' => 'commission', 'delivery_fee' => 'frais de livraison',
            'free_delivery_threshold' => 'seuil de livraison offerte', 'category_commissions.*' => 'commission de la catégorie',
        ]);

        // Clés saisies. Un champ laissé vide garde la clé déjà enregistrée.
        $newKeys = [];
        foreach (PaymentSettings::KEYS as $provider => $keys) {
            foreach ($keys as $key => $label) {
                $value = trim((string) data_get($data, "keys.{$provider}.{$key}"));
                if ($value !== '') {
                    $newKeys["payment.{$provider}.{$key}"] = [$value, $label.' '.PaymentSettings::PROVIDERS[$provider]];
                }
            }
        }
        $provider = $data['provider'];
        $missing = [];
        foreach (PaymentSettings::KEYS[$provider] ?? [] as $key => $label) {
            if (! isset($newKeys["payment.{$provider}.{$key}"]) && ! PaymentSettings::secret($provider, $key)) {
                $missing["keys.{$provider}.{$key}"] = "Saisissez la {$label} pour activer ".PaymentSettings::PROVIDERS[$provider].'.';
            }
        }
        if ($missing) {
            throw ValidationException::withMessages($missing);
        }
        if ($data['mode'] === 'live' && $provider === 'manuel') {
            throw ValidationException::withMessages(['mode' => 'Choisissez d\'abord un agrégateur pour passer aux vrais paiements.']);
        }

        $methods = array_values(array_filter(array_column(PaymentMethod::cases(), 'value'), fn ($v) => in_array($v, $data['methods'], true)));
        $values = [
            'payment.provider' => $provider,
            'payment.mode' => $data['mode'],
            'payment.methods' => json_encode($methods),
            'payment.cod_max' => (int) $data['cod_max'],
            'fees.commission_rate' => round($data['commission_percent'] / 100, 4),
            'fees.delivery_fee' => (int) $data['delivery_fee'],
            'fees.free_delivery_threshold' => (int) $data['free_delivery_threshold'],
        ];
        $categoryRates = $this->categoryRates($data['category_commissions'] ?? null);
        $changes = [...$this->describe($values, array_column($newKeys, 1)), ...$this->describeCategoryRates($categoryRates)];
        if (! $changes) {
            return back()->with('success', 'Aucun changement.');
        }

        DB::transaction(function () use ($request, $values, $newKeys, $changes, $categoryRates) {
            Setting::put([...$values, ...array_map(fn (array $k) => Crypt::encryptString($k[0]), $newKeys)]);
            foreach ($categoryRates as $id => $rate) {
                Category::whereKey($id)->update(['commission_rate' => $rate]);
            }
            foreach ($changes as $summary) {
                SettingChange::create(['user_id' => $request->user()->id, 'summary' => $summary, 'ip' => $request->ip()]);
            }
        });
        Notify::paymentSettingsChanged($request->user(), $changes);

        return back()->with('success', 'Paramètres enregistrés.');
    }

    /**
     * Taux par catégorie envoyés par la page, en fraction (0.075), seulement ceux qui changent.
     * Absents de la requête : rien ne change. Vide : la catégorie reprend le taux hérité.
     *
     * @return array<int, float|null>
     */
    private function categoryRates(?array $percents): array
    {
        if ($percents === null) {
            return [];
        }
        $current = Category::pluck('commission_rate', 'id');
        $changed = [];
        foreach ($percents as $id => $percent) {
            if (! $current->has($id)) {
                throw ValidationException::withMessages(['category_commissions' => 'Une des catégories n\'existe plus. Rechargez la page.']);
            }
            $rate = ($percent === null || $percent === '') ? null : round($percent / 100, 4);
            $old = $current[$id] === null ? null : round((float) $current[$id], 4);
            if ($rate !== $old) {
                $changed[(int) $id] = $rate;
            }
        }

        return $changed;
    }

    /** « Commission Chaussures : taux général → 7 % ». */
    private function describeCategoryRates(array $changed): array
    {
        if (! $changed) {
            return [];
        }
        $categories = Category::with('parent:id,name')->findMany(array_keys($changed))->keyBy('id');
        // Sans taux propre, la catégorie suit sa parente ou le taux général, même s'ils changent plus tard.
        $inherited = fn (Category $c) => $c->parent ? "taux de {$c->parent->name}" : 'taux général';

        return collect($changed)->map(function (?float $rate, int $id) use ($categories, $inherited) {
            $category = $categories[$id];
            $old = $category->commission_rate !== null ? Commissions::percent($category->commission_rate) : $inherited($category);
            $new = $rate !== null ? Commissions::percent($rate) : $inherited($category);

            return "Commission {$category->name} : {$old} → {$new}";
        })->values()->all();
    }

    /** Phrases lisibles pour l'historique : avant → après. */
    private function describe(array $values, array $replacedKeys): array
    {
        $money = fn ($v) => number_format((int) $v, 0, ',', ' ').' FCFA';
        $old = [
            'payment.provider' => PaymentSettings::provider(),
            'payment.mode' => PaymentSettings::mode(),
            'payment.methods' => json_encode(array_map(fn (PaymentMethod $m) => $m->value, PaymentSettings::enabledMethods())),
            'payment.cod_max' => PaymentSettings::cashOnDeliveryMax(),
            'fees.commission_rate' => round(PaymentSettings::commissionRate(), 4),
            'fees.delivery_fee' => PaymentSettings::deliveryFee(),
            'fees.free_delivery_threshold' => PaymentSettings::freeDeliveryThreshold(),
        ];
        $format = [
            'payment.provider' => ['Agrégateur', fn ($v) => PaymentSettings::PROVIDERS[$v]],
            'payment.mode' => ['Mode', fn ($v) => $v === 'live' ? 'vrais paiements' : 'test'],
            'payment.methods' => ['Moyens proposés', fn ($v) => implode(', ', array_map(fn ($m) => PaymentMethod::from($m)->label(), json_decode($v, true)))],
            'payment.cod_max' => ['Plafond du paiement à la livraison', fn ($v) => (int) $v ? $money($v) : 'aucun'],
            'fees.commission_rate' => ['Commission', fn ($v) => str_replace('.', ',', (string) round($v * 100, 2)).' %'],
            'fees.delivery_fee' => ['Frais de livraison', $money],
            'fees.free_delivery_threshold' => ['Livraison offerte dès', fn ($v) => (int) $v ? $money($v) : 'jamais'],
        ];
        $lines = [];
        foreach ($format as $key => [$label, $show]) {
            if ((string) $old[$key] !== (string) $values[$key]) {
                $lines[] = "{$label} : {$show($old[$key])} → {$show($values[$key])}";
            }
        }
        foreach ($replacedKeys as $label) {
            $lines[] = "{$label} : nouvelle clé enregistrée";
        }

        return $lines;
    }
}
