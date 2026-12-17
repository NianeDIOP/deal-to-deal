<?php

namespace App\Http\Controllers\Supplier;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderPresenter;
use App\Models\Order;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->input('statut');

        $orders = $request->user()->shop->orders()
            ->with('items')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Order $o) => OrderPresenter::summary($o, OrderPresenter::FOR_SUPPLIER));

        return Inertia::render('Supplier/Orders/Index', [
            'orders' => $orders,
            'filters' => ['statut' => $status],
            'statuses' => collect(OrderStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        abort_unless($order->shop_id === $request->user()->shop->id, 404);
        $order->load(['items.product.category', 'items.review', 'shop']);

        return Inertia::render('Supplier/Orders/Show', [
            'order' => OrderPresenter::detail($order, OrderPresenter::FOR_SUPPLIER),
            'nextStatuses' => collect($order->dispute?->isOpen() ? [] : $order->status->nextForSupplier())
                ->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->shop_id === $request->user()->shop->id, 404);

        abort_if($order->dispute()->open()->exists(), 422, 'Une réclamation est en cours : la commande est bloquée jusqu\'à la décision.');

        $allowed = array_map(fn ($s) => $s->value, $order->status->nextForSupplier());
        $data = $request->validate(['status' => ['required', Rule::in($allowed)]]);

        $newStatus = OrderStatus::from($data['status']);

        // Une commande annulée remet le stock en vente.
        if ($newStatus === OrderStatus::Cancelled) {
            foreach ($order->items()->with('offer')->get() as $item) {
                $item->offer?->increment('stock', $item->quantity);
                $item->offer?->decrement('sold_count', min($item->quantity, $item->offer->sold_count));
            }
        }

        $order->moveTo($newStatus);
        Notify::orderMoved($order);

        return back()->with('success', "Commande {$order->reference} : {$newStatus->label()}.");
    }
}
