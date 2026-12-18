<?php

namespace App\Payments;

use App\Models\Payment;
use App\Support\PaymentSettings;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * PayDunya, API « HTTP/JSON » (facture de paiement).
 * À revérifier avec la documentation officielle quand le compte marchand est ouvert.
 */
class PayDunyaGateway implements Gateway
{
    public static function configured(): bool
    {
        return (bool) (self::key('master_key') && self::key('private_key') && self::key('token'));
    }

    public function name(): string
    {
        return 'paydunya';
    }

    public function start(Payment $payment): string
    {
        $body = [
            'invoice' => [
                'total_amount' => $payment->amount,
                'description' => "Commande DEAL TO DEAL {$payment->reference}",
            ],
            'store' => ['name' => 'DEAL TO DEAL', 'website_url' => rtrim(config('app.url'), '/')],
            'actions' => [
                'return_url' => Payments::returnUrl($payment),
                'cancel_url' => Payments::returnUrl($payment, cancelled: true),
                'callback_url' => Payments::notificationUrl($this->name()),
            ],
            'custom_data' => ['payment_reference' => $payment->reference],
        ];

        $json = $this->call(fn () => $this->http()->post($this->base().'/checkout-invoice/create', $body));
        if (($json['response_code'] ?? null) !== '00' || empty($json['token']) || empty($json['response_text'])) {
            throw new GatewayException('PayDunya refuse la demande : '.str((string) ($json['response_text'] ?? 'réponse inattendue'))->limit(150));
        }

        $payment->update(['provider_token' => $json['token'], 'checkout_url' => $json['response_text']]);

        return $json['response_text'];
    }

    public function check(Payment $payment): array
    {
        if (! $payment->provider_token) {
            return [Payment::PENDING, null];
        }
        $json = $this->call(fn () => $this->http()->get($this->base().'/checkout-invoice/confirm/'.rawurlencode($payment->provider_token)));
        $status = match (strtolower((string) ($json['status'] ?? ''))) {
            'completed' => Payment::PAID,
            'cancelled' => Payment::CANCELLED,
            default => Payment::PENDING,
        };
        $amount = $json['invoice']['total_amount'] ?? null;

        return [$status, is_numeric($amount) ? (int) $amount : null];
    }

    public function notification(Request $request): ?array
    {
        $data = $request->input('data');
        $master = self::key('master_key');
        if (! is_array($data) || ! $master || ! hash_equals(hash('sha512', $master), (string) ($data['hash'] ?? ''))) {
            return null;
        }
        $token = (string) ($data['invoice']['token'] ?? '');
        $payment = $token !== '' ? Payment::where('provider', $this->name())->where('provider_token', $token)->first() : null;
        if (! $payment) {
            return null;
        }

        // On ne croit pas le contenu de la notification : on redemande l'état à PayDunya.
        return [$payment, ...$this->check($payment)];
    }

    private function base(): string
    {
        return PaymentSettings::mode() === 'live'
            ? 'https://app.paydunya.com/api/v1'
            : 'https://app.paydunya.com/sandbox-api/v1';
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->asJson()->timeout(20)->withHeaders([
            'PAYDUNYA-MASTER-KEY' => self::key('master_key'),
            'PAYDUNYA-PRIVATE-KEY' => self::key('private_key'),
            'PAYDUNYA-TOKEN' => self::key('token'),
        ]);
    }

    private function call(callable $request): array
    {
        try {
            $response = $request();
        } catch (Throwable) {
            throw new GatewayException('PayDunya ne répond pas.');
        }
        if ($response->serverError()) {
            throw new GatewayException("PayDunya est indisponible (erreur {$response->status()}).");
        }

        return (array) $response->json();
    }

    private static function key(string $name): ?string
    {
        return PaymentSettings::secret('paydunya', $name);
    }
}
