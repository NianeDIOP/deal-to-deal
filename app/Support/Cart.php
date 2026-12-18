<?php

namespace App\Support;

use App\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Calcule le contenu du panier d'un acheteur, regroupé par fournisseur.
 * Chaque ligne porte sur une offre : le produit d'un fournisseur donné.
 */
class Cart
{
    public function __construct(private readonly User $user)
    {
    }

    /** @return Collection<int, CartItem> */
    public function items(): Collection
    {
        return $this->user->cartItems()
            ->with(['offer.shop', 'offer.priceTiers', 'offer.product.category'])
            ->latest()
            ->get()
            ->filter(fn (CartItem $item) => $item->offer && $item->offer->isVisible())
            ->values();
    }

    public static function deliveryFeeFor(int $subtotal): int
    {
        $threshold = PaymentSettings::freeDeliveryThreshold();

        return $threshold > 0 && $subtotal >= $threshold ? 0 : PaymentSettings::deliveryFee();
    }

    /** Données du panier prêtes pour l'affichage et la validation. */
    public function summary(): array
    {
        $groups = $this->items()
            ->groupBy(fn (CartItem $item) => $item->offer->shop_id)
            ->map(function (Collection $items) {
                $shop = $items->first()->offer->shop;
                $lines = $items->map(function (CartItem $item) {
                    $offer = $item->offer;
                    $product = $offer->product;
                    $unitPrice = $offer->unitPriceFor($item->quantity);
                    $errors = [];
                    if ($item->quantity < $offer->min_quantity) {
                        $errors[] = "Minimum de commande : {$offer->min_quantity} {$product->unit}.";
                    }
                    if ($item->quantity > $offer->stock) {
                        $errors[] = "Stock disponible : {$offer->stock} {$product->unit}.";
                    }

                    return [
                        'id' => $item->id,
                        'offer_id' => $offer->id,
                        'quantity' => $item->quantity,
                        'unit_price' => $unitPrice,
                        'promo_percent' => $offer->hasPromo() ? $offer->promo_percent : null,
                        'line_total' => $unitPrice * $item->quantity,
                        'errors' => $errors,
                        // Le produit tel que la ligne l'affiche, avec les conditions de l'offre choisie.
                        'product' => [
                            'id' => $product->id,
                            'name' => $product->name,
                            'slug' => $product->slug,
                            'unit' => $product->unit,
                            'price' => $offer->discounted($offer->price),
                            'min_quantity' => $offer->min_quantity,
                            'stock' => $offer->stock,
                            'image_url' => $product->image_url,
                            'category_icon' => $product->category?->icon,
                            'price_tiers' => $offer->finalTiers(),
                        ],
                    ];
                })->values();

                $subtotal = (int) $lines->sum('line_total');
                $deliveryFee = self::deliveryFeeFor($subtotal);

                return [
                    'shop' => ['id' => $shop->id, 'name' => $shop->name, 'city' => $shop->city],
                    'lines' => $lines,
                    'subtotal' => $subtotal,
                    'delivery_fee' => $deliveryFee,
                    'total' => $subtotal + $deliveryFee,
                ];
            })->values();

        return [
            'groups' => $groups,
            'count' => (int) $groups->sum(fn ($g) => count($g['lines'])),
            'subtotal' => (int) $groups->sum('subtotal'),
            'delivery_fee' => (int) $groups->sum('delivery_fee'),
            'total' => (int) $groups->sum('total'),
            'has_errors' => $groups->contains(fn ($g) => $g['lines']->contains(fn ($l) => ! empty($l['errors']))),
        ];
    }
}
