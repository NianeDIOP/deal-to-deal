<?php

namespace App\Support;

use App\Models\CartItem;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Calcule le contenu du panier d'un acheteur, regroupé par fournisseur.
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
            ->with(['product.shop', 'product.priceTiers', 'product.category'])
            ->latest()
            ->get()
            ->filter(fn (CartItem $item) => $item->product && $item->product->isVisible())
            ->values();
    }

    public static function deliveryFeeFor(int $subtotal): int
    {
        return $subtotal >= config('marketplace.free_delivery_threshold')
            ? 0
            : (int) config('marketplace.delivery_fee');
    }

    /** Données du panier prêtes pour l'affichage et la validation. */
    public function summary(): array
    {
        $groups = $this->items()
            ->groupBy(fn (CartItem $item) => $item->product->shop_id)
            ->map(function (Collection $items) {
                $shop = $items->first()->product->shop;
                $lines = $items->map(function (CartItem $item) {
                    $product = $item->product;
                    $unitPrice = $product->unitPriceFor($item->quantity);
                    $errors = [];
                    if ($item->quantity < $product->min_quantity) {
                        $errors[] = "Minimum de commande : {$product->min_quantity} {$product->unit}.";
                    }
                    if ($item->quantity > $product->stock) {
                        $errors[] = "Stock disponible : {$product->stock} {$product->unit}.";
                    }

                    return [
                        'id' => $item->id,
                        'quantity' => $item->quantity,
                        'unit_price' => $unitPrice,
                        'line_total' => $unitPrice * $item->quantity,
                        'errors' => $errors,
                        'product' => [
                            'id' => $product->id,
                            'name' => $product->name,
                            'slug' => $product->slug,
                            'unit' => $product->unit,
                            'price' => $product->price,
                            'min_quantity' => $product->min_quantity,
                            'stock' => $product->stock,
                            'image_url' => $product->image_url,
                            'category_icon' => $product->category?->icon,
                            'price_tiers' => $product->priceTiers->map->only(['min_quantity', 'unit_price'])->values(),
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
