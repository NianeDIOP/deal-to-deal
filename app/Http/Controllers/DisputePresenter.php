<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\User;

class DisputePresenter
{
    public static function summary(Dispute $dispute, User $viewer): array
    {
        return [
            'id' => $dispute->id,
            'reference' => $dispute->reference,
            'reason' => $dispute->reason->value,
            'reason_label' => $dispute->reason->label(),
            'status' => $dispute->status->value,
            'status_label' => $dispute->status->label(),
            'is_open' => $dispute->isOpen(),
            'is_late' => $dispute->isLate(),
            'deadline_at' => $dispute->deadline_at->toIso8601String(),
            'created_at' => $dispute->created_at?->toIso8601String(),
            'decision' => $dispute->decision?->value,
            'decision_label' => $dispute->decision?->label(),
            'refund_amount' => $dispute->refund_amount,
            'refunded_at' => $dispute->refunded_at?->toIso8601String(),
            'resolved_at' => $dispute->resolved_at?->toIso8601String(),
            'amount' => $dispute->order->total,
            'order' => [
                'id' => $dispute->order_id,
                'reference' => $dispute->order->reference,
                'first_item' => $dispute->order->items->first()?->product_name,
                'payment_status' => $dispute->order->payment_status->value,
                'payment_status_label' => $dispute->order->payment_status->label(),
                'payment_method_label' => $dispute->order->payment_method->label(),
            ],
            'buyer' => self::buyerName($dispute, $viewer),
            'shop' => $dispute->shop->name,
        ];
    }

    public static function detail(Dispute $dispute, User $viewer): array
    {
        $dispute->load(['order.items', 'shop', 'buyer', 'messages']);

        return [
            ...self::summary($dispute, $viewer),
            'messages' => $dispute->messages->map(fn (DisputeMessage $m) => [
                'id' => $m->id,
                'role' => $m->author_role,
                'author' => match (Role::from($m->author_role)) {
                    Role::Buyer => self::buyerName($dispute, $viewer),
                    Role::Supplier => $dispute->shop->name,
                    Role::Admin => 'Équipe DEAL TO DEAL',
                },
                'mine' => $m->user_id === $viewer->id,
                'body' => $m->body,
                'photos' => collect($m->photos ?? [])->keys()->map(fn (int $i) => "/litiges/photos/{$m->id}/{$i}"),
                'at' => $m->created_at?->toIso8601String(),
            ]),
            'items' => $dispute->order->items->map->only(['id', 'product_name', 'quantity', 'unit', 'unit_price', 'line_total']),
        ];
    }

    /** Le fournisseur ne voit jamais le nom de l'acheteur. */
    private static function buyerName(Dispute $dispute, User $viewer): string
    {
        return $viewer->isSupplier()
            ? 'Client '.OrderPresenter::buyerCode($dispute->buyer_id)
            : ($dispute->buyer->company_name ?: $dispute->buyer->name);
    }
}
