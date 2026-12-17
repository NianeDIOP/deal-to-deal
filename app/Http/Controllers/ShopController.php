<?php

namespace App\Http\Controllers;

use App\Models\Shop;
use Inertia\Inertia;
use Inertia\Response;

/** Liste publique des fournisseurs vérifiés : vitrine et zone, jamais d'adresse ni de téléphone. */
class ShopController extends Controller
{
    public function index(): Response
    {
        $shops = Shop::approved()
            ->withCount(['offers as products_count' => fn ($q) => $q->visible()])
            ->orderByDesc('products_count')->orderBy('name')
            ->paginate(12)
            ->through(fn (Shop $s) => ShopPresenter::card($s));

        return Inertia::render('Shops/Index', ['shops' => $shops]);
    }
}
