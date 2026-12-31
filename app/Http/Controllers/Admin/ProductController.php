<?php

namespace App\Http\Controllers\Admin;

use App\Support\Activity;
use App\Enums\ProductStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Notify;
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
}
