<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderPresenter;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Support\PaymentSettings;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $volume = (int) Order::where('status', '!=', OrderStatus::Cancelled)->sum('subtotal');
        // La commission n'est acquise que sur les commandes livrées.
        // Ce qui a été remboursé après une réclamation en est retiré.
        $refunds = (int) Dispute::whereHas('order', fn ($q) => $q->where('status', OrderStatus::Delivered))
            ->join('orders', 'orders.id', '=', 'disputes.order_id')
            ->sum(DB::raw('CASE WHEN disputes.refund_amount > orders.subtotal THEN orders.subtotal ELSE disputes.refund_amount END'));
        $deliveredVolume = (int) Order::where('status', OrderStatus::Delivered)->sum('subtotal') - $refunds;
        // Chaque commande garde son taux (selon la catégorie de ses articles), figé quand elle a été passée.
        $refund = 'CASE WHEN COALESCE(disputes.refund_amount, 0) > orders.subtotal THEN orders.subtotal ELSE COALESCE(disputes.refund_amount, 0) END';
        $commission = (int) round((float) Order::where('orders.status', OrderStatus::Delivered)
            ->leftJoin('disputes', 'disputes.order_id', '=', 'orders.id')
            ->sum(DB::raw("(orders.subtotal - {$refund}) * COALESCE(orders.commission_rate, ".PaymentSettings::commissionRate().')')));

        return Inertia::render('Admin/Dashboard', [
            'stats' => [
                'volume' => $volume,
                'delivered_volume' => $deliveredVolume,
                'commission' => $commission,
                // Taux moyen réellement appliqué aux ventes livrées.
                'commission_rate' => $deliveredVolume > 0 ? round($commission / $deliveredVolume, 4) : PaymentSettings::commissionRate(),
                'disputes_open' => Dispute::open()->count(),
                'disputes_late' => Dispute::open()->where('deadline_at', '<', now())->count(),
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
