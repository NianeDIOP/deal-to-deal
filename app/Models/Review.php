<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Avis laissé après une livraison, sur une ligne de commande.
 */
class Review extends Model
{
    protected $fillable = [
        'order_item_id', 'buyer_id', 'shop_id', 'product_id', 'rating',
        'comment', 'reply', 'replied_at', 'is_hidden',
    ];

    protected function casts(): array
    {
        return ['rating' => 'integer', 'replied_at' => 'datetime', 'is_hidden' => 'boolean'];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'order_item_id');
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('reviews.is_hidden', false);
    }
}
