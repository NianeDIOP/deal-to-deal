<?php

namespace App\Enums;

enum QuoteStatus: string
{
    case Sent = 'envoye';
    case Accepted = 'accepte';
    case Declined = 'decline';

    public function label(): string
    {
        return match ($this) {
            self::Sent => 'En attente de réponse',
            self::Accepted => 'Accepté',
            self::Declined => 'Non retenu',
        };
    }
}
