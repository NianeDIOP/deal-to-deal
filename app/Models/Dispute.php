<?php

namespace App\Models;

use App\Enums\DisputeDecision;
use App\Enums\DisputeReason;
use App\Enums\DisputeStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Réclamation d'un acheteur sur une commande, arbitrée par DEAL TO DEAL.
 */
class Dispute extends Model
{
    protected $fillable = [
        'reference', 'order_id', 'buyer_id', 'shop_id', 'reason', 'status', 'deadline_at',
        'decision', 'refund_amount', 'decided_by', 'resolved_at', 'refunded_at',
    ];

    protected function casts(): array
    {
        return [
            'reason' => DisputeReason::class,
            'status' => DisputeStatus::class,
            'decision' => DisputeDecision::class,
            'refund_amount' => 'integer',
            'deadline_at' => 'datetime',
            'resolved_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public static function newReference(): string
    {
        do {
            $reference = 'LIT-'.now()->format('ymd').'-'.Str::upper(Str::random(4));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(DisputeMessage::class)->orderBy('id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereIn('disputes.status', DisputeStatus::open());
    }

    public function isOpen(): bool
    {
        return $this->status->isOpen();
    }

    public function isLate(): bool
    {
        return $this->isOpen() && $this->deadline_at->isPast();
    }
}
