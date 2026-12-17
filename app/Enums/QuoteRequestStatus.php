<?php

namespace App\Enums;

enum QuoteRequestStatus: string
{
    case Open = 'ouverte';
    case Awarded = 'attribuee';
    case Closed = 'fermee';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Ouverte',
            self::Awarded => 'Devis accepté',
            self::Closed => 'Fermée',
        };
    }
}
