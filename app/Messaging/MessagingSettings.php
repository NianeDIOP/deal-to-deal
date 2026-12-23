<?php

namespace App\Messaging;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Réglages des messages WhatsApp et SMS, par le super administrateur.
 * Les clés sont chiffrées et ne reviennent jamais vers la page.
 * test : rien ne part, chaque message est seulement noté dans le journal.
 */
class MessagingSettings
{
    /** Clés à saisir, par canal : [nom => [libellé, secrète ?]]. */
    public const KEYS = [
        'whatsapp' => [
            'phone_number_id' => ['Identifiant du numéro (Phone number ID)', false],
            'token' => ['Jeton d\'accès permanent (System user token)', true],
        ],
        'sms' => [
            'client_id' => ['Client ID Orange', false],
            'client_secret' => ['Client secret Orange', true],
            'sender' => ['Numéro de l\'expéditeur (compte Orange Developer)', false],
        ],
    ];

    public static function mode(): string
    {
        return Setting::value('messaging.mode') === 'live' ? 'live' : 'test';
    }

    public static function enabled(string $channel): bool
    {
        return Setting::value("messaging.{$channel}.enabled") === '1';
    }

    /** Nom affiché à la place du numéro sur le SMS (à faire valider par Orange). */
    public static function senderName(): ?string
    {
        return Setting::value('messaging.sms.sender_name') ?: null;
    }

    public static function key(string $channel, string $key): ?string
    {
        $value = Setting::value("messaging.{$channel}.{$key}");
        if (! $value || ! (self::KEYS[$channel][$key][1] ?? false)) {
            return $value ?: null;
        }
        try {
            return Crypt::decryptString($value);
        } catch (Throwable) {
            return null; // APP_KEY a changé : la clé doit être saisie à nouveau
        }
    }

    /** Ce que l'écran peut montrer d'une clé secrète : ses 4 derniers caractères. */
    public static function hint(string $channel, string $key): ?string
    {
        $value = self::key($channel, $key);

        return $value ? '•••• '.mb_substr($value, -4) : null;
    }

    /** Toutes les clés du canal sont-elles saisies ? */
    public static function configured(string $channel): bool
    {
        foreach (array_keys(self::KEYS[$channel]) as $key) {
            if (! self::key($channel, $key)) {
                return false;
            }
        }

        return true;
    }
}
