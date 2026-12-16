<?php

namespace App\Http\Controllers\Supplier;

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
            ],
            'stats' => [
                'revenue' => (int) $revenue,
                'orders_pending' => (clone $orders)->where('status', OrderStatus::Pending)->count(),
                'orders_total' => (clone $orders)->count(),
                'products_published' => $shop->products()->where('status', ProductStatus::Published)->count(),
                'products_pending' => $shop->products()->where('status', ProductStatus::Pending)->count(),
                'low_stock' => $shop->products()->whereColumn('stock', '<', 'min_quantity')->count(),
            ],
            'recentOrders' => $shop->orders()->with(['buyer:id,name,company_name,phone', 'items'])
                ->latest()->take(6)->get()->map(fn ($o) => OrderPresenter::summary($o)),
        ]);
    }
}
