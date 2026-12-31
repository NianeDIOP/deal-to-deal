<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Review;
use App\Models\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'selection' => ['nullable', 'in:offres,expedition'],
            'tri' => ['nullable', 'in:recent,prix_asc,prix_desc,ventes'],
        ]);

        $category = isset($filters['categorie'])
            ? Category::where('slug', $filters['categorie'])->first()
            : null;
        $shop = isset($filters['fournisseur'])
            ? Shop::approved()->where('slug', $filters['fournisseur'])->first()
            : null;
        $min = $filters['prix_min'] ?? null;
        $max = $filters['prix_max'] ?? null;
        $selection = $filters['selection'] ?? null;
        if ($selection === 'offres' && ! \App\Support\Features::on('deals')) {
            $selection = null;
        }

        $products = Product::visible()
            ->withCardData()
            ->withMin('sellingOffers as best_price', DB::raw(Offer::finalPriceSql()))
            ->withSum('sellingOffers as total_sold', 'sold_count')
            ->when($filters['q'] ?? null, function ($query, $q) {
                $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                    ->orWhere('description', 'like', "%{$q}%"));
            })
            ->when($category, fn ($query) => $query->whereIn('category_id', $category->selfAndChildrenIds()))
            // Fournisseur et fourchette de prix : au moins une offre en vente qui correspond.
            ->when($shop || $min || $max || $selection, fn ($query) => $query->whereHas('offers', fn (Builder $o) => $o->selling()
                ->when($shop, fn ($q) => $q->where('shop_id', $shop->id))
                ->when($selection === 'offres', fn ($q) => $q->onPromo())
                ->when($selection === 'expedition', fn ($q) => $q->where('delivery_days', '<=', 1))
                ->when($min, fn ($q) => $q->whereRaw(Offer::finalPriceSql().' >= ?', [(int) $min]))
                ->when($max, fn ($q) => $q->whereRaw(Offer::finalPriceSql().' <= ?', [(int) $max]))))
            ->when($filters['tri'] ?? 'recent', function ($query, $sort) {
                match ($sort) {
                    'prix_asc' => $query->orderBy('best_price'),
                    'prix_desc' => $query->orderByDesc('best_price'),
                    'ventes' => $query->orderByDesc('total_sold'),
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
            // Vitrine d'un fournisseur : mêmes informations que sa carte (note, délai, année de vérification).
            'currentShop' => $shop && \App\Support\Features::on('shops_directory') ? ShopPresenter::card($shop) : null,
            'categories' => Category::roots()->active()->with(['children' => fn ($q) => $q->active()])->get(['id', 'name', 'slug', 'icon']),
        ]);
    }

    public function show(Request $request, string $slug): Response
    {
        $product = Product::visible()->withRating()
            ->where('slug', $slug)
            ->with([
                'category.parent',
                'sellingOffers.priceTiers',
                'sellingOffers.shop' => fn ($q) => $q->withRating(),
            ])
            ->firstOrFail();

        $similar = Product::visible()
            ->withCardData()
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->take(6)
            ->get();

        // Un fournisseur connecté voit s'il vend déjà ce produit, pour proposer son offre sinon.
        $user = $request->user();
        $myOfferId = $user?->isSupplier() && $user->shop
            ? $product->offers()->where('shop_id', $user->shop->id)->value('id')
            : null;

        return Inertia::render('Catalog/Show', [
            // Texte et image vus par Google et dans les partages WhatsApp ou Facebook.
            'meta' => [
                'title' => $product->name.' · '.\App\Support\SiteSettings::name(),
                'description' => $product->description ?: $product->name.' en gros, auprès de fournisseurs vérifiés du Sénégal.',
                'image' => $product->image_url ? url($product->image_url) : null,
            ],
            'product' => [
                ...ProductPresenter::card($product),
                'description' => $product->description,
                'image_urls' => $product->image_urls,
                'category' => [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                    'slug' => $product->category->slug,
                    'icon' => $product->category->icon,
                    'parent' => $product->category->parent?->only(['name', 'slug']),
                ],
            ],
            // La moins chère d'abord, puis la plus rapide à livrer.
            'offers' => $product->sellingOffers
                ->sortBy(fn (Offer $o) => [$o->discounted($o->price), $o->delivery_days])
                ->map(fn (Offer $o) => ProductPresenter::offer($o))->values(),
            'similar' => ProductPresenter::cards($similar),
            'reviews' => [
                'items' => $product->publishedReviews()->with(['buyer:id,city', 'shop:id,name', 'item'])->latest()->take(30)->get()
                    ->map(fn (Review $r) => ReviewPresenter::review($r)),
                'distribution' => ReviewPresenter::distribution($product->publishedReviews()),
            ],
            'supplierOffer' => $user?->isSupplier() ? ['has_offer' => (bool) $myOfferId, 'offer_id' => $myOfferId] : null,
        ]);
    }
}
