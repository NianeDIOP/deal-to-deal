<?php

namespace App\Http\Controllers\Supplier;

use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $products = $request->user()->shop->products()
            ->with('category:id,name,icon')
            ->when($request->input('q'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'unit' => $p->unit,
                'price' => $p->price,
                'min_quantity' => $p->min_quantity,
                'stock' => $p->stock,
                'sold_count' => $p->sold_count,
                'image_url' => $p->image_url,
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'category' => $p->category?->only(['name', 'icon']),
            ]);

        return Inertia::render('Supplier/Products/Index', [
            'products' => $products,
            'filters' => $request->only('q'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Supplier/Products/Form', [
            'product' => null,
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $shop = $request->user()->shop;

        DB::transaction(function () use ($request, $data, $shop) {
            $product = $shop->products()->create([
                ...collect($data)->except(['price_tiers', 'image'])->all(),
                'status' => ProductStatus::Pending,
                'image_path' => $request->file('image')?->store('produits', 'public'),
            ]);
            $product->priceTiers()->createMany($data['price_tiers'] ?? []);
        });

        return redirect()->route('supplier.products.index')
            ->with('success', 'Produit enregistré. Il sera visible après validation par l\'équipe DEAL TO DEAL.');
    }

    public function edit(Request $request, Product $product): Response
    {
        $this->authorizeProduct($request, $product);
        $product->load('priceTiers');

        return Inertia::render('Supplier/Products/Form', [
            'product' => [
                ...$product->only(['id', 'name', 'category_id', 'description', 'unit', 'price', 'min_quantity', 'stock', 'image_url']),
                'status' => $product->status->value,
                'status_label' => $product->status->label(),
                'price_tiers' => $product->priceTiers->map->only(['min_quantity', 'unit_price'])->values(),
            ],
            'categories' => $this->categoryOptions(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeProduct($request, $product);
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data, $product) {
            $attributes = collect($data)->except(['price_tiers', 'image'])->all();

            if ($request->hasFile('image')) {
                if ($product->image_path) {
                    Storage::disk('public')->delete($product->image_path);
                }
                $attributes['image_path'] = $request->file('image')->store('produits', 'public');
            }
            // Un produit refusé repart en modération après correction.
            if ($product->status === ProductStatus::Rejected) {
                $attributes['status'] = ProductStatus::Pending;
            }

            $product->update($attributes);
            $product->priceTiers()->delete();
            $product->priceTiers()->createMany($data['price_tiers'] ?? []);
        });

        return redirect()->route('supplier.products.index')->with('success', 'Produit mis à jour.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->authorizeProduct($request, $product);
        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }
        $product->delete();

        return back()->with('success', 'Produit supprimé.');
    }

    private function authorizeProduct(Request $request, Product $product): void
    {
        abort_unless($product->shop_id === $request->user()->shop->id, 404);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'description' => ['nullable', 'string', 'max:5000'],
            'unit' => ['required', 'string', 'max:30'],
            'price' => ['required', 'integer', 'min:1'],
            'min_quantity' => ['required', 'integer', 'min:1'],
            'stock' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
            'price_tiers' => ['nullable', 'array', 'max:5'],
            'price_tiers.*.min_quantity' => ['required', 'integer', 'min:2', 'distinct'],
            'price_tiers.*.unit_price' => ['required', 'integer', 'min:1', 'lt:price'],
        ], [
            'price_tiers.*.unit_price.lt' => 'Le prix d\'un palier doit être inférieur au prix de base.',
            'price_tiers.*.min_quantity.distinct' => 'Deux paliers ont la même quantité.',
        ], [
            'name' => 'nom',
            'category_id' => 'catégorie',
            'unit' => 'unité',
            'price' => 'prix',
            'min_quantity' => 'quantité minimum',
            'price_tiers.*.min_quantity' => 'quantité du palier',
            'price_tiers.*.unit_price' => 'prix du palier',
        ]);

        return $data;
    }

    private function categoryOptions()
    {
        return Category::roots()->active()->with(['children' => fn ($q) => $q->active()])->get(['id', 'name']);
    }
}
