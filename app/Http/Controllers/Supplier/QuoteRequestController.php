<?php

namespace App\Http\Controllers\Supplier;

use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderPresenter;
use App\Http\Controllers\QuotePresenter;
use App\Models\Quote;
use App\Models\QuoteRequest;
use App\Models\Shop;
use App\Support\ContactFilter;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Demandes de devis côté fournisseur : voir les besoins des commerçants
 * (sans leur identité) et y répondre par un devis.
 */
class QuoteRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $shop = $this->shop($request);
        $tab = $request->input('onglet') === 'mes-devis' ? 'mes-devis' : 'a-traiter';

        $query = QuoteRequest::with(['category:id,name,icon', 'product:id,name,slug,image_path'])
            ->withCount('quotes')
            ->with(['quotes' => fn ($q) => $q->where('shop_id', $shop->id)]);

        $requests = ($tab === 'mes-devis'
                ? $query->whereHas('quotes', fn ($q) => $q->where('shop_id', $shop->id))->latest('updated_at')
                : $query->open()->whereDoesntHave('quotes', fn ($q) => $q->where('shop_id', $shop->id))->orderBy('expires_at'))
            ->paginate(20)
            ->withQueryString()
            ->through(fn (QuoteRequest $r) => [
                ...QuotePresenter::request($r, OrderPresenter::FOR_SUPPLIER),
                'my_quote' => ($mine = $r->quotes->first()) ? QuotePresenter::quote($mine) : null,
            ]);

        return Inertia::render('Supplier/Quotes/Index', [
            'requests' => $requests,
            'tab' => $tab,
            'counts' => [
                'a_traiter' => $this->pendingCount($shop),
                'mes_devis' => $shop->quotes()->count(),
            ],
            'canQuote' => $shop->isApproved(),
        ]);
    }

    public function show(Request $request, QuoteRequest $quoteRequest): Response
    {
        $shop = $this->shop($request);
        $mine = $quoteRequest->quotes()->where('shop_id', $shop->id)->first();
        // Une demande fermée n'est visible que par les fournisseurs qui y ont répondu.
        abort_unless($quoteRequest->isOpen() || $mine, 404);

        $quoteRequest->load(['category:id,name,icon', 'product:id,name,slug,image_path'])->loadCount('quotes');

        return Inertia::render('Supplier/Quotes/Show', [
            'request' => QuotePresenter::request($quoteRequest, OrderPresenter::FOR_SUPPLIER),
            'messageUrl' => $mine ? "/fournisseur/messages/{$quoteRequest->buyer_id}?demande={$quoteRequest->id}" : null,
            'myQuote' => $mine ? QuotePresenter::quote($mine) : null,
            'canQuote' => $shop->isApproved() && $quoteRequest->isOpen() && (! $mine || $mine->status === QuoteStatus::Sent),
        ]);
    }

    /** Envoyer ou modifier son devis, tant que la demande est ouverte. */
    public function respond(Request $request, QuoteRequest $quoteRequest): RedirectResponse
    {
        $shop = $this->shop($request);
        abort_unless($shop->isApproved(), 403, 'Votre boutique doit être validée pour envoyer des devis.');
        abort_unless($quoteRequest->isOpen(), 422, 'Cette demande n\'accepte plus de devis.');

        $data = $request->validate([
            'unit_price' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'delivery_days' => ['required', 'integer', 'min:0', 'max:60'],
            'valid_days' => ['required', 'integer', 'min:1', 'max:30'],
            'message' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'unit_price' => 'prix unitaire',
            'quantity' => 'quantité',
            'delivery_days' => 'délai de livraison',
            'valid_days' => 'durée de validité',
        ]);

        $quote = Quote::firstOrNew(['quote_request_id' => $quoteRequest->id, 'shop_id' => $shop->id]);
        abort_if($quote->exists && $quote->status !== QuoteStatus::Sent, 422, 'Ce devis ne peut plus être modifié.');

        $quote->fill([
            'unit_price' => $data['unit_price'],
            'quantity' => $data['quantity'],
            'delivery_days' => $data['delivery_days'],
            'valid_until' => now()->addDays($data['valid_days'])->toDateString(),
            'message' => ContactFilter::clean($data['message'] ?? null),
            'status' => QuoteStatus::Sent,
        ]);
        $quote->reference ??= Quote::newReference();
        $wasNew = ! $quote->exists;
        $quote->save();
        if ($wasNew) {
            Notify::quoteReceived($quote);
        }

        return redirect()->route('supplier.quotes.show', $quoteRequest)
            ->with('success', $wasNew ? "Devis {$quote->reference} envoyé au commerçant." : 'Devis mis à jour.');
    }

    /** Demandes ouvertes auxquelles ce fournisseur n'a pas encore répondu. */
    public static function pendingCount(Shop $shop): int
    {
        return QuoteRequest::open()->whereDoesntHave('quotes', fn ($q) => $q->where('shop_id', $shop->id))->count();
    }

    private function shop(Request $request): Shop
    {
        $shop = $request->user()->shop;
        abort_unless($shop, 403, 'Aucune boutique n\'est liée à ce compte.');

        return $shop;
    }
}
