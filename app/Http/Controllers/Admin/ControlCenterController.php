<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Messaging\MessagingSettings;
use App\Models\Category;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SettingChange;
use App\Models\Shop;
use App\Models\User;
use App\Payments\Payments;
use App\Support\Features;
use App\Support\Notify;
use App\Support\PaymentSettings;
use App\Support\Seo;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Centre de contrôle du super administrateur : l'état de tout le site d'un coup d'œil,
 * et les interrupteurs qui ouvrent ou ferment chaque fonctionnalité.
 */
class ControlCenterController extends Controller
{
    public function index(): Response
    {
        $today = now()->toDateString();

        return Inertia::render('Admin/Control', [
            'features' => collect(Features::LIST)->map(fn ($f, $key) => [
                'key' => $key, 'label' => $f[0], 'help' => $f[1], 'group' => $f[2], 'on' => Features::on($key),
            ])->values(),
            'status' => [
                ['label' => 'Site', 'value' => SiteSettings::maintenance() ? 'En pause' : 'Ouvert', 'ok' => ! SiteSettings::maintenance(), 'href' => '/admin/parametres/site'],
                ['label' => 'Inscriptions', 'value' => match (true) {
                    SiteSettings::signupOpen('acheteur') && SiteSettings::signupOpen('fournisseur') => 'Ouvertes',
                    SiteSettings::signupOpen('acheteur') => 'Acheteurs seulement',
                    SiteSettings::signupOpen('fournisseur') => 'Fournisseurs seulement',
                    default => 'Fermées',
                }, 'ok' => SiteSettings::signupOpen('acheteur'), 'href' => '/admin/parametres/site'],
                ['label' => 'Paiement en ligne', 'value' => ! Payments::enabled() ? 'Non activé' : (PaymentSettings::mode() === 'live' ? 'Réel ('.ucfirst(PaymentSettings::provider()).')' : 'Mode test'), 'ok' => Payments::enabled() && PaymentSettings::mode() === 'live', 'href' => '/admin/parametres/paiement'],
                ['label' => 'WhatsApp et SMS', 'value' => ! (MessagingSettings::enabled('whatsapp') || MessagingSettings::enabled('sms')) ? 'Non activés' : (MessagingSettings::mode() === 'live' ? 'Envois réels' : 'Mode test'), 'ok' => MessagingSettings::mode() === 'live', 'href' => '/admin/parametres/messages'],
                ['label' => 'E-mails', 'value' => config('mail.default') === 'smtp' ? 'Envoyés' : 'Non envoyés (journal)', 'ok' => config('mail.default') === 'smtp', 'href' => '/admin/parametres/site'],
                ['label' => 'Moteurs de recherche', 'value' => Seo::indexing() ? 'Site indexé' : 'Indexation coupée', 'ok' => Seo::indexing(), 'href' => '/admin/referencement'],
            ],
            'counts' => [
                ['label' => 'Visites aujourd\'hui', 'value' => DB::table('page_views')->where('day', $today)->distinct()->count('visitor'), 'href' => '/admin/statistiques'],
                ['label' => 'Acheteurs', 'value' => User::where('role', Role::Buyer)->count(), 'href' => '/admin/utilisateurs?role=acheteur'],
                ['label' => 'Fournisseurs validés', 'value' => Shop::approved()->count(), 'href' => '/admin/fournisseurs'],
                ['label' => 'Boutiques à valider', 'value' => Shop::where('status', ShopStatus::Pending)->count(), 'href' => '/admin/fournisseurs', 'alert' => true],
                ['label' => 'Produits à modérer', 'value' => Product::where('status', ProductStatus::Pending)->count(), 'href' => '/admin/produits', 'alert' => true],
                ['label' => 'Réclamations ouvertes', 'value' => Dispute::open()->count(), 'href' => '/admin/reclamations', 'alert' => true],
                ['label' => 'Commandes aujourd\'hui', 'value' => Order::whereDate('created_at', $today)->count(), 'href' => '/admin/commandes'],
                ['label' => 'Catégories actives', 'value' => Category::active()->count().' / '.Category::count(), 'href' => '/admin/categories'],
            ],
        ]);
    }

    /** Ouvre ou ferme les fonctionnalités cochées. */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'features' => ['required', 'array'],
            'features.*' => ['boolean'],
        ], [], ['current_password' => 'mot de passe']);

        $values = [];
        $changes = [];
        foreach (Features::LIST as $key => [$label]) {
            if (! array_key_exists($key, $data['features'])) {
                continue;
            }
            $on = (bool) $data['features'][$key];
            if ($on !== Features::on($key)) {
                $values["feature.{$key}"] = $on ? '1' : '0';
                $changes[] = "Fonctionnalités · {$label} : ".($on ? 'ouverte' : 'fermée');
            }
        }
        if (! $changes) {
            return back()->with('success', 'Aucun changement.');
        }

        DB::transaction(function () use ($request, $values, $changes) {
            Setting::put($values);
            foreach ($changes as $summary) {
                SettingChange::create(['user_id' => $request->user()->id, 'summary' => $summary, 'ip' => $request->ip()]);
            }
        });
        Notify::siteSettingsChanged($request->user(), 'Fonctionnalités du site modifiées', $changes, '/admin/controle');

        return back()->with('success', count($changes) > 1 ? 'Fonctionnalités mises à jour.' : 'Fonctionnalité mise à jour.');
    }
}
