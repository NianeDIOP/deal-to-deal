<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Models\Concerns\HasReviews;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fiche produit commune du catalogue. Les prix, stocks et délais sont portés
 * par les offres des fournisseurs (Offer), qui se font concurrence sur la fiche.
 */
class Product extends Model
{
    use HasFactory, HasReviews;

    protected $fillable = [
        'category_id', 'created_by_shop_id', 'name', 'slug', 'description',
        'unit', 'image_path', 'gallery', 'status', 'is_featured',
    ];

    protected $appends = ['image_url'];

    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'is_featured' => 'boolean',
            'gallery' => 'array',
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

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function creatorShop(): BelongsTo
    {
        return $this->belongsTo(Shop::class, 'created_by_shop_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /**
     * Offres en vente chez des fournisseurs vérifiés. Pas de tri ici : la relation
     * sert aussi aux agrégats (withMin, withSum), qu'un ORDER BY casserait sous PostgreSQL.
     */
    public function sellingOffers(): HasMany
    {
        return $this->hasMany(Offer::class)->selling();
    }

    /** Produits visibles par les acheteurs : publiés, avec au moins une offre en vente. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('products.status', ProductStatus::Published)
            ->whereHas('offers', fn (Builder $q) => $q->selling());
    }

    /** Ce qu'il faut charger pour afficher une carte produit. */
    public function scopeWithCardData(Builder $query): Builder
    {
        return $query->withRating()->with([
            'category:id,name,icon',
            'sellingOffers.priceTiers',
            'sellingOffers.shop:id,name,slug,city,status',
        ]);
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? Storage::disk('public')->url($this->image_path) : null;
    }

    /** Nombre maximum de photos d'un produit. */
    public const MAX_PHOTOS = 6;

    /** Chemins de toutes les photos, la principale en premier. */
    public function photoPaths(): array
    {
        return array_values(array_filter([$this->image_path, ...($this->gallery ?? [])]));
    }

    /** Adresses de toutes les photos, la principale en premier. */
    public function getImageUrlsAttribute(): array
    {
        return array_map(fn (string $p) => Storage::disk('public')->url($p), $this->photoPaths());
    }

    public function isPublished(): bool
    {
        return $this->status === ProductStatus::Published;
    }

    /** Le fournisseur créateur peut corriger la fiche tant qu'elle n'est pas publiée. */
    public function isEditableBy(Shop $shop): bool
    {
        // Le fournisseur qui a créé la fiche la garde à jour, même publiée.
        return $this->created_by_shop_id === $shop->id;
    }
}
