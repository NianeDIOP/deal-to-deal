<?php

namespace App\Http\Controllers;

use App\Models\Order;

class OrderPresenter
{
    public static function summary(Order $order): array
    {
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
            'buyer' => $order->relationLoaded('buyer') ? $order->buyer?->only(['id', 'name', 'company_name', 'phone']) : null,
            'created_at' => $order->created_at?->toIso8601String(),
        ];
    }

    public static function detail(Order $order): array
    {
        return [
            ...self::summary($order),
            'subtotal' => $order->subtotal,
            'delivery_fee' => $order->delivery_fee,
            'delivery' => $order->only(['delivery_name', 'delivery_phone', 'delivery_city', 'delivery_address']),
            'note' => $order->note,
            'timeline' => [
                ['label' => 'Commande passée', 'at' => $order->created_at?->toIso8601String()],
                ['label' => 'Confirmée par le fournisseur', 'at' => $order->confirmed_at?->toIso8601String()],
                ['label' => 'Expédiée', 'at' => $order->shipped_at?->toIso8601String()],
                ['label' => 'Livrée', 'at' => $order->delivered_at?->toIso8601String()],
            ],
            'cancelled_at' => $order->cancelled_at?->toIso8601String(),
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'product_slug' => $item->product?->slug,
                'image_url' => $item->product?->image_url,
                'unit' => $item->unit,
                'unit_price' => $item->unit_price,
                'quantity' => $item->quantity,
                'line_total' => $item->line_total,
            ])->values(),
        ];
    }
}
