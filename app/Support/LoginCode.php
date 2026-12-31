<?php

namespace App\Support;

use App\Messaging\Messenger;
use App\Messaging\MessagingSettings;
use App\Models\User;
use App\Notifications\Notice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Throwable;

/**
 * Connexion sans mot de passe : un code à 6 chiffres, valable 10 minutes,
 * envoyé par WhatsApp (SMS en secours) au numéro du compte, ou par e-mail.
 *
 * - Le code n'est gardé que sous forme chiffrée (hash), jamais en clair, ni dans le journal des messages.
 * - 5 essais au plus par code ; un nouveau code remplace l'ancien.
 */
class LoginCode
{
    public const MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    /** Moyens d'envoi disponibles aujourd'hui : 'phone' (WhatsApp ou SMS) et 'email'. */
    public static function channels(): array
    {
        if (! Features::on('login_code')) {
            return [];
        }
        $local = app()->environment('local', 'testing');
        $phone = (MessagingSettings::enabled('whatsapp') || MessagingSettings::enabled('sms'))
            && (MessagingSettings::mode() === 'live' || $local);
        $email = ! in_array(config('mail.default'), ['log', 'array'], true) || $local;

        return array_keys(array_filter(['phone' => $phone, 'email' => $email]));
    }

    public static function available(): bool
    {
        return self::channels() !== [];
    }

    /** Crée un nouveau code et l'envoie. Renvoie le code (affiché seulement en local, pour les essais). */
    public static function send(User $user, string $via): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put(self::key($user), ['hash' => Hash::make($code), 'attempts' => 0], now()->addMinutes(self::MINUTES));

        // Après la réponse : le visiteur n'attend pas WhatsApp, Orange ou le serveur d'e-mails.
        \Illuminate\Support\defer(function () use ($user, $via, $code) {
            try {
                if ($via === 'phone') {
                    Messenger::toUser($user, 'code_connexion', [$code, (string) self::MINUTES], always: true);
                } else {
                    $user->notifyNow(new Notice(
                        "Votre code de connexion : {$code}",
                        ["Voici votre code pour vous connecter à DEAL TO DEAL : {$code}", 'Il est valable '.self::MINUTES.' minutes.'],
                        note: 'Ne donnez ce code à personne, même à notre équipe. Si vous n\'avez rien demandé, ignorez cet e-mail : votre compte reste protégé.',
                    ));
                }
            } catch (Throwable $e) {
                report($e);
            }
        });

        return $code;
    }

    /** Vérifie le code. 'ok', 'wrong' (il reste des essais), ou 'expired' (plus de code valable). */
    public static function check(User $user, string $code): string
    {
        $entry = Cache::get(self::key($user));
        if (! $entry || $entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget(self::key($user));

            return 'expired';
        }
        if (! Hash::check($code, $entry['hash'])) {
            $entry['attempts']++;
            Cache::put(self::key($user), $entry, now()->addMinutes(self::MINUTES));

            return $entry['attempts'] >= self::MAX_ATTEMPTS ? 'expired' : 'wrong';
        }
        Cache::forget(self::key($user));

        return 'ok';
    }

    private static function key(User $user): string
    {
        return 'login-code:'.$user->id;
    }
}
