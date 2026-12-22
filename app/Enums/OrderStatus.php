<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'en_attente';
    case Confirmed = 'confirmee';
    case Shipped = 'expediee';
    case Delivered = 'livree';
    case Cancelled = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente',
            self::Confirmed => 'Confirmée',
            self::Shipped => 'Expédiée',
            self::Delivered => 'Livrée',
            self::Cancelled => 'Annulée',
        };
    }

    /** Statuts que le fournisseur peut donner à partir du statut actuel. */
    public function nextForSupplier(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipped, self::Cancelled],
            self::Shipped => [self::Delivered],
            default => [],
        };
    }

    /**
     * Statuts que l'équipe DEAL TO DEAL peut donner. Comme le fournisseur, plus l'annulation
     * d'une commande en route (colis perdu, fournisseur injoignable). Une commande livrée se règle
     * par une réclamation, jamais par une annulation.
     */
    public function nextForAdmin(): array
    {
        return match ($this) {
            self::Shipped => [self::Delivered, self::Cancelled],
            default => $this->nextForSupplier(),
        };
    }
}
