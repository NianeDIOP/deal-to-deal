<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Pending = 'en_attente';
    case Paid = 'paye';
    case Refunded = 'rembourse';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente de paiement',
            self::Paid => 'Payé',
            self::Refunded => 'Remboursé',
        };
    }
}
