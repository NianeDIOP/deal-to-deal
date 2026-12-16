<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Cart/Index', [
            'cart' => (new Cart($request->user()))->summary(),
            'freeDeliveryThreshold' => config('marketplace.free_delivery_threshold'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $product = Product::with('shop')->findOrFail($data['product_id']);
        abort_unless($product->isVisible(), 404);

        $item = CartItem::firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);
        $quantity = max($product->min_quantity, ($item->quantity ?? 0) + $data['quantity']);

        if ($quantity > $product->stock) {
            return back()->with('error', "Stock insuffisant : {$product->stock} {$product->unit} disponibles.");
        }

        $item->quantity = $quantity;
        $item->save();

        return back()->with('success', "« {$product->name} » a été ajouté au panier.");
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 404);

        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $item->update(['quantity' => $data['quantity']]);

        return back();
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        $item->delete();

        return back()->with('success', 'Article retiré du panier.');
    }
}
