<?php

namespace App\Models;

use App\Enums\QuoteRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Demande de devis d'un commerçant. Gratuite au lancement.
 */
class QuoteRequest extends Model
{
    /** Durée pendant laquelle les fournisseurs peuvent répondre. */
    public const OPEN_DAYS = 7;

    protected $fillable = [
        'reference', 'buyer_id', 'category_id', 'product_id', 'title', 'details',
        'quantity', 'unit', 'target_price', 'delivery_city', 'needed_by',
        'status', 'fee_amount', 'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => QuoteRequestStatus::class,
            'quantity' => 'integer',
            'target_price' => 'integer',
            'fee_amount' => 'integer',
            'needed_by' => 'date',
            'expires_at' => 'datetime',
        ];
    }

    public static function newReference(): string
    {
        do {
            $reference = 'DR-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    /** Demandes auxquelles les fournisseurs peuvent encore répondre. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('quote_requests.status', QuoteRequestStatus::Open)
            ->where('expires_at', '>', now());
    }

    public function isOpen(): bool
    {
        return $this->status === QuoteRequestStatus::Open && $this->expires_at->isFuture();
    }

    /** Statut affiché : une demande ouverte dont le délai est passé apparaît « Expirée ». */
    public function displayStatus(): array
    {
        if ($this->status === QuoteRequestStatus::Open && ! $this->expires_at->isFuture()) {
            return ['value' => 'expiree', 'label' => 'Expirée'];
        }

        return ['value' => $this->status->value, 'label' => $this->status->label()];
    }
}
