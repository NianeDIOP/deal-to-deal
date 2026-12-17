<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ReviewPresenter;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Modération des avis : un avis masqué n'est plus affiché et ne compte plus dans les notes. */
class ReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate(['filtre' => ['nullable', 'in:negatifs,masques']]);
        $filter = $filters['filtre'] ?? null;

        return Inertia::render('Admin/Reviews', [
            'reviews' => Review::with(['buyer', 'shop:id,name,slug', 'item.order:id,reference'])
                ->when($filter === 'negatifs', fn ($q) => $q->published()->where('rating', '<=', 2))
                ->when($filter === 'masques', fn ($q) => $q->where('is_hidden', true))
                ->latest()->paginate(20)->withQueryString()
                ->through(fn (Review $r) => [
                    ...ReviewPresenter::review($r),
                    'author' => $r->buyer?->company_name ?: $r->buyer?->name,
                    'order_reference' => $r->item?->order?->reference,
                    'is_hidden' => $r->is_hidden,
                ]),
            'filter' => $filter,
        ]);
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $data = $request->validate(['is_hidden' => ['required', 'boolean']]);
        $review->update($data);

        return back()->with('success', $review->is_hidden ? 'Avis masqué : il ne compte plus dans les notes.' : 'Avis de nouveau visible.');
    }
}
