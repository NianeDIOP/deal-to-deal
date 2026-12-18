<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Payments\GatewayException;
use App\Payments\Payments;
use App\Payments\SimulatorGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class PaymentController extends Controller
{
    /** L'acheteur relance le paiement d'une commande depuis sa page. */
    public function pay(Request $request, Order $order): HttpResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
        if (! Payments::awaitsPayment($order)) {
            return back()->with('error', 'Cette commande n\'attend pas de paiement en ligne.');
        }

        return self::redirectToGateway(collect([$order]), $order);
    }

    /** Envoie l'acheteur sur la page de paiement, ou sur sa commande si l'agrégateur ne répond pas. */
    public static function redirectToGateway($orders, ?Order $single = null): HttpResponse
    {
        try {
            return Inertia::location(Payments::begin($orders));
        } catch (GatewayException $e) {
            Log::warning('Paiement impossible à ouvrir : '.$e->getMessage());
            $single ??= $orders->count() === 1 ? $orders->first() : null;

            return redirect($single ? route('orders.show', $single) : route('orders.index'))
                ->with('error', 'Commande enregistrée, mais le service de paiement ne répond pas. Réessayez dans quelques minutes avec le bouton « Payer ».');
        }
    }

    /** Retour de l'acheteur après la page de paiement : l'état est demandé à l'agrégateur. */
    public function back(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless($payment->buyer_id === $request->user()->id, 404);

        $gateway = Payments::gatewayFor($payment->provider);
        if ($payment->status === Payment::PENDING && $gateway) {
            try {
                [$status, $amount] = $gateway->check($payment);
                if ($status === Payment::PENDING && $request->boolean('annule')) {
                    $status = Payment::CANCELLED;
                }
                $payment = Payments::settle($payment, $status, $amount);
            } catch (GatewayException $e) {
                Log::warning("Vérification du paiement {$payment->reference} impossible : ".$e->getMessage());
            }
        }

        $orders = $payment->orders()->get();
        $target = $orders->count() === 1 ? route('orders.show', $orders->first()) : route('orders.index');

        return redirect($target)->with(...match ($payment->status) {
            Payment::PAID => ['success', 'Paiement reçu, merci. Votre commande est transmise au fournisseur.'],
            Payment::CANCELLED => ['error', 'Paiement non effectué. Votre commande vous attend : payez-la avec le bouton « Payer ».'],
            Payment::PROBLEM => ['error', 'Votre paiement est en cours de vérification par notre équipe. Nous revenons vers vous rapidement.'],
            default => ['success', 'Paiement en cours de confirmation. Vous recevrez un e-mail dès qu\'il est validé.'],
        });
    }

    /** Notification envoyée par l'agrégateur, de serveur à serveur. */
    public function notify(Request $request, string $provider): HttpResponse
    {
        $gateway = Payments::gatewayFor($provider);
        try {
            $result = $gateway?->notification($request);
        } catch (GatewayException $e) {
            Log::warning("Notification {$provider} non vérifiable : ".$e->getMessage());

            return response('Indisponible', 503); // l'agrégateur renverra la notification
        }
        if (! $result) {
            Log::warning("Notification {$provider} refusée (signature ou paiement inconnu).", ['ip' => $request->ip()]);

            return response('Refusé', 400);
        }

        [$payment, $status, $amount] = $result;
        Payments::settle($payment, $status, $amount);

        return response('OK');
    }

    /** Page qui joue le rôle de l'agrégateur pendant les essais. */
    public function simulator(Request $request, Payment $payment): Response
    {
        $this->authorizeSimulator($request, $payment);

        return Inertia::render('Payments/Simulator', [
            'payment' => [
                ...$payment->only(['reference', 'amount', 'status']),
                'orders' => $payment->orders()->with('shop:id,name')->get()->map(fn (Order $o) => [
                    'reference' => $o->reference, 'shop' => $o->shop->name, 'total' => $o->total,
                ]),
            ],
        ]);
    }

    public function simulate(Request $request, Payment $payment): RedirectResponse
    {
        $this->authorizeSimulator($request, $payment);
        $data = $request->validate(['result' => ['required', 'in:paye,annule']]);

        Payments::settle($payment, $data['result'] === 'paye' ? Payment::PAID : Payment::CANCELLED, $payment->amount);

        return redirect()->route('payments.return', $payment);
    }

    private function authorizeSimulator(Request $request, Payment $payment): void
    {
        abort_unless($payment->provider === 'simulateur' && SimulatorGateway::allowed(), 404);
        abort_unless($payment->buyer_id === $request->user()->id, 404);
    }
}
