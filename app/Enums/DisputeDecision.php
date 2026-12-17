<?php

namespace App\Enums;

enum DisputeDecision: string
{
    case FullRefund = 'remboursement_total';
    case PartialRefund = 'remboursement_partiel';
    case ReturnAndRefund = 'retour';
    case Rejected = 'rejet';

    public function label(): string
    {
        return match ($this) {
            self::FullRefund => 'Remboursement total',
            self::PartialRefund => 'Remboursement partiel',
            self::ReturnAndRefund => 'Retour de la marchandise, puis remboursement',
            self::Rejected => 'Réclamation non fondée',
        };
    }
}
