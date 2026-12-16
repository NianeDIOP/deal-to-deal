<?php

namespace App\Http\Controllers;

use App\Enums\ShopStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        $productQuery = fn () => Product::visible()->with(['shop:id,name,slug,city', 'category:id,name,icon', 'priceTiers']);

        return Inertia::render('Home', [
            'categories' => Category::roots()->active()
                ->withCount(['products' => fn ($q) => $q->visible()])
                ->with(['children' => fn ($q) => $q->active()->withCount(['products' => fn ($q) => $q->visible()])])
                ->get(),
            'featured' => ProductPresenter::cards($productQuery()->where('is_featured', true)->latest()->take(8)->get()),
            'latest' => ProductPresenter::cards($productQuery()->latest()->take(12)->get()),
            'shops' => Shop::approved()->withCount(['products' => fn ($q) => $q->visible()])
                ->orderByDesc('products_count')->take(3)->get(['id', 'name', 'slug', 'city', 'description', 'verified_at']),
            'stats' => [
                'suppliers' => Shop::where('status', ShopStatus::Approved)->count(),
                'products' => Product::visible()->count(),
            ],
        ]);
    }
}
