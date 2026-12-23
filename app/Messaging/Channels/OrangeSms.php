<?php

namespace App\Messaging\Channels;

use App\Messaging\Gsm;
use App\Messaging\MessagingSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * API SMS Sénégal d'Orange Developer (forfaits payés à l'avance, environ 20 FCFA le SMS).
 * Le jeton d'accès est gardé en cache jusqu'à son expiration.
 */
class OrangeSms implements Channel
{
    public function send(string $to, array $template, array $values, string $text): ?string
    {
        $sender = MessagingSettings::key('sms', 'sender');
        if (! $sender) {
            throw new RuntimeException('SMS : numéro de l\'expéditeur manquant.');
        }
        $from = 'tel:+221'.$sender;
        $request = array_filter([
            'address' => 'tel:+221'.$to,
            'senderAddress' => $from,
            'senderName' => MessagingSettings::senderName(),
            'outboundSMSTextMessage' => ['message' => Gsm::clean($text)],
        ]);

        $response = Http::withToken($this->token())->acceptJson()->timeout(config('messaging.timeout'))
            ->post($this->url('/smsmessaging/v1/outbound/'.rawurlencode($from).'/requests'), ['outboundSMSMessageRequest' => $request]);

        if ($response->status() === 401) {
            Cache::forget($this->cacheKey());
        }
        if (! $response->successful()) {
            $error = $response->json('requestError.serviceException.text') ?? $response->json('requestError.policyException.text')
                ?? $response->json('message') ?? "erreur {$response->status()}";
            throw new RuntimeException("Orange a refusé le SMS : {$error}");
        }

        return $response->json('outboundSMSMessageRequest.resourceURL');
    }

    private function token(): string
    {
        $id = MessagingSettings::key('sms', 'client_id');
        $secret = MessagingSettings::key('sms', 'client_secret');
        if (! $id || ! $secret) {
            throw new RuntimeException('SMS : clés Orange manquantes.');
        }

        $cached = Cache::get($this->cacheKey());
        if ($cached) {
            return $cached;
        }
        $response = Http::withBasicAuth($id, $secret)->asForm()->acceptJson()->timeout(config('messaging.timeout'))
            ->post($this->url('/oauth/v3/token'), ['grant_type' => 'client_credentials']);
        if (! $response->successful() || ! $response->json('access_token')) {
            throw new RuntimeException('Orange refuse les clés : vérifiez le Client ID et le Client secret.');
        }
        Cache::put($this->cacheKey(), $response->json('access_token'), max(60, (int) $response->json('expires_in', 3600) - 120));

        return $response->json('access_token');
    }

    /** Une clé de cache par compte : changer de clés oublie l'ancien jeton. */
    private function cacheKey(): string
    {
        return 'messaging.orange.token.'.md5((string) MessagingSettings::key('sms', 'client_id'));
    }

    private function url(string $path): string
    {
        return rtrim(config('messaging.orange.api_url'), '/').$path;
    }
}
