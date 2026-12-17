<?php

namespace App\Enums;

enum OfferStatus: string
{
    case Active = 'active';
    case Paused = 'pause';
    case Suspended = 'suspendue';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'En vente',
            self::Paused => 'En pause',
            self::Suspended => 'Suspendue par DEAL TO DEAL',
        };
    }

    /** Statuts que le fournisseur peut choisir lui-même (la suspension est réservée à l'administration). */
    public static function forSupplier(): array
    {
        return [self::Active, self::Paused];
    }
}
