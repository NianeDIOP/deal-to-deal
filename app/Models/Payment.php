<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Payment extends Model
{
    public const PENDING = 'en_attente';
    public const PAID = 'paye';
    public const CANCELLED = 'annule';
    /** Argent reçu mais impossible à rattacher normalement (montant faux, commande annulée) : à traiter à la main. */
    public const PROBLEM = 'a_verifier';

    protected $fillable = [
        'reference', 'buyer_id', 'provider', 'mode', 'amount', 'status',
        'provider_token', 'checkout_url', 'problem', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_at' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public static function newReference(): string
    {
        do {
            $reference = 'PAY-'.now()->format('ymd').'-'.Str::upper(Str::random(8));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
