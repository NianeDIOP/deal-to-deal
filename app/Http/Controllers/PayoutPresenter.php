<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payout;
use App\Support\Commissions;
use App\Support\Payouts;

/** Données des reversements envoyées aux écrans. Aucune coordonnée d'acheteur. */
class PayoutPresenter
{
    /** Une vente et ce qu'elle rapporte au fournisseur. Chiffres figés si elle est déjà reversée. */
    public static function line(Order $order, bool $withReason = false): array
    {
        $line = Payouts::line($order);
        if ($order->payout_id !== null) {
            $line['commission'] = $order->commission_amount ?? $line['commission'];
            $line['net'] = $order->payout_amount ?? $line['net'];
        }

        return [
            'id' => $order->id,
            'reference' => $order->reference,
            'status' => $order->status->value,
            'status_label' => $order->status->label(),
            'payment_method_label' => $order->payment_method->label(),
            'cash_on_delivery' => $line['collected'] > 0,
            'received_at' => $order->received_at?->toIso8601String(),
            'commission_percent' => round(Commissions::effectiveRate($order) * 100, 2),
            ...$line,
            'reason' => $withReason ? Payouts::waitingReason($order) : null,
        ];
    }

    public static function payout(Payout $payout, bool $withOrders = false): array
    {
        return [
            'id' => $payout->id,
            'reference' => $payout->reference,
            'shop' => $payout->relationLoaded('shop') ? $payout->shop?->only(['id', 'name']) : null,
            'orders_count' => $payout->orders_count,
            'sales' => $payout->sales_total,
            'refund' => $payout->refunds_total,
            'commission' => $payout->commission_total,
            'collected' => $payout->collected_by_supplier,
            'amount' => $payout->amount,
            'direction' => $payout->direction(),
            'method_label' => Payouts::METHODS[$payout->method] ?? null,
            'account_number' => $payout->account_number,
            'account_name' => $payout->account_name,
            'transaction_reference' => $payout->transaction_reference,
            'note' => $payout->note,
            'recorded_by' => $payout->relationLoaded('recorder') ? $payout->recorder?->name : null,
            'paid_at' => $payout->paid_at->toIso8601String(),
            'orders' => $withOrders ? $payout->orders->map(fn (Order $o) => self::line($o))->values() : null,
        ];
    }
}
