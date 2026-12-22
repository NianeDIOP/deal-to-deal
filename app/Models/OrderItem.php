<?php

namespace App\Models;

use App\Support\Commissions;
use App\Support\PaymentSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'product_id', 'offer_id', 'product_name', 'unit', 'unit_price', 'quantity', 'line_total', 'commission_rate',
    ];

    protected static function booted(): void
    {
        // Taux de la catégorie du produit, figé à la commande. Sans produit, celui de la commande.
        static::creating(function (OrderItem $item) {
            $item->commission_rate ??= Commissions::rateForProduct($item->product_id)
                ?? $item->order?->commission_rate
                ?? PaymentSettings::commissionRate();
        });
    }

    protected function casts(): array
    {
        return ['unit_price' => 'integer', 'quantity' => 'integer', 'line_total' => 'integer', 'commission_rate' => 'float'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }
}
