<?php

namespace App\Enums;

enum ProductStatus: string
{
    case Draft = 'brouillon';
    case Pending = 'en_attente';
    case Published = 'publie';
    case Rejected = 'refuse';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Brouillon',
            self::Pending => 'En attente de modération',
            self::Published => 'Publié',
            self::Rejected => 'Refusé',
        };
    }
}
