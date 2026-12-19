<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Reversement au fournisseur : l'argent de ses ventes reçues, moins la commission.
 * L'équipe envoie l'argent à la main (Wave, Orange Money…) puis l'enregistre ici.
 */
class Payout extends Model
{
    protected $fillable = [
        'reference', 'shop_id', 'orders_count', 'sales_total', 'refunds_total', 'commission_total',
        'collected_by_supplier', 'amount', 'method', 'account_number', 'account_name',
        'transaction_reference', 'note', 'recorded_by', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'orders_count' => 'integer',
            'sales_total' => 'integer',
            'refunds_total' => 'integer',
            'commission_total' => 'integer',
            'collected_by_supplier' => 'integer',
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    public static function newReference(): string
    {
        do {
            $reference = 'REV-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** Sens de l'argent, pour l'affichage. */
    public function direction(): string
    {
        return match (true) {
            $this->amount > 0 => 'versé au fournisseur',
            $this->amount < 0 => 'reçu du fournisseur',
            default => 'soldé sans versement',
        };
    }
}
