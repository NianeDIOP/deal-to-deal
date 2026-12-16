<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CatalogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'categorie' => ['nullable', 'string', 'max:100'],
            'fournisseur' => ['nullable', 'string', 'max:100'],
            'prix_min' => ['nullable', 'integer', 'min:0'],
            'prix_max' => ['nullable', 'integer', 'min:0'],
            'tri' => ['nullable', 'in:recent,prix_asc,prix_desc,ventes'],
        ]);

        $category = isset($filters['categorie'])
            ? Category::where('slug', $filters['categorie'])->first()
            : null;
        $shop = isset($filters['fournisseur'])
            ? Shop::approved()->where('slug', $filters['fournisseur'])->first()
            : null;

        $products = Product::visible()
            ->with(['shop:id,name,slug,city', 'category:id,name,icon', 'priceTiers'])
            ->when($filters['q'] ?? null, function ($query, $q) {
                $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%"));
            })
            ->when($category, fn ($query) => $query->whereIn('category_id', $category->selfAndChildrenIds()))
            ->when($shop, fn ($query) => $query->where('shop_id', $shop->id))
            ->when($filters['prix_min'] ?? null, fn ($query, $min) => $query->where('price', '>=', $min))
            ->when($filters['prix_max'] ?? null, fn ($query, $max) => $query->where('price', '<=', $max))
            ->when($filters['tri'] ?? 'recent', function ($query, $sort) {
                match ($sort) {
                    'prix_asc' => $query->orderBy('price'),
                    'prix_desc' => $query->orderByDesc('price'),
                    'ventes' => $query->orderByDesc('sold_count'),
                    default => $query->latest(),
                };
            })
            ->paginate(24)
            ->withQueryString()
            ->through(fn (Product $p) => ProductPresenter::card($p));

        return Inertia::render('Catalog/Index', [
            'products' => $products,
            'filters' => $filters,
            'currentCategory' => $category?->only(['id', 'name', 'slug', 'parent_id']),
            'currentShop' => $shop?->only(['id', 'name', 'slug', 'city', 'description']),
            'categories' => Category::roots()->active()->with(['children' => fn ($q) => $q->active()])->get(['id', 'name', 'slug', 'icon']),
        ]);
    }

    public function show(string $slug): Response
    {
        $product = Product::where('slug', $slug)
            ->with(['shop', 'category.parent', 'priceTiers'])
            ->firstOrFail();

        abort_unless($product->isVisible(), 404);

        $similar = Product::visible()
            ->with(['shop:id,name,slug,city', 'category:id,name,icon', 'priceTiers'])
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->take(6)
            ->get();

        return Inertia::render('Catalog/Show', [
            'product' => [
                ...ProductPresenter::card($product),
                'description' => $product->description,
                'price_tiers' => $product->priceTiers->map->only(['min_quantity', 'unit_price'])->values(),
                'category' => [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                    'slug' => $product->category->slug,
                    'icon' => $product->category->icon,
                    'parent' => $product->category->parent?->only(['name', 'slug']),
                ],
                'shop' => [
                    ...$product->shop->only(['id', 'name', 'slug', 'city', 'description']),
                    'verified_at' => $product->shop->verified_at?->toDateString(),
                    'products_count' => $product->shop->products()->visible()->count(),
                ],
            ],
            'similar' => ProductPresenter::cards($similar),
        ]);
    }
}
