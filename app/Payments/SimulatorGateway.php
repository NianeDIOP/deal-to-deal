<?php

namespace App\Payments;

use App\Models\Payment;
use App\Support\PaymentSettings;
use Illuminate\Http\Request;

/**
 * Simulateur pour les essais et les démonstrations : une page du site joue le
 * rôle de l'agrégateur. Jamais disponible en production ni en vrais paiements.
 */
class SimulatorGateway implements Gateway
{
    public static function allowed(): bool
    {
        return PaymentSettings::mode() === 'test' && ! app()->isProduction() && config('marketplace.payment_simulator');
    }

    public function name(): string
    {
        return 'simulateur';
    }

    public function start(Payment $payment): string
    {
        return Payments::absolute(route('payments.simulator', $payment, absolute: false));
    }

    public function check(Payment $payment): array
    {
        return [$payment->status === Payment::PAID ? Payment::PAID : Payment::PENDING, null];
    }

    public function notification(Request $request): ?array
    {
        return null;
    }
}
