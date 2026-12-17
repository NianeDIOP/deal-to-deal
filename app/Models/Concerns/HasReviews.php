<?php

namespace App\Models\Concerns;

use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Notes d'un produit ou d'une boutique, calculées sur les avis publiés. */
trait HasReviews
{
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function publishedReviews(): HasMany
    {
        return $this->reviews()->published();
    }

    public function scopeWithRating(Builder $query): Builder
    {
        return $query->withAvg('publishedReviews as rating_average', 'rating')
            ->withCount('publishedReviews as reviews_count');
    }

    /** @return array{rating: ?float, reviews_count: int} nécessite withRating() */
    public function ratingSummary(): array
    {
        $count = (int) ($this->reviews_count ?? 0);

        return ['rating' => $count ? round((float) $this->rating_average, 1) : null, 'reviews_count' => $count];
    }
}
