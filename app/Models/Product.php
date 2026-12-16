<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\ShopStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_id', 'category_id', 'name', 'slug', 'description', 'unit', 'price',
        'min_quantity', 'stock', 'image_path', 'status', 'is_featured', 'sold_count',
    ];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'price' => 'integer',
            'min_quantity' => 'integer',
            'stock' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (empty($product->slug)) {
                $product->slug = static::uniqueSlug($product->name);
            }
        });
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produit';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function priceTiers(): HasMany
    {
        return $this->hasMany(ProductPriceTier::class)->orderBy('min_quantity');
    }

    /** Produits visibles par les acheteurs : publiés, chez un fournisseur vérifié. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', ProductStatus::Published)
            ->whereHas('shop', fn (Builder $q) => $q->where('status', ShopStatus::Approved));
    }

    /** Prix unitaire appliqué pour une quantité donnée (prix dégressifs). */
    public function unitPriceFor(int $quantity): int
    {
        $tiers = $this->relationLoaded('priceTiers') ? $this->priceTiers : $this->priceTiers()->get();

        $price = $this->price;
        foreach ($tiers->sortBy('min_quantity') as $tier) {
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

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    public function isVisible(): bool
    {
        return $this->status === ProductStatus::Published
            && $this->shop?->status === ShopStatus::Approved;
    }
}
