<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Wave = 'wave';
    case OrangeMoney = 'orange_money';
    case FreeMoney = 'free_money';
    case Card = 'carte';
    case CashOnDelivery = 'livraison';

    public function label(): string
    {
        return match ($this) {
            self::Wave => 'Wave',
            self::OrangeMoney => 'Orange Money',
            self::FreeMoney => 'Free Money',
            self::Card => 'Carte bancaire',
            self::CashOnDelivery => 'Paiement à la livraison',
        };
    }

    /** Moyens proposés aujourd'hui (le paiement à la livraison viendra plus tard). */
    public static function available(): array
    {
        return [self::Wave, self::OrangeMoney, self::FreeMoney, self::Card];
    }
}
