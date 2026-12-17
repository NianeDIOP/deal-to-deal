<?php

namespace App\Models;

use App\Enums\OfferStatus;
use App\Enums\ProductStatus;
use App\Enums\ShopStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Offre d'un fournisseur sur un produit du catalogue.
 */
class Offer extends Model
{
    protected $fillable = [
        'product_id', 'shop_id', 'price', 'min_quantity', 'stock',
        'delivery_days', 'status', 'sold_count',
    ];

    protected function casts(): array
    {
        return [
            'status' => OfferStatus::class,
            'price' => 'integer',
            'min_quantity' => 'integer',
            'stock' => 'integer',
            'delivery_days' => 'integer',
            'sold_count' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function priceTiers(): HasMany
    {
        return $this->hasMany(OfferPriceTier::class)->orderBy('min_quantity');
    }

    /** Offres en vente chez un fournisseur vérifié (le statut du produit est vérifié à part). */
    public function scopeSelling(Builder $query): Builder
    {
        return $query->where('offers.status', OfferStatus::Active)
            ->whereHas('shop', fn (Builder $q) => $q->where('status', ShopStatus::Approved));
    }

    /** Offres visibles par les acheteurs : en vente, chez un fournisseur vérifié, sur un produit publié. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->selling()
            ->whereHas('product', fn (Builder $q) => $q->where('status', ProductStatus::Published));
    }

    /** Prix unitaire appliqué pour une quantité donnée (prix dégressifs). */
    public function unitPriceFor(int $quantity): int
    {
        $tiers = $this->relationLoaded('priceTiers') ? $this->priceTiers : $this->priceTiers()->get();

        $price = $this->price;
        foreach ($tiers as $tier) {
            if ($quantity >= $tier->min_quantity && $tier->unit_price < $price) {
                $price = $tier->unit_price;
            }
        }

        return $price;
    }

    /** Prix le plus bas possible (meilleur palier). */
    public function getLowestPriceAttribute(): int
    {
        $tiers = $this->relationLoaded('priceTiers') ? $this->priceTiers : collect();

        return (int) min($this->price, $tiers->min('unit_price') ?? $this->price);
    }

    public function isVisible(): bool
    {
        return $this->status === OfferStatus::Active
            && $this->shop?->status === ShopStatus::Approved
            && $this->product?->status === ProductStatus::Published;
    }
}
