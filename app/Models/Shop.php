<?php

namespace App\Models;

use App\Enums\ShopStatus;
use App\Models\Concerns\HasReviews;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Shop extends Model
{
    use HasFactory, HasReviews;

    protected $fillable = [
        'user_id', 'name', 'slug', 'description', 'logo_path', 'city', 'area', 'address',
        'phone', 'ninea', 'rccm', 'status', 'is_official', 'verified_at',
        'payout_method', 'payout_number', 'payout_name', 'payout_updated_at',
    ];

    /** Le compte de reversement ne part jamais vers une page par sérialisation complète. */
    // Jamais envoyés tels quels aux pages : adresse, téléphone et numéros officiels restent réservés à l'équipe
    // (les pages les demandent champ par champ quand elles en ont besoin).
    protected $hidden = ['payout_method', 'payout_number', 'payout_name', 'payout_updated_at', 'address', 'phone', 'ninea', 'rccm'];

    protected function casts(): array
    {
        return [
            'status' => ShopStatus::class,
            'is_official' => 'boolean',
            'verified_at' => 'datetime',
            'payout_updated_at' => 'datetime',
        ];
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    /**
     * Le nom et les numéros officiels (NINEA, RCCM) sont vérifiés par l'équipe à la validation :
     * ensuite, seule l'équipe peut les changer.
     */
    public function identityLocked(): bool
    {
        return $this->verified_at !== null || $this->status === ShopStatus::Approved;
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

    public function payouts(): HasMany
    {
        return $this->hasMany(Payout::class);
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
