<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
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
        $status = $request->input('statut');

        $orders = Order::with(['buyer:id,name,company_name,phone', 'shop:id,name,city', 'items'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->input('q'), fn ($q, $term) => $q->where('reference', 'like', "%{$term}%"))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Order $o) => OrderPresenter::summary($o));

        return Inertia::render('Admin/Orders', [
            'orders' => $orders,
            'filters' => ['statut' => $status, 'q' => $request->input('q')],
            'statuses' => collect(OrderStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }
}
