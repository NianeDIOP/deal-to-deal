<?php

namespace App\Support;

use App\Enums\PaymentMethod;
use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Paramètres de paiement réglés par le super administrateur.
 * Tant que rien n'est enregistré, les valeurs de config/marketplace.php s'appliquent.
 */
class PaymentSettings
{
    public const PROVIDERS = [
        'manuel' => 'Aucun : paiements suivis à la main',
        'paydunya' => 'PayDunya',
        'paytech' => 'PayTech',
    ];

    /** Clés à demander pour chaque agrégateur (fournies dans son espace marchand). */
    public const KEYS = [
        'paydunya' => ['master_key' => 'Clé principale (Master Key)', 'private_key' => 'Clé privée (Private Key)', 'public_key' => 'Clé publique (Public Key)', 'token' => 'Jeton (Token)'],
        'paytech' => ['api_key' => 'Clé API (API_KEY)', 'api_secret' => 'Clé secrète (API_SECRET)'],
    ];

    public static function provider(): string
    {
        $provider = Setting::value('payment.provider', 'manuel');

        return isset(self::PROVIDERS[$provider]) ? $provider : 'manuel';
    }

    /** test : aucun argent réel ne circule. live : vrais paiements. */
    public static function mode(): string
    {
        return Setting::value('payment.mode') === 'live' ? 'live' : 'test';
    }

    /** @return PaymentMethod[] moyens proposés aux acheteurs, dans l'ordre d'affichage */
    public static function enabledMethods(): array
    {
        $saved = Setting::value('payment.methods');
        $values = $saved === null ? array_column(PaymentMethod::cases(), 'value') : (json_decode($saved, true) ?: []);

        return array_values(array_filter(PaymentMethod::cases(), fn (PaymentMethod $m) => in_array($m->value, $values, true)));
    }

    /** Plafond du paiement à la livraison, par commande. 0 = sans plafond. */
    public static function cashOnDeliveryMax(): int
    {
        return (int) Setting::value('payment.cod_max', 0);
    }

    public static function allowsCashOnDelivery(int $total): bool
    {
        return in_array(PaymentMethod::CashOnDelivery, self::enabledMethods(), true)
            && (self::cashOnDeliveryMax() === 0 || $total <= self::cashOnDeliveryMax());
    }

    /** Moyens possibles pour un montant donné (le paiement à la livraison a un plafond). */
    public static function methodsFor(int $total): array
    {
        return array_values(array_filter(self::enabledMethods(), fn (PaymentMethod $m) => $m !== PaymentMethod::CashOnDelivery || self::allowsCashOnDelivery($total)));
    }

    public static function commissionRate(): float
    {
        return (float) Setting::value('fees.commission_rate', config('marketplace.commission_rate'));
    }

    public static function deliveryFee(): int
    {
        return (int) Setting::value('fees.delivery_fee', config('marketplace.delivery_fee'));
    }

    /** 0 = jamais de livraison offerte. */
    public static function freeDeliveryThreshold(): int
    {
        return (int) Setting::value('fees.free_delivery_threshold', config('marketplace.free_delivery_threshold'));
    }

    /** Clé secrète en clair, pour parler à l'agrégateur. Jamais envoyée au navigateur. */
    public static function secret(string $provider, string $key): ?string
    {
        $stored = Setting::value("payment.{$provider}.{$key}");
        if (! $stored) {
            return null;
        }
        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return null; // APP_KEY a changé : la clé doit être saisie à nouveau
        }
    }

    /** Ce que l'écran peut montrer d'une clé : ses 4 derniers caractères seulement. */
    public static function secretHint(string $provider, string $key): ?string
    {
        $secret = self::secret($provider, $key);

        return $secret ? '•••• '.mb_substr($secret, -4) : null;
    }
}
