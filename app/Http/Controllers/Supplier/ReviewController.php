<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderPresenter;
use App\Http\Controllers\ReviewPresenter;
use App\Models\Review;
use App\Models\Shop;
use App\Support\ContactFilter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Avis reçus par le fournisseur : il peut y répondre une fois, pas les modifier ni les supprimer. */
class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $shop = $this->shop($request);
        $unanswered = $request->input('filtre') === 'sans-reponse';

        return Inertia::render('Supplier/Reviews', [
            'reviews' => $shop->publishedReviews()->with(['buyer:id,city', 'item'])
                ->when($unanswered, fn ($q) => $q->whereNull('reply'))
                ->latest()->paginate(20)->withQueryString()
                ->through(fn (Review $r) => ReviewPresenter::review($r, OrderPresenter::FOR_SUPPLIER)),
            'summary' => Shop::whereKey($shop->id)->withRating()->first()->ratingSummary(),
            'distribution' => ReviewPresenter::distribution($shop->publishedReviews()),
            'filter' => $unanswered ? 'sans-reponse' : 'tous',
            'unansweredCount' => self::unansweredCount($shop),
        ]);
    }

    public function reply(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->shop_id === $this->shop($request)->id && ! $review->is_hidden, 404);
        abort_if($review->reply !== null, 422, 'Vous avez déjà répondu à cet avis.');

        $data = $request->validate(['reply' => ['required', 'string', 'max:1000']], [], ['reply' => 'réponse']);
        $review->update(['reply' => ContactFilter::clean(trim($data['reply'])), 'replied_at' => now()]);

        return back()->with('success', 'Réponse publiée.');
    }

    public static function unansweredCount(Shop $shop): int
    {
        return $shop->publishedReviews()->whereNull('reply')->count();
    }

    private function shop(Request $request): Shop
    {
        $shop = $request->user()->shop;
        abort_unless($shop, 403, 'Aucune boutique n\'est liée à ce compte.');

        return $shop;
    }
}
