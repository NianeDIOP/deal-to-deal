<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Forme commune des produits envoyés aux pages Vue.
 */
class ProductPresenter
{
    public static function card(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'unit' => $product->unit,
            'price' => $product->price,
            'lowest_price' => $product->lowest_price,
            'min_quantity' => $product->min_quantity,
            'stock' => $product->stock,
            'sold_count' => $product->sold_count,
            'image_url' => $product->image_url,
            'category' => $product->category?->only(['id', 'name', 'icon']),
            'shop' => $product->shop?->only(['id', 'name', 'slug', 'city']),
        ];
    }

    public static function cards(Collection $products): Collection
    {
        return $products->map(fn (Product $p) => self::card($p))->values();
    }
}
