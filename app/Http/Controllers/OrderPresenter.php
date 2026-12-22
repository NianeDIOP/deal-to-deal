<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Payments\Payments;

/**
 * Forme commune des commandes envoyées aux pages Vue.
 *
 * Confidentialité : le fournisseur ne reçoit jamais l'identité ni le téléphone
 * de l'acheteur, seulement un code client. L'adresse de livraison lui est
 * donnée pour la seule commande en cours, puis masquée une fois la commande
 * livrée ou annulée. Le masquage se fait ici, côté serveur, car tout ce qui
 * part vers la page est lisible dans le navigateur.
 */
class OrderPresenter
{
    public const FOR_BUYER = 'acheteur';
    public const FOR_SUPPLIER = 'fournisseur';
    public const FOR_ADMIN = 'admin';

    public static function buyerCode(int $buyerId): string
    {
        return 'CL-'.str_pad((string) $buyerId, 5, '0', STR_PAD_LEFT);
    }

    public static function summary(Order $order, string $viewer = self::FOR_ADMIN): array
    {
        $buyer = null;
        if ($viewer === self::FOR_SUPPLIER) {
            $buyer = ['code' => self::buyerCode($order->buyer_id)];
        } elseif ($order->relationLoaded('buyer') && $order->buyer) {
            $buyer = [
                ...$order->buyer->only(['id', 'name', 'company_name', 'phone']),
                'code' => self::buyerCode($order->buyer_id),
            ];
        }

        return [
            'id' => $order->id,
            'reference' => $order->reference,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment_method_label' => $order->payment_method->label(),
            'payment_status' => $order->payment_status->value,
            'payment_status_label' => $order->payment_status->label(),
            'total' => $order->total,
            'items_count' => $order->relationLoaded('items') ? $order->items->count() : null,
            'first_item' => $order->relationLoaded('items') ? $order->items->first()?->product_name : null,
            'shop' => $order->relationLoaded('shop') ? $order->shop?->only(['id', 'name', 'city']) : null,
            'buyer' => $buyer,
            'created_at' => $order->created_at?->toIso8601String(),
            // Articles livrés que l'acheteur n'a pas encore notés.
            'to_review' => $viewer === self::FOR_BUYER && $order->status === OrderStatus::Delivered && $order->relationLoaded('items')
                ? $order->items->filter(fn ($item) => $item->review === null)->count()
                : 0,
        ];
    }

    public static function detail(Order $order, string $viewer = self::FOR_ADMIN): array
    {
        $deliveryMasked = $viewer === self::FOR_SUPPLIER
            && in_array($order->status, [OrderStatus::Delivered, OrderStatus::Cancelled], true);

        return [
            ...self::summary($order, $viewer),
            'message_url' => match ($viewer) {
                self::FOR_SUPPLIER => "/fournisseur/messages/{$order->buyer_id}?commande={$order->id}",
                self::FOR_BUYER => "/messages/{$order->shop->slug}?commande={$order->id}",
                default => null,
            },
            'can_confirm_reception' => $viewer === self::FOR_BUYER && ! $order->dispute?->isOpen()
                && ($order->status === OrderStatus::Shipped || ($order->status === OrderStatus::Delivered && $order->received_at === null)),
            'can_dispute' => $viewer === self::FOR_BUYER && $order->canBeDisputed(),
            'awaiting_payment' => Payments::awaitsPayment($order),
            // Paiement à la livraison : l'argent encaissé doit être remis à DEAL TO DEAL.
            'cash_to_remit' => $order->awaitsCashCollection(),
            'pay_within_hours' => (int) config('marketplace.unpaid_cancel_hours'),
            'dispute' => $order->dispute ? [
                'reference' => $order->dispute->reference,
                'status' => $order->dispute->status->value,
                'status_label' => $order->dispute->status->label(),
                'is_open' => $order->dispute->isOpen(),
                'url' => match ($viewer) {
                    self::FOR_SUPPLIER => '/fournisseur',
                    self::FOR_ADMIN => '/admin',
                    default => '',
                }."/reclamations/{$order->dispute->id}",
            ] : null,
            'subtotal' => $order->subtotal,
            'delivery_fee' => $order->delivery_fee,
            'delivery' => $deliveryMasked
                ? ['masked' => true, 'delivery_city' => $order->delivery_city]
                : [...$order->only(['delivery_name', 'delivery_phone', 'delivery_city', 'delivery_address']), 'masked' => false],
            'note' => $order->note,
            'timeline' => [
                ['label' => 'Commande passée', 'at' => $order->created_at?->toIso8601String()],
                ['label' => 'Confirmée par le fournisseur', 'at' => $order->confirmed_at?->toIso8601String()],
                ['label' => 'Expédiée', 'at' => $order->shipped_at?->toIso8601String()],
                ['label' => 'Livrée', 'at' => $order->delivered_at?->toIso8601String()],
                ['label' => $order->received_automatically ? 'Réception confirmée (après 48 h)' : 'Réception confirmée', 'at' => $order->received_at?->toIso8601String()],
            ],
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'product_slug' => $item->product?->slug,
                'image_url' => $item->product?->image_url,
                'icon' => $item->product?->category?->icon,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => $item->line_total,
                'review' => $item->review && ($viewer !== self::FOR_SUPPLIER || ! $item->review->is_hidden)
                    ? $item->review->only(['rating', 'comment', 'reply'])
                    : null,
            ])->values(),
        ];
    }
}
