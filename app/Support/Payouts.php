<?php

namespace App\Support;

use App\Enums\DisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\Shop;
use Illuminate\Support\Collection;

/**
 * Ce que chaque vente rapporte au fournisseur.
 *
 * Part du fournisseur = total payé par l'acheteur (livraison comprise : en phase 1 il livre lui-même)
 *                     − remboursement décidé après une réclamation
 *                     − commission DEAL TO DEAL sur la marchandise, remboursement déduit
 *                       (taux selon la catégorie de chaque article, voir Commissions).
 *
 * DEAL TO DEAL est au centre des transactions : l'argent de l'acheteur arrive chez lui, puis il verse cette part.
 * Paiement en ligne : l'argent est sur le compte marchand.
 * Paiement à la livraison : l'argent est encaissé pour DEAL TO DEAL et l'équipe enregistre sa réception ;
 * la vente est ensuite reversée comme un paiement en ligne.
 * Cas ancien ou remboursement d'une vente jamais remise : si le fournisseur a gardé l'argent de la livraison,
 * il doit la commission (et le remboursement avancé par l'équipe), retirés de son prochain reversement.
 */
class Payouts
{
    /** Comptes sur lesquels un fournisseur peut recevoir ses ventes. */
    public const METHODS = [
        PaymentMethod::Wave->value => 'Wave',
        PaymentMethod::OrangeMoney->value => 'Orange Money',
        PaymentMethod::FreeMoney->value => 'Free Money',
    ];

    /** Un compte modifié depuis moins longtemps que ce délai est signalé à l'équipe avant de verser. */
    public const RECENT_ACCOUNT_CHANGE_HOURS = 72;

    /**
     * @return array{sales:int, refund:int, commission:int, collected:int, net:int}
     */
    public static function line(Order $order): array
    {
        $order->loadMissing('dispute');
        $dispute = $order->dispute;
        $refund = $dispute?->status === DisputeStatus::Resolved ? min((int) $dispute->refund_amount, $order->total) : 0;
        // Le remboursement porte d'abord sur la marchandise : la commission n'est due que sur ce qui reste vendu.
        $base = max(0, $order->subtotal - $refund);
        // Taux selon la catégorie de chaque article, figé à la commande.
        $commission = (int) round($base * Commissions::effectiveRate($order));
        // Argent de la livraison resté chez le fournisseur (jamais remis à DEAL TO DEAL).
        $collected = $order->payment_method === PaymentMethod::CashOnDelivery && $order->cash_collected_at === null ? $order->total : 0;

        return [
            'sales' => $order->total,
            'refund' => $refund,
            'commission' => $commission,
            'collected' => $collected,
            'net' => $order->total - $refund - $commission - $collected,
        ];
    }

    /** Somme des lignes d'une série de commandes. */
    public static function totals(Collection $orders): array
    {
        $lines = $orders->map(fn (Order $o) => self::line($o));

        return [
            'orders_count' => $orders->count(),
            'sales' => $lines->sum('sales'),
            'refund' => $lines->sum('refund'),
            'commission' => $lines->sum('commission'),
            'collected' => $lines->sum('collected'),
            'net' => $lines->sum('net'),
        ];
    }

    /** Pourquoi l'argent d'une vente n'est pas encore disponible. */
    public static function waitingReason(Order $order): string
    {
        $order->loadMissing('dispute');
        $window = (int) config('marketplace.dispute_window_hours');

        return match (true) {
            (bool) $order->dispute?->isOpen() => 'Réclamation en cours',
            $order->status === OrderStatus::Confirmed => 'À expédier',
            $order->status === OrderStatus::Shipped => 'En route',
            $order->awaitsCashCollection() => 'Argent de la livraison à remettre à DEAL TO DEAL',
            $order->received_at === null => 'Réception à confirmer par le client',
            $order->delivered_at?->gt(now()->subHours($window)) => 'Délai de réclamation jusqu\'au '.$order->delivered_at->addHours($window)->locale('fr')->isoFormat('D MMM à HH:mm'),
            default => 'En attente',
        };
    }

    public static function hasAccount(Shop $shop): bool
    {
        return isset(self::METHODS[$shop->payout_method]) && filled($shop->payout_number);
    }

    public static function accountRecentlyChanged(Shop $shop): bool
    {
        return (bool) $shop->payout_updated_at?->gt(now()->subHours(self::RECENT_ACCOUNT_CHANGE_HOURS));
    }

    /** Compte du fournisseur, pour l'affichage. Jamais de numéro sans le nom du moyen. */
    public static function account(Shop $shop): ?array
    {
        if (! self::hasAccount($shop)) {
            return null;
        }

        return [
            'method' => $shop->payout_method,
            'method_label' => self::METHODS[$shop->payout_method],
            'number' => $shop->payout_number,
            'name' => $shop->payout_name,
            'updated_at' => $shop->payout_updated_at?->toIso8601String(),
            'recently_changed' => self::accountRecentlyChanged($shop),
        ];
    }

    /** Numéro sénégalais : 9 chiffres commençant par 7, avec ou sans +221 et espaces. */
    public static function normalizeNumber(string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', $number);
        if (str_starts_with($digits, '221') && strlen($digits) === 12) {
            $digits = substr($digits, 3);
        }

        return preg_match('/^7[05678]\d{7}$/', $digits) ? $digits : null;
    }
}
