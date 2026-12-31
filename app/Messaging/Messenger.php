<?php

namespace App\Messaging;

use App\Messaging\Channels\Channel;
use App\Messaging\Channels\OrangeSms;
use App\Messaging\Channels\WhatsAppCloud;
use App\Models\OutboundMessage;
use App\Models\User;
use Throwable;

/**
 * Envoi des messages WhatsApp et SMS.
 *
 * - WhatsApp d'abord (environ 2,5 FCFA le message). Si WhatsApp est coupé ou échoue,
 *   un message important part par SMS (environ 20 FCFA).
 * - Mode test : rien ne part, chaque message est noté « simulé » dans le journal.
 * - Un envoi qui échoue est noté et ne bloque jamais l'action de la personne.
 * - Seulement vers un mobile sénégalais (70 à 78), et si la personne n'a pas coupé ces messages.
 */
class Messenger
{
    public const CHANNELS = ['whatsapp' => 'WhatsApp', 'sms' => 'SMS'];

    /** @param bool $always envoyer même si la personne a coupé les alertes (mot de passe oublié) */
    public static function toUser(?User $user, string $template, array $values, bool $always = false): ?OutboundMessage
    {
        if (! $user?->is_active || ! $user->login_phone || (! $always && ! $user->mobile_alerts)) {
            return null;
        }

        return self::send($user->login_phone, $template, $values, $user);
    }

    /** @param bool $force essai de l'administration : part vraiment, même en mode test */
    public static function send(string $to, string $template, array $values, ?User $user = null, bool $force = false, ?string $only = null): ?OutboundMessage
    {
        $model = Templates::get($template);
        if (! preg_match('/^7[0125678]\d{7}$/', $to)) {
            return null; // fixe ou numéro invalide : ni WhatsApp ni SMS
        }

        $channels = array_values(array_filter(['whatsapp', 'sms'], fn ($c) => ($only === null || $only === $c)
            && MessagingSettings::enabled($c)
            && ($c === 'whatsapp' || $model['important'] || $only === 'sms')));

        $record = null;
        foreach ($channels as $channel) {
            $record = self::attempt($channel, $to, $model, $values, $user, $force);
            if ($record->status !== OutboundMessage::FAILED) {
                break;
            }
        }

        return $record;
    }

    private static function attempt(string $channel, string $to, array $model, array $values, ?User $user, bool $force): OutboundMessage
    {
        $text = Templates::render($model['name'], $values);
        if ($channel === 'sms') {
            $text = Gsm::clean($text);
        }
        $record = new OutboundMessage([
            'user_id' => $user?->id, 'channel' => $channel, 'to' => $to, 'template' => $model['name'],
            'body' => isset($model['secret']) ? Templates::forLog($model['name'], $values) : $text, 'segments' => $channel === 'sms' ? Gsm::segments($text) : 1,
        ]);

        if (MessagingSettings::mode() !== 'live' && ! $force) {
            $record->status = OutboundMessage::SIMULATED;
            $record->save();

            return $record;
        }

        try {
            $record->provider_id = self::channel($channel)->send($to, $model, $values, $text);
            $record->status = OutboundMessage::SENT;
        } catch (Throwable $e) {
            $record->status = OutboundMessage::FAILED;
            $record->error = mb_substr($e->getMessage(), 0, 500);
            report($e);
        }
        $record->save();

        return $record;
    }

    private static function channel(string $channel): Channel
    {
        return app($channel === 'whatsapp' ? WhatsAppCloud::class : OrangeSms::class);
    }
}
