<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Offer;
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
            'freeDeliveryThreshold' => \App\Support\PaymentSettings::freeDeliveryThreshold(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'offer_id' => ['required', 'integer', 'exists:offers,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ]);

        $offer = Offer::with(['shop', 'product'])->findOrFail($data['offer_id']);
        abort_unless($offer->isVisible(), 404);
        $product = $offer->product;

        $item = CartItem::firstOrNew([
            'user_id' => $request->user()->id,
            'offer_id' => $offer->id,
        ]);
        $quantity = max($offer->min_quantity, ($item->quantity ?? 0) + $data['quantity']);

        if ($quantity > $offer->stock) {
            return back()->with('error', "Stock insuffisant : {$offer->stock} {$product->unit} disponibles chez ce fournisseur.");
        }

        $item->quantity = $quantity;
        $item->save();

        return back()->with('success', "« {$product->name} » a été ajouté au panier ({$offer->shop->name}).");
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
