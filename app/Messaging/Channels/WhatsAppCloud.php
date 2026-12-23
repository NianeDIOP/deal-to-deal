<?php

namespace App\Messaging\Channels;

use App\Messaging\MessagingSettings;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * API WhatsApp Cloud de Meta, directement (sans intermédiaire qui ajoute ses frais).
 * Seuls les modèles validés par Meta peuvent être envoyés en premier.
 */
class WhatsAppCloud implements Channel
{
    public function send(string $to, array $template, array $values, string $text): ?string
    {
        $phoneId = MessagingSettings::key('whatsapp', 'phone_number_id');
        $token = MessagingSettings::key('whatsapp', 'token');
        if (! $phoneId || ! $token) {
            throw new RuntimeException('WhatsApp : clés manquantes.');
        }

        $url = rtrim(config('messaging.whatsapp.api_url'), '/').'/'.config('messaging.whatsapp.api_version')."/{$phoneId}/messages";
        $response = Http::withToken($token)->acceptJson()->timeout(config('messaging.timeout'))->post($url, [
            'messaging_product' => 'whatsapp',
            'to' => '221'.$to,
            'type' => 'template',
            'template' => [
                'name' => $template['name'],
                'language' => ['code' => 'fr'],
                'components' => [[
                    'type' => 'body',
                    'parameters' => array_map(fn ($v) => ['type' => 'text', 'text' => (string) $v], array_values($values)),
                ]],
            ],
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('WhatsApp a refusé le message : '.($response->json('error.message') ?? "erreur {$response->status()}"));
        }

        return $response->json('messages.0.id');
    }
}
