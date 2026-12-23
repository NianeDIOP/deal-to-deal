<?php

namespace App\Messaging\Channels;

interface Channel
{
    /**
     * Envoie un message et renvoie l'identifiant donné par le service.
     *
     * @param  string  $to  numéro sur 9 chiffres, sans +221
     * @param  array  $template  modèle de App\Messaging\Templates
     * @param  array  $values  valeurs du modèle, dans l'ordre
     * @param  string  $text  texte complet déjà rempli (pour le SMS)
     *
     * @throws \RuntimeException si le service refuse ou ne répond pas
     */
    public function send(string $to, array $template, array $values, string $text): ?string;
}
