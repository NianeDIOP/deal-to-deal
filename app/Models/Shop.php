<?php

namespace App\Models;

use App\Enums\ShopStatus;
use App\Models\Concerns\HasReviews;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    use HasFactory, HasReviews;

    protected $fillable = [
        'user_id', 'name', 'slug', 'description', 'city', 'address',
        'phone', 'ninea', 'rccm', 'status', 'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShopStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    /** Fiches produit créées par cette boutique. */
    public function createdProducts(): HasMany
    {
        return $this->hasMany(Product::class, 'created_by_shop_id');
    }

    public function quotes(): HasMany
    {
        return $this->hasMany(Quote::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ShopStatus::Approved);
    }

    public function isApproved(): bool
    {
        return $this->status === ShopStatus::Approved;
    }
}
