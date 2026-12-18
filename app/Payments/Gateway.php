<?php

namespace App\Payments;

use App\Models\Payment;
use Illuminate\Http\Request;

/** Un agrégateur de paiement (PayDunya, PayTech) ou le simulateur des essais. */
interface Gateway
{
    public function name(): string;

    /** Crée le paiement chez l'agrégateur et renvoie l'adresse de sa page de paiement. */
    public function start(Payment $payment): string;

    /**
     * Demande l'état du paiement directement à l'agrégateur (jamais au navigateur).
     *
     * @return array{0: string, 1: ?int} statut (Payment::PAID, CANCELLED ou PENDING) et montant payé
     */
    public function check(Payment $payment): array;

    /**
     * Lit une notification envoyée par l'agrégateur, après avoir vérifié qu'elle vient bien de lui.
     *
     * @return array{0: Payment, 1: string, 2: ?int}|null null si elle est fausse ou inconnue
     */
    public function notification(Request $request): ?array;
}
