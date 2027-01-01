<?php

namespace App\Http\Controllers\Admin;

use App\Support\Activity;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Notify;
use App\Support\ProductEditor;
use App\Enums\OfferStatus;
use App\Models\Category;
use App\Models\Offer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->input('statut', ProductStatus::Pending->value);

        $products = Product::with(['creatorShop:id,name,status', 'category:id,name,icon'])
            ->withCount('offers')
            ->withMin('offers as best_price', 'price')
            ->when($status !== 'tous', fn ($q) => $q->where('status', $status))
            ->when($request->input('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Product $p) => [
                ...$p->only(['id', 'name', 'slug', 'unit', 'image_url', 'image_urls', 'description', 'is_featured', 'offers_count']),
                'price' => (int) $p->best_price,
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'shop' => $p->creatorShop?->only(['id', 'name']),
                'category' => $p->category?->only(['name', 'icon']),
            ]);

        return Inertia::render('Admin/Products', [
            'products' => $products,
            'filters' => ['statut' => $status, 'q' => $request->input('q')],
            'statuses' => collect(ProductStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::enum(ProductStatus::class)],
            'is_featured' => ['sometimes', 'boolean'],
        ]);
        $product->update($data);
        if ($product->wasChanged('status')) {
            Notify::productReviewed($product);
            Activity::log('catalogue', "Produit « {$product->name} » : {$product->status->label()}");
        }

        return back()->with('success', "« {$product->name} » mis à jour.");
    }

    /** Fiche complète à corriger : nom, catégorie, description, photos, et toutes les offres. */
    public function edit(Product $product): Response
    {
        $product->load(['category:id,name,icon', 'creatorShop:id,name', 'offers.shop:id,name,slug', 'offers.priceTiers']);

        return Inertia::render('Admin/ProductEdit', [
            'product' => [
                ...$product->only(['id', 'name', 'slug', 'category_id', 'unit', 'description']),
                'photos' => collect($product->photoPaths())->map(fn ($p) => ['path' => $p, 'url' => Storage::disk('public')->url($p)])->values(),
                'status' => $product->status->value,
                'status_label' => $product->status->label(),
                'shop' => $product->creatorShop?->name,
                'category' => $product->category?->only(['name', 'icon']),
            ],
            'offers' => $product->offers->sortBy('price')->map(fn (Offer $o) => [
                ...ProductEditor::offerForm($o),
                'shop' => $o->shop->only(['id', 'name', 'slug']),
                'sold_count' => $o->sold_count,
            ])->values(),
            'categories' => Category::roots()->with('children')->get(['id', 'name']),
            'offerStatuses' => collect(OfferStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
        ]);
    }

    public function updateSheet(Request $request, Product $product): RedirectResponse
    {
        $data = ProductEditor::validatedProduct($request);
        DB::transaction(function () use ($request, $product, $data) {
            $product->update($data);
            ProductEditor::savePhotos($request, $product);
        });
        Activity::log('catalogue', "Fiche « {$product->name} » modifiée par l'administration");

        return back()->with('success', 'Fiche produit enregistrée.');
    }

    public function updateOffer(Request $request, Offer $offer): RedirectResponse
    {
        $data = ProductEditor::validatedOffer($request, OfferStatus::cases());
        $before = $offer->price;
        DB::transaction(fn () => ProductEditor::saveOffer($offer, $data));
        $offer->load('shop.owner', 'product');

        $shop = $offer->shop;
        Activity::log('catalogue', "Offre de {$shop->name} sur « {$offer->product->name} » modifiée par l'administration"
            .($before !== $offer->price ? " (prix {$before} → {$offer->price} FCFA)" : ''));
        Notify::offerChangedByAdmin($offer);

        return back()->with('success', "Offre de {$shop->name} enregistrée.");
    }
}
