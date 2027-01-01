<?php

namespace App\Http\Controllers\Supplier;

use App\Enums\OfferStatus;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use App\Models\Shop;
use App\Support\Activity;
use App\Support\ProductEditor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Les « produits » du fournisseur sont ses offres. Il peut :
 * - vendre un produit déjà publié au catalogue : son offre est en vente tout de suite ;
 * - créer une nouvelle fiche produit avec son offre : la fiche passe en modération.
 */
class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $offers = $this->shop($request)->offers()
            ->with(['product.category:id,name,icon'])
            ->when($request->input('q'), fn ($q, $term) => $q->whereHas('product', fn ($p) => $p->where('name', 'like', "%{$term}%")))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Offer $o) => [
                'id' => $o->id,
                'name' => $o->product->name,
                'slug' => $o->product->slug,
                'unit' => $o->product->unit,
                'image_url' => $o->product->image_url,
                'category' => $o->product->category?->only(['name', 'icon']),
                'price' => $o->price,
                'promo_percent' => $o->hasPromo() ? $o->promo_percent : null,
                'promo_ends_at' => $o->hasPromo() ? $o->promo_ends_at->toIso8601String() : null,
                'min_quantity' => $o->min_quantity,
                'stock' => $o->stock,
                'sold_count' => $o->sold_count,
                'competitors' => $o->product->offers()->whereKeyNot($o->id)->selling()->count(),
                'status' => $o->status->value,
                'status_label' => $o->status->label(),
                'product_status' => $o->product->status->value,
                'product_status_label' => $o->product->status->label(),
            ]);

        return Inertia::render('Supplier/Products/Index', [
            'products' => $offers,
            'filters' => $request->only('q'),
        ]);
    }

    public function create(Request $request): Response
    {
        $shop = $this->shop($request);
        $term = trim((string) $request->input('q'));
        $existing = $request->integer('produit')
            ? Product::where('status', ProductStatus::Published)->with('category:id,name,icon')->find($request->integer('produit'))
            : null;

        // Produits publiés que ce fournisseur ne vend pas encore, pour éviter les doublons de fiche.
        $matches = $term !== '' && ! $existing
            ? Product::where('status', ProductStatus::Published)
                ->where('name', 'like', "%{$term}%")
                ->whereDoesntHave('offers', fn ($q) => $q->where('shop_id', $shop->id))
                ->with('category:id,name,icon')
                ->withCount(['offers as offers_count' => fn ($q) => $q->selling()])
                ->take(10)->get()
                ->map(fn (Product $p) => [
                    ...$p->only(['id', 'name', 'unit', 'image_url', 'offers_count']),
                    'category' => $p->category?->only(['name', 'icon']),
                ])
            : [];

        if ($existing && $existing->offers()->where('shop_id', $shop->id)->exists()) {
            $existing = null; // déjà vendu par ce fournisseur : on repart sur une recherche
        }

        return Inertia::render('Supplier/Products/Form', [
            'offer' => null,
            'product' => $existing ? [
                ...$existing->only(['id', 'name', 'unit', 'description', 'image_url']),
                'category' => $existing->category?->only(['name', 'icon']),
                'editable' => false,
            ] : null,
            'search' => ['q' => $term, 'matches' => $matches],
            'categories' => $this->categoryOptions(),
            'offerStatuses' => $this->offerStatuses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $shop = $this->shop($request);

        // Vendre un produit déjà publié.
        if ($request->filled('product_id')) {
            $product = Product::where('status', ProductStatus::Published)->findOrFail($request->integer('product_id'));
            abort_if($product->offers()->where('shop_id', $shop->id)->exists(), 422, 'Vous vendez déjà ce produit.');
            $offerData = $this->validatedOffer($request);

            DB::transaction(fn () => ProductEditor::saveOffer($product->offers()->make(['shop_id' => $shop->id]), $offerData));

            return redirect()->route('supplier.products.index')
                ->with('success', "Votre offre sur « {$product->name} » est en vente.");
        }

        // Créer une nouvelle fiche produit avec son offre.
        $productData = ProductEditor::validatedProduct($request);
        $offerData = $this->validatedOffer($request);

        DB::transaction(function () use ($request, $productData, $offerData, $shop) {
            $product = Product::create([
                ...$productData,
                'created_by_shop_id' => $shop->id,
                'status' => ProductStatus::Pending,
            ]);
            ProductEditor::savePhotos($request, $product);
            ProductEditor::saveOffer($product->offers()->make(['shop_id' => $shop->id]), $offerData);
        });

        return redirect()->route('supplier.products.index')
            ->with('success', 'Produit enregistré. Il sera visible après validation par l\'équipe DEAL TO DEAL.');
    }

    public function edit(Request $request, Offer $offer): Response
    {
        $shop = $this->authorizeOffer($request, $offer);
        $offer->load(['priceTiers', 'product.category:id,name,icon']);
        $product = $offer->product;

        return Inertia::render('Supplier/Products/Form', [
            'offer' => ProductEditor::offerForm($offer),
            'product' => [
                ...$product->only(['id', 'name', 'category_id', 'unit', 'description', 'image_url']),
                'photos' => collect($product->photoPaths())->map(fn ($p) => ['path' => $p, 'url' => Storage::disk('public')->url($p)])->values(),
                'category' => $product->category?->only(['name', 'icon']),
                'status' => $product->status->value,
                'status_label' => $product->status->label(),
                'editable' => $product->isEditableBy($shop),
            ],
            'search' => null,
            'categories' => $this->categoryOptions(),
            'offerStatuses' => $this->offerStatuses(),
        ]);
    }

    public function update(Request $request, Offer $offer): RedirectResponse
    {
        $shop = $this->authorizeOffer($request, $offer);
        $product = $offer->product;
        $editable = $product->isEditableBy($shop);

        $offerData = $this->validatedOffer($request, $offer);
        // Sans les champs de la fiche (envoi de l'offre seule), seule l'offre change.
        $productData = $editable && $request->has('name') ? ProductEditor::validatedProduct($request) : null;

        DB::transaction(function () use ($request, $offer, $offerData, $product, $productData) {
            if ($productData !== null) {
                // Une fiche refusée repart en modération après correction.
                if ($product->status === ProductStatus::Rejected) {
                    $productData['status'] = ProductStatus::Pending;
                }
                $wasPublished = $product->isPublished();
                $product->update($productData);
                ProductEditor::savePhotos($request, $product);
                if ($wasPublished) {
                    Activity::log('catalogue', "Fiche « {$product->name} » modifiée par son fournisseur");
                }
            }
            ProductEditor::saveOffer($offer, $offerData);
        });

        return redirect()->route('supplier.products.index')->with('success', 'Offre mise à jour.');
    }

    public function destroy(Request $request, Offer $offer): RedirectResponse
    {
        $shop = $this->authorizeOffer($request, $offer);
        $product = $offer->product;

        DB::transaction(function () use ($offer, $product, $shop) {
            $offer->delete();
            // Une fiche non publiée, créée par ce fournisseur et sans autre offre, disparaît avec son offre.
            if ($product->isEditableBy($shop) && ! $product->isPublished() && ! $product->offers()->exists()) {
                Storage::disk('public')->delete($product->photoPaths());
                $product->delete();
            }
        });

        return back()->with('success', 'Offre supprimée.');
    }

    private function shop(Request $request): Shop
    {
        $shop = $request->user()->shop;
        abort_unless($shop, 403, 'Aucune boutique n\'est liée à ce compte.');

        return $shop;
    }

    private function authorizeOffer(Request $request, Offer $offer): Shop
    {
        $shop = $this->shop($request);
        abort_unless($offer->shop_id === $shop->id, 404);

        return $shop;
    }

    private function validatedOffer(Request $request, ?Offer $offer = null): array
    {
        // Le fournisseur peut mettre son offre en pause, pas lever une suspension de l'administration.
        $statuses = $offer?->status === OfferStatus::Suspended ? [OfferStatus::Suspended] : OfferStatus::forSupplier();

        return ProductEditor::validatedOffer($request, $statuses);
    }

    private function categoryOptions()
    {
        return Category::roots()->active()->with(['children' => fn ($q) => $q->active()])->get(['id', 'name']);
    }

    private function offerStatuses()
    {
        return collect(OfferStatus::forSupplier())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]);
    }
}
