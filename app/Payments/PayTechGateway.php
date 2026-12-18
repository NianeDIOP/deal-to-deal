<?php

namespace App\Payments;

use App\Models\Payment;
use App\Support\PaymentSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * PayTech (paytech.sn). Le paiement est confirmé par la notification (IPN),
 * qui n'arrive que sur une adresse publique en https.
 * À revérifier avec la documentation officielle quand le compte marchand est ouvert.
 */
class PayTechGateway implements Gateway
{
    public static function configured(): bool
    {
        return (bool) (self::key('api_key') && self::key('api_secret'));
    }

    public function name(): string
    {
        return 'paytech';
    }

    public function start(Payment $payment): string
    {
        try {
            $response = Http::acceptJson()->asJson()->timeout(20)
                ->withHeaders(['API_KEY' => self::key('api_key'), 'API_SECRET' => self::key('api_secret')])
                ->post('https://paytech.sn/api/payment/request-payment', [
                    'item_name' => "Commande DEAL TO DEAL {$payment->reference}",
                    'item_price' => $payment->amount,
                    'currency' => 'XOF',
                    'ref_command' => $payment->reference,
                    'command_name' => "Commande DEAL TO DEAL {$payment->reference}",
                    'env' => PaymentSettings::mode() === 'live' ? 'prod' : 'test',
                    'ipn_url' => Payments::notificationUrl($this->name()),
                    'success_url' => Payments::returnUrl($payment),
                    'cancel_url' => Payments::returnUrl($payment, cancelled: true),
                    'custom_field' => json_encode(['payment_reference' => $payment->reference]),
                ]);
        } catch (Throwable) {
            throw new GatewayException('PayTech ne répond pas.');
        }

        $json = (array) $response->json();
        $url = $json['redirect_url'] ?? $json['redirectUrl'] ?? null;
        if ((int) ($json['success'] ?? 0) !== 1 || ! $url) {
            throw new GatewayException('PayTech refuse la demande : '.str((string) ($json['message'] ?? $json['error'][0] ?? "erreur {$response->status()}"))->limit(150));
        }

        $payment->update(['provider_token' => $json['token'] ?? null, 'checkout_url' => $url]);

        return $url;
    }

    /** PayTech prévient par notification : sans elle, le paiement reste « en attente ». */
    public function check(Payment $payment): array
    {
        return [$payment->status === Payment::PAID ? Payment::PAID : Payment::PENDING, null];
    }

    public function notification(Request $request): ?array
    {
        $key = self::key('api_key');
        $secret = self::key('api_secret');
        if (! $key || ! $secret
            || ! hash_equals(hash('sha256', $key), (string) $request->input('api_key_sha256'))
            || ! hash_equals(hash('sha256', $secret), (string) $request->input('api_secret_sha256'))) {
            return null;
        }
        $payment = Payment::where('provider', $this->name())->where('reference', (string) $request->input('ref_command'))->first();
        if (! $payment) {
            return null;
        }
        $status = match ((string) $request->input('type_event')) {
            'sale_complete' => Payment::PAID,
            'sale_canceled' => Payment::CANCELLED,
            default => Payment::PENDING,
        };
        $amount = $request->input('item_price');

        return [$payment, $status, is_numeric($amount) ? (int) $amount : null];
    }

    private static function key(string $name): ?string
    {
        return PaymentSettings::secret('paytech', $name);
    }
}
