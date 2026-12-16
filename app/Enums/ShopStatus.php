<?php

namespace App\Enums;

enum ShopStatus: string
{
    case Pending = 'en_attente';
    case Approved = 'valide';
    case Suspended = 'suspendu';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente de validation',
            self::Approved => 'Vérifié',
            self::Suspended => 'Suspendu',
        };
    }
}
