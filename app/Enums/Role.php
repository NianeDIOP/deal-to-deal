<?php

namespace App\Enums;

enum Role: string
{
    case Buyer = 'acheteur';
    case Supplier = 'fournisseur';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Buyer => 'Acheteur',
            self::Supplier => 'Fournisseur',
            self::Admin => 'Administrateur',
        };
    }

    /** Page d'arrivée après connexion. */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Buyer => 'home',
            self::Supplier => 'supplier.dashboard',
            self::Admin => 'admin.dashboard',
        };
    }
}
