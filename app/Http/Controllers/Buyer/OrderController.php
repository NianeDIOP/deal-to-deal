<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderPresenter;
use App\Models\Order;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $orders = $request->user()->orders()
            ->with(['shop:id,name,city', 'items.review'])
            ->latest()
            ->paginate(15)
            ->through(fn (Order $o) => OrderPresenter::summary($o, OrderPresenter::FOR_BUYER));

        return Inertia::render('Orders/Index', ['orders' => $orders]);
    }

    public function show(Request $request, Order $order): Response
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
        $order->load(['shop', 'items.product.category', 'items.review']);

        return Inertia::render('Orders/Show', ['order' => OrderPresenter::detail($order, OrderPresenter::FOR_BUYER)]);
    }
}
