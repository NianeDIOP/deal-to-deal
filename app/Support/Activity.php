<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Str;
use Throwable;

/** Écrit dans le journal d'activité. Une erreur d'écriture ne bloque jamais l'action elle-même. */
class Activity
{
    public const CATEGORIES = [
        'connexion' => 'Connexions',
        'comptes' => 'Comptes',
        'boutiques' => 'Boutiques',
        'catalogue' => 'Catalogue',
        'controle' => 'Centre de contrôle',
    ];

    public static function log(string $category, string $summary, ?int $userId = null): void
    {
        try {
            ActivityLog::create([
                'user_id' => $userId ?? auth()->id(),
                'category' => $category,
                'summary' => Str::limit($summary, 250),
                'ip' => request()?->ip(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
