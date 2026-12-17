<?php

namespace App\Models;

use App\Enums\QuoteStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Devis d'un fournisseur en réponse à une demande.
 */
class Quote extends Model
{
    protected $fillable = [
        'reference', 'quote_request_id', 'shop_id', 'unit_price', 'quantity',
        'delivery_days', 'valid_until', 'message', 'status', 'order_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'unit_price' => 'integer',
            'quantity' => 'integer',
            'delivery_days' => 'integer',
            'valid_until' => 'date',
        ];
    }

    public static function newReference(): string
    {
        do {
            $reference = 'DV-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class, 'quote_request_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function total(): int
    {
        return $this->unit_price * $this->quantity;
    }

    public function isValid(): bool
    {
        return $this->valid_until->endOfDay()->isFuture();
    }
}
