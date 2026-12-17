<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Models\QuoteRequest;

/**
 * Forme des demandes de devis et des devis envoyés aux pages Vue.
 * Comme pour les commandes, le fournisseur ne reçoit jamais l'identité de
 * l'acheteur : seulement un code client et la ville de livraison.
 */
class QuotePresenter
{
    public static function request(QuoteRequest $request, string $viewer = OrderPresenter::FOR_BUYER): array
    {
        $status = $request->displayStatus();

        return [
            'id' => $request->id,
            'reference' => $request->reference,
            'title' => $request->title,
            'details' => $request->details,
            'quantity' => $request->quantity,
            'unit' => $request->unit,
            'target_price' => $request->target_price,
            'delivery_city' => $request->delivery_city,
            'needed_by' => $request->needed_by?->toDateString(),
            'status' => $status['value'],
            'status_label' => $status['label'],
            'is_open' => $request->isOpen(),
            'expires_at' => $request->expires_at?->toIso8601String(),
            'created_at' => $request->created_at?->toIso8601String(),
            'quotes_count' => $request->quotes_count ?? ($request->relationLoaded('quotes') ? $request->quotes->count() : null),
            'category' => $request->relationLoaded('category') ? $request->category?->only(['id', 'name', 'icon']) : null,
            'product' => $request->relationLoaded('product') ? $request->product?->only(['id', 'name', 'slug', 'image_url']) : null,
            'buyer' => $viewer === OrderPresenter::FOR_SUPPLIER
                ? ['code' => OrderPresenter::buyerCode($request->buyer_id)]
                : null,
        ];
    }

    public static function quote(Quote $quote): array
    {
        return [
            'id' => $quote->id,
            'reference' => $quote->reference,
            'unit_price' => $quote->unit_price,
            'quantity' => $quote->quantity,
            'total' => $quote->total(),
            'delivery_days' => $quote->delivery_days,
            'valid_until' => $quote->valid_until?->toDateString(),
            'is_valid' => $quote->isValid(),
            'message' => $quote->message,
            'status' => $quote->status->value,
            'status_label' => $quote->status->label(),
            'order_id' => $quote->order_id,
            'created_at' => $quote->created_at?->toIso8601String(),
            'shop' => $quote->relationLoaded('shop') ? [
                ...$quote->shop->only(['id', 'name', 'slug', 'city']),
                'verified_at' => $quote->shop->verified_at?->toDateString(),
            ] : null,
        ];
    }
}
