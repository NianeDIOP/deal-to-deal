<?php

namespace App\Http\Middleware;

use App\Models\Category;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            // Coordonnées et ouverture des inscriptions, réglées par le super administrateur.
            'site' => fn () => [
                ...\App\Support\SiteSettings::contact(),
                'signup' => [
                    'acheteur' => \App\Support\SiteSettings::signupOpen('acheteur'),
                    'fournisseur' => \App\Support\SiteSettings::signupOpen('fournisseur'),
                ],
                'maintenance' => \App\Support\SiteSettings::maintenance(),
                'company' => \App\Support\SiteSettings::company(),
                'social' => array_filter(\App\Support\SiteSettings::social()),
            ],
            // Fonctionnalités ouvertes ou coupées depuis le centre de contrôle.
            'features' => fn () => \App\Support\Features::states(),
            // Façons de se connecter proposées en plus du mot de passe.
            'authOptions' => fn () => $user ? null : [
                'code' => \App\Support\LoginCode::available(),
                'google' => \App\Support\SiteSettings::googleReady(),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'email_verified' => (bool) $user->email_verified_at,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'is_super_admin' => $user->isSuperAdmin(),
                    'company_name' => $user->company_name,
                    'city' => $user->city,
                    'shop_status' => $user->isSupplier() ? $user->shop?->status?->value : null,
                ] : null,
            ],
            'cartCount' => fn () => $user && $user->isBuyer() ? $user->cartItems()->count() : 0,
            'cartTotal' => fn () => $user && $user->isBuyer() && $user->cartItems()->exists()
                ? (new \App\Support\Cart($user))->summary()['subtotal']
                : 0,
            // Demandes de devis ouvertes auxquelles le fournisseur n'a pas encore répondu (pastille du menu).
            'quotesToAnswer' => fn () => $user && $user->isSupplier() && $user->shop
                ? \App\Http\Controllers\Supplier\QuoteRequestController::pendingCount($user->shop)
                : 0,
            'reviewsToAnswer' => fn () => $user && $user->isSupplier() && $user->shop
                ? \App\Http\Controllers\Supplier\ReviewController::unansweredCount($user->shop)
                : 0,
            // Réclamations qui attendent ce fournisseur, ou l'équipe pour un administrateur.
            'disputesToHandle' => fn () => match (true) {
                (bool) $user?->isAdmin() => \App\Models\Dispute::open()->count(),
                $user?->isSupplier() && $user->shop => \App\Models\Dispute::where(['shop_id' => $user->shop->id, 'status' => \App\Enums\DisputeStatus::AwaitingSupplier])->count(),
                default => 0,
            },
            // Fournisseurs dont des ventes sont prêtes à être soldées (pastille du menu de l'administration).
            'payoutsToMake' => fn () => $user?->isAdmin()
                ? \App\Models\Order::readyForPayout()->distinct()->count('shop_id')
                : 0,
            'unreadMessages' => fn () => $user && ($user->isBuyer() || $user->isSupplier()) ? \App\Models\Conversation::unreadFor($user) : 0,
            'menuCategories' => fn () => Category::roots()->active()
                ->get(['id', 'name', 'slug', 'icon']),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
