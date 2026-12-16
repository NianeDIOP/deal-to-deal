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
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role->value,
                    'role_label' => $user->role->label(),
                    'company_name' => $user->company_name,
                    'shop_status' => $user->isSupplier() ? $user->shop?->status?->value : null,
                ] : null,
            ],
            'cartCount' => fn () => $user && $user->isBuyer() ? $user->cartItems()->count() : 0,
            'menuCategories' => fn () => Category::roots()->active()
                ->get(['id', 'name', 'slug', 'icon']),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ];
    }
}
