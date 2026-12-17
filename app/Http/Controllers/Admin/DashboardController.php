<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderPresenter;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $volume = (int) Order::where('status', '!=', OrderStatus::Cancelled)->sum('subtotal');
        // La commission n'est acquise que sur les commandes livrées.
        $deliveredVolume = (int) Order::where('status', OrderStatus::Delivered)->sum('subtotal');

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'volume' => $volume,
                'delivered_volume' => $deliveredVolume,
                'commission' => (int) round($deliveredVolume * config('marketplace.commission_rate')),
                'commission_rate' => config('marketplace.commission_rate'),
                'orders' => Order::count(),
                'orders_pending' => Order::where('status', OrderStatus::Pending)->count(),
                'buyers' => User::where('role', Role::Buyer)->count(),
                'suppliers' => Shop::where('status', ShopStatus::Approved)->count(),
                'suppliers_pending' => Shop::where('status', ShopStatus::Pending)->count(),
                'products_published' => Product::where('status', ProductStatus::Published)->count(),
                'products_pending' => Product::where('status', ProductStatus::Pending)->count(),
            ],
            'recentOrders' => Order::with(['buyer:id,name,company_name,phone', 'shop:id,name,city', 'items'])
                ->latest()->take(8)->get()->map(fn ($o) => OrderPresenter::summary($o)),
        ]);
    }
}
