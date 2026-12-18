<?php

namespace App\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Notify;
use App\Support\PaymentSettings;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/** Paiement en ligne des commandes, quel que soit l'agrégateur choisi par le super administrateur. */
class Payments
{
    /** L'agrégateur actif, ou null si le paiement en ligne n'est pas branché. */
    public static function gateway(): ?Gateway
    {
        return match (PaymentSettings::provider()) {
            'paydunya' => PayDunyaGateway::configured() ? new PayDunyaGateway : null,
            'paytech' => PayTechGateway::configured() ? new PayTechGateway : null,
            default => SimulatorGateway::allowed() ? new SimulatorGateway : null,
        };
    }

    /** L'agrégateur qui a créé ce paiement (il peut avoir été changé depuis). */
    public static function gatewayFor(string $provider): ?Gateway
    {
        return match ($provider) {
            'paydunya' => new PayDunyaGateway,
            'paytech' => new PayTechGateway,
            'simulateur' => new SimulatorGateway,
            default => null,
        };
    }

    public static function enabled(): bool
    {
        return self::gateway() !== null;
    }

    public static function isOnline(PaymentMethod $method): bool
    {
        return $method !== PaymentMethod::CashOnDelivery;
    }

    /** La commande attend que l'acheteur paie en ligne. */
    public static function awaitsPayment(Order $order): bool
    {
        return self::isOnline($order->payment_method)
            && $order->payment_status === PaymentStatus::Pending
            && $order->status !== OrderStatus::Cancelled
            && self::enabled();
    }

    /** Ouvre un paiement pour ces commandes et renvoie l'adresse de la page de paiement. */
    public static function begin(Collection $orders): string
    {
        $gateway = self::gateway() ?? throw new GatewayException('Le paiement en ligne n\'est pas activé.');

        $payment = Payment::create([
            'reference' => Payment::newReference(),
            'buyer_id' => $orders->first()->buyer_id,
            'provider' => $gateway->name(),
            'mode' => PaymentSettings::mode(),
            'amount' => (int) $orders->sum('total'),
        ]);
        Order::whereIn('id', $orders->pluck('id'))->update(['payment_id' => $payment->id]);

        try {
            return $gateway->start($payment);
        } catch (GatewayException $e) {
            $payment->update(['status' => Payment::CANCELLED, 'problem' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Enregistre l'état d'un paiement. Appelé au retour de l'acheteur et à chaque
     * notification : peut donc arriver plusieurs fois, et seule la première compte.
     */
    public static function settle(Payment $payment, string $status, ?int $amount = null): Payment
    {
        $paidOrders = null;
        $problem = null;

        DB::transaction(function () use (&$payment, $status, $amount, &$paidOrders, &$problem) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);

            if ($status === Payment::CANCELLED && $payment->status === Payment::PENDING) {
                $payment->update(['status' => Payment::CANCELLED]);

                return;
            }
            // Un paiement noté « annulé » peut encore être payé : l'acheteur a pu revenir sur la page.
            if ($status !== Payment::PAID || ! in_array($payment->status, [Payment::PENDING, Payment::CANCELLED], true)) {
                return;
            }

            if ($amount !== null && $amount !== $payment->amount) {
                $problem = "Montant reçu ({$amount} FCFA) différent du montant attendu ({$payment->amount} FCFA).";
            } else {
                $paidOrders = $payment->orders()->lockForUpdate()
                    ->where('payment_status', PaymentStatus::Pending)
                    ->where('status', '!=', OrderStatus::Cancelled)->get();
                if ($paidOrders->isEmpty()) {
                    $problem = 'Paiement reçu alors que les commandes sont annulées ou déjà payées : à rembourser.';
                }
            }

            $payment->update(['status' => $problem ? Payment::PROBLEM : Payment::PAID, 'paid_at' => now(), 'problem' => $problem]);
            if (! $problem) {
                Order::whereIn('id', $paidOrders->pluck('id'))->update(['payment_status' => PaymentStatus::Paid]);
            }
        });

        if ($problem) {
            Log::warning("Paiement {$payment->reference} à vérifier : {$problem}");
            Notify::paymentProblem($payment, $problem);
        } elseif ($paidOrders?->isNotEmpty()) {
            Notify::ordersPlaced($paidOrders->each->refresh(), paid: true);
        }

        return $payment;
    }

    /** Les adresses données à l'agrégateur partent toujours de APP_URL. */
    public static function absolute(string $path): string
    {
        return rtrim(config('app.url'), '/').$path;
    }

    public static function returnUrl(Payment $payment, bool $cancelled = false): string
    {
        return self::absolute(route('payments.return', ['payment' => $payment, ...($cancelled ? ['annule' => 1] : [])], absolute: false));
    }

    public static function notificationUrl(string $provider): string
    {
        return self::absolute(route('payments.notify', $provider, absolute: false));
    }
}
