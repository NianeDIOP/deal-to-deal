<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Review;
use App\Support\ContactFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Réception de la commande, puis avis de l'acheteur sur chaque article livré.
 */
class ReviewController extends Controller
{
    /** « J'ai reçu ma commande » : l'acheteur confirme lui-même la livraison. */
    public function received(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);

        $confirmed = DB::transaction(function () use ($order) {
            $locked = Order::lockForUpdate()->findOrFail($order->id);
            $waiting = $locked->status === OrderStatus::Shipped
                || ($locked->status === OrderStatus::Delivered && $locked->received_at === null);
            if (! $waiting || $locked->dispute()->open()->exists()) {
                return false;
            }
            $locked->confirmReception();

            return true;
        });

        return $confirmed
            ? back()->with('success', 'Réception confirmée. Donnez votre avis : il aide les autres commerçants.')
            : back()->with('error', 'Cette commande n\'attend pas de confirmation.');
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
        abort_unless($order->status === OrderStatus::Delivered, 422, 'Vous pourrez donner votre avis après la livraison.');

        $data = $request->validate([
            'item_id' => ['required', 'integer', Rule::exists('order_items', 'id')->where('order_id', $order->id)],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], ['rating.required' => 'Choisissez une note, de 1 à 5 étoiles.'], ['rating' => 'note', 'comment' => 'commentaire']);

        $item = $order->items()->findOrFail($data['item_id']);
        $review = Review::firstOrNew(['order_item_id' => $item->id]);
        // Modifiable tant que le fournisseur n'a pas répondu : sa réponse porterait sur un autre texte.
        abort_if($review->reply !== null, 422, 'Le fournisseur a déjà répondu : cet avis ne peut plus être modifié.');

        [$comment, $masked] = ContactFilter::scan(trim((string) ($data['comment'] ?? '')));
        $review->fill([
            'buyer_id' => $order->buyer_id,
            'shop_id' => $order->shop_id,
            'product_id' => $item->product_id,
            'rating' => $data['rating'],
            'comment' => $comment !== '' ? $comment : null,
        ])->save();

        return back()->with('success', $masked
            ? 'Merci pour votre avis. Les coordonnées qu\'il contenait ont été masquées.'
            : 'Merci pour votre avis !');
    }
}
