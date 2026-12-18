<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ligne de l'historique des paramètres : qui a changé quoi, et quand. */
class SettingChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'summary', 'ip'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
