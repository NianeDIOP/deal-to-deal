<?php

namespace App\Http\Controllers;

use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Avis tels qu'ils sont affichés. L'acheteur reste anonyme : le public voit
 * « Commerçant vérifié » et sa ville, le fournisseur un code client.
 */
class ReviewPresenter
{
    public static function review(Review $review, string $viewer = OrderPresenter::FOR_BUYER): array
    {
        return [
            'id' => $review->id,
            'rating' => $review->rating,
            'comment' => $review->comment,
            'reply' => $review->reply,
            'author' => $viewer === OrderPresenter::FOR_SUPPLIER ? OrderPresenter::buyerCode($review->buyer_id) : 'Commerçant vérifié',
            'city' => $review->buyer?->city,
            'quantity' => $review->item?->quantity,
            'unit' => $review->item?->unit,
            'shop_name' => $review->relationLoaded('shop') ? $review->shop?->name : null,
            'product_name' => $review->item?->product_name,
            'created_at' => $review->created_at?->toIso8601String(),
        ];
    }

    /** Répartition des notes, de 5 à 1 étoile. */
    public static function distribution(Builder|Relation $reviews): array
    {
        $counts = $reviews->toBase()->reorder()->select('rating')->selectRaw('COUNT(*) as total')->groupBy('rating')->pluck('total', 'rating');

        return collect([5, 4, 3, 2, 1])->map(fn (int $stars) => ['stars' => $stars, 'count' => (int) ($counts[$stars] ?? 0)])->all();
    }
}
