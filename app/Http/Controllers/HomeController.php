<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Models\Shop;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page d'accueil, construite sur la maquette AO02. Tous les chiffres viennent
 * de la base : une section sans donnée n'est pas affichée.
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $buyer = $request->user()?->isBuyer() ? $request->user() : null;
        $cards = fn () => Product::visible()->withCardData();

        $deals = ! \App\Support\Features::on('deals') ? collect() : ProductPresenter::cards($cards()
            ->whereHas('offers', fn ($q) => $q->selling()->onPromo())->take(30)->get())
            // Une promotion n'est mise en avant que si elle porte sur l'offre la moins chère.
            ->filter(fn (array $p) => $p['promo_percent'])
            ->sortByDesc('promo_percent')->take(6)->values();

        $fast = $cards()->whereHas('offers', fn ($q) => $q->selling()->where('delivery_days', '<=', 1));

        return Inertia::render('Home', [
            'categories' => $categories = Category::roots()->active()
                ->with(['children' => fn ($q) => $q->active()->withCount(['products' => fn ($q) => $q->visible()])])
                ->get(['id', 'name', 'slug', 'icon']),
            'popular' => $categories->pluck('children')->flatten()->sortByDesc('products_count')->take(8)->values(),
            'deals' => $deals,
            'latest' => ($product = $cards()->latest()->first()) ? ProductPresenter::card($product) : null,
            'fast' => ['count' => (clone $fast)->count(), 'product' => ($product = $fast->latest()->first()) ? ProductPresenter::card($product) : null],
            'wholesale' => ProductPresenter::cards($cards()
                ->withCount(['offers as competing' => fn ($q) => $q->selling()])
                ->orderByDesc('competing')->orderBy('name')->take(5)->get()),
            'requests' => $this->openRequests(),
            'shops' => Shop::approved()->withCount(['offers as products_count' => fn ($q) => $q->visible()])
                ->orderByDesc('products_count')->take(3)->get()->map(fn (Shop $s) => ShopPresenter::card($s)),
            'recommended' => $this->recommended($buyer),
            'account' => $buyer ? $this->account($buyer) : null,
            'stats' => [
                'suppliers' => Shop::approved()->count(),
                'products' => Product::visible()->count(),
            ],
        ]);
    }

    /** Demandes de devis ouvertes : le besoin et la ville, jamais le commerçant. */
    private function openRequests(): array
    {
        return [
            'items' => QuoteRequest::open()->withCount('quotes')->latest()->take(5)->get()
                ->map(fn (QuoteRequest $r) => [
                    ...$r->only(['id', 'title', 'quantity', 'unit', 'delivery_city', 'quotes_count']),
                    'created_at' => $r->created_at->toIso8601String(),
                ]),
            'month_count' => QuoteRequest::where('created_at', '>=', now()->startOfMonth())->count(),
        ];
    }

    /** Produits des catégories déjà achetées d'abord, puis les meilleures ventes. */
    private function recommended(?User $buyer): array
    {
        $bought = $buyer
            ? Category::whereIn('id', Product::whereIn('id', $buyer->orders()
                ->join('order_items', 'order_items.order_id', '=', 'orders.id')
                ->whereNotNull('order_items.product_id')->select('order_items.product_id'))->select('category_id'))->get(['id', 'name'])
            : collect();

        $query = fn () => Product::visible()->withCardData()->withSum('sellingOffers as total_sold', 'sold_count')->orderByDesc('total_sold');
        $first = $bought->isNotEmpty() ? $query()->whereIn('category_id', $bought->pluck('id'))->take(6)->get() : collect();
        $products = $first->concat($query()->whereKeyNot($first->pluck('id'))->take(12 - $first->count())->get());
        $cards = ProductPresenter::cards($products);
        $top = $cards->max('sold_count');

        return [
            'based_on' => $bought->pluck('name')->take(2)->values(),
            'products' => $cards->map(fn (array $p) => [...$p, 'is_best' => $top > 0 && $p['sold_count'] === $top]),
        ];
    }

    /** Encart « Bonjour » : ancienneté et commande en cours. */
    private function account(User $buyer): array
    {
        $order = $buyer->orders()->with('items.product.category')
            ->whereNotIn('status', [OrderStatus::Delivered, OrderStatus::Cancelled])->latest()->latest('id')->first();
        $item = $order?->items->first();
        $steps = [OrderStatus::Pending->value => 25, OrderStatus::Confirmed->value => 50, OrderStatus::Shipped->value => 75];

        $toReview = $buyer->orders()->where('status', OrderStatus::Delivered)
            ->whereHas('items', fn ($q) => $q->doesntHave('review'))->latest('delivered_at')->first(['id', 'reference']);

        return [
            'to_review' => $toReview?->only(['id', 'reference']),
            'since' => $buyer->created_at?->year,
            'order' => $order ? [
                'id' => $order->id,
                'reference' => $order->reference,
                'status' => $order->status->value,
                'status_label' => $order->status->label(),
                'progress' => $steps[$order->status->value] ?? 0,
                'item' => $item?->product_name,
                'image_url' => $item?->product?->image_url,
                'icon' => $item?->product?->category?->icon,
            ] : null,
        ];
    }
}
