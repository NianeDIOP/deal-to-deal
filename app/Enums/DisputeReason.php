<?php

namespace App\Enums;

enum DisputeReason: string
{
    case NotReceived = 'non_recue';
    case Incomplete = 'incomplete';
    case NotAsDescribed = 'non_conforme';
    case Damaged = 'endommagee';
    case Counterfeit = 'contrefacon';
    case Other = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::NotReceived => 'Commande jamais arrivée',
            self::Incomplete => 'Il manque des articles',
            self::NotAsDescribed => 'Ce n\'est pas ce que j\'ai commandé',
            self::Damaged => 'Articles abîmés',
            self::Counterfeit => 'Contrefaçon suspectée',
            self::Other => 'Autre problème',
        };
    }

    /** Icône de l'écran de choix, pour les personnes qui lisent peu. */
    public function icon(): string
    {
        return match ($this) {
            self::NotReceived => 'truck',
            self::Incomplete => 'minus',
            self::NotAsDescribed => 'x',
            self::Damaged => 'alert',
            self::Counterfeit => 'shield',
            self::Other => 'message',
        };
    }
}
