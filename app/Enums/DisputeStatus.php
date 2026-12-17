<?php

namespace App\Enums;

enum DisputeStatus: string
{
    case AwaitingSupplier = 'attente_fournisseur';
    case Mediation = 'mediation';
    case Resolved = 'resolue';
    case Withdrawn = 'retiree';

    public function label(): string
    {
        return match ($this) {
            self::AwaitingSupplier => 'Attente du fournisseur',
            self::Mediation => 'En médiation',
            self::Resolved => 'Résolue',
            self::Withdrawn => 'Retirée',
        };
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }

    /** @return self[] */
    public static function open(): array
    {
        return [self::AwaitingSupplier, self::Mediation];
    }
}
