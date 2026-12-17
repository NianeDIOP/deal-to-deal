<?php

namespace App\Models;

use App\Enums\OfferStatus;
use App\Enums\ProductStatus;
use App\Enums\ShopStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

/**
 * Offre d'un fournisseur sur un produit du catalogue.
 */
class Offer extends Model
{
    protected $fillable = [
        'product_id', 'shop_id', 'price', 'promo_percent', 'promo_ends_at', 'min_quantity', 'stock',
        'delivery_days', 'status', 'sold_count',
    ];

    protected function casts(): array
    {
        return [
            'status' => OfferStatus::class,
            'price' => 'integer',
            'promo_percent' => 'integer',
            'promo_ends_at' => 'datetime',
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

    /** Offres en promotion en ce moment. */
    public function scopeOnPromo(Builder $query): Builder
    {
        return $query->whereNotNull('offers.promo_percent')->where('offers.promo_ends_at', '>', now());
    }

    public function hasPromo(): bool
    {
        return $this->promo_percent !== null && $this->promo_ends_at !== null && $this->promo_ends_at->isFuture();
    }

    /** Prix après la promotion en cours, s'il y en a une. */
    public function discounted(int $price): int
    {
        return $this->hasPromo() ? (int) round($price * (100 - $this->promo_percent) / 100) : $price;
    }

    /** Même calcul en SQL, pour trier et filtrer le catalogue sur le prix réellement payé. */
    public static function finalPriceSql(): string
    {
        $now = now()->format('Y-m-d H:i:s');

        return "CASE WHEN offers.promo_percent IS NOT NULL AND offers.promo_ends_at > '{$now}'"
            .' THEN ROUND(offers.price * (100 - offers.promo_percent) / 100.0) ELSE offers.price END';
    }

    /** Paliers tels que l'acheteur les paie, promotion comprise. */
    public function finalTiers(): Collection
    {
        return $this->priceTiers->map(fn (OfferPriceTier $t) => [
            'min_quantity' => $t->min_quantity,
            'unit_price' => $this->discounted($t->unit_price),
        ])->values();
    }

    /** Prix unitaire payé pour une quantité donnée : palier atteint, promotion comprise. */
    public function unitPriceFor(int $quantity): int
    {
        $tiers = $this->relationLoaded('priceTiers') ? $this->priceTiers : $this->priceTiers()->get();

        $price = $this->price;
        foreach ($tiers as $tier) {
            if ($quantity >= $tier->min_quantity && $tier->unit_price < $price) {
                $price = $tier->unit_price;
            }
        }

        return $this->discounted($price);
    }

    /** Prix le plus bas possible (meilleur palier, promotion comprise). */
    public function getLowestPriceAttribute(): int
    {
        $tiers = $this->relationLoaded('priceTiers') ? $this->priceTiers : collect();

        return $this->discounted((int) min($this->price, $tiers->min('unit_price') ?? $this->price));
    }

    public function isVisible(): bool
    {
        return $this->status === OfferStatus::Active
            && $this->shop?->status === ShopStatus::Approved
            && $this->product?->status === ProductStatus::Published;
    }
}
