<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/** Paramètre réglé depuis l'administration (clé → valeur texte). */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    private const CACHE = 'settings.values';

    /** Toutes les valeurs, gardées en cache jusqu'au prochain changement. */
    public static function values(): array
    {
        return Cache::rememberForever(self::CACHE, fn () => Schema::hasTable('settings') ? static::query()->pluck('value', 'key')->all() : []);
    }

    public static function value(string $key, mixed $default = null): mixed
    {
        return static::values()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }
        Cache::forget(self::CACHE);
    }
}
