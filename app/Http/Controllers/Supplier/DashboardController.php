<?php

namespace App\Http\Controllers\Supplier;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $shop = $request->user()->shop;

        $orders = $shop->orders();
        $revenue = (clone $orders)->where('status', '!=', OrderStatus::Cancelled)->sum('subtotal');

        return Inertia::render('Supplier/Dashboard', [
            'shop' => [
                ...$shop->only(['id', 'name', 'slug', 'city', 'description']),
                'status' => $shop->status->value,
                'status_label' => $shop->status->label(),
                // Ce qui manque à la présentation de la boutique.
                'missing' => array_keys(array_filter([
                    'présentation' => blank($shop->description),
                    'logo' => blank($shop->logo_path),
                    'quartier ou marché' => blank($shop->area),
                    'NINEA' => ! $shop->identityLocked() && blank($shop->ninea),
                ])),
            ],
            'stats' => [
                'revenue' => (int) $revenue,
                'orders_pending' => (clone $orders)->where('status', OrderStatus::Pending)->count(),
                'orders_total' => (clone $orders)->count(),
                // Offres en vente sur un produit publié, et offres dont la fiche attend la modération.
                'products_published' => $shop->offers()->where('status', OfferStatus::Active)
                    ->whereHas('product', fn ($q) => $q->where('status', ProductStatus::Published))->count(),
                'products_pending' => $shop->offers()
                    ->whereHas('product', fn ($q) => $q->where('status', ProductStatus::Pending))->count(),
                'low_stock' => $shop->offers()->whereColumn('stock', '<', 'min_quantity')->count(),
            ],
            'recentOrders' => $shop->orders()->with('items')
                ->latest()->take(6)->get()->map(fn ($o) => OrderPresenter::summary($o, OrderPresenter::FOR_SUPPLIER)),
        ]);
    }
}
