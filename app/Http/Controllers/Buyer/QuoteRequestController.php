<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\QuoteRequestStatus;
use App\Enums\QuoteStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PaymentController;
use App\Payments\Payments;
use App\Http\Controllers\QuotePresenter;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteRequest;
use App\Support\Cart;
use App\Support\ContactFilter;
use App\Support\Commissions;
use App\Support\PaymentSettings;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Demandes de devis côté commerçant : publier un besoin, comparer les devis
 * reçus, accepter le meilleur (ce qui crée la commande chez ce fournisseur).
 */
class QuoteRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $requests = $request->user()->quoteRequests()
            ->with(['category:id,name,icon', 'product:id,name,slug,image_path'])
            ->withCount('quotes')
            ->withMin('quotes as best_price', 'unit_price')
            ->latest()
            ->paginate(15)
            ->through(fn (QuoteRequest $r) => [...QuotePresenter::request($r), 'best_price' => $r->best_price]);

        return Inertia::render('Quotes/Index', ['requests' => $requests]);
    }

    public function create(Request $request): Response
    {
        $product = $request->filled('produit')
            ? Product::where('status', ProductStatus::Published)->where('slug', $request->input('produit'))->first()
            : null;
        $user = $request->user();

        return Inertia::render('Quotes/Create', [
            'product' => $product ? [
                ...$product->only(['id', 'name', 'slug', 'unit', 'category_id', 'image_url']),
                'icon' => $product->category?->icon,
            ] : null,
            'defaults' => [
                'title' => $product?->name ?? (string) $request->input('besoin', ''),
                'quantity' => $request->integer('quantite') ?: null,
                'unit' => $product?->unit ?? $request->input('unite', 'pièce'),
                'delivery_city' => $user->city,
            ],
            'categories' => Category::roots()->active()->with(['children' => fn ($q) => $q->active()])->get(['id', 'name']),
            'units' => ['pièce', 'paire', 'lot', 'carton', 'rouleau', 'ensemble', 'douzaine', 'kg', 'sac'],
            'fee' => (int) config('marketplace.quote_request_fee'),
            'openDays' => QuoteRequest::OPEN_DAYS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('status', ProductStatus::Published->value)],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'unit' => ['required', 'string', 'max:30'],
            'target_price' => ['nullable', 'integer', 'min:1'],
            'delivery_city' => ['required', 'string', 'max:100'],
            'needed_by' => ['nullable', 'date', 'after_or_equal:today'],
        ], [], [
            'title' => 'besoin',
            'quantity' => 'quantité',
            'unit' => 'unité',
            'target_price' => 'budget par unité',
            'delivery_city' => 'ville de livraison',
            'needed_by' => 'date souhaitée',
        ]);

        $data['title'] = ContactFilter::clean($data['title']);
        $data['details'] = ContactFilter::clean($data['details'] ?? null);

        if (! empty($data['product_id']) && empty($data['category_id'])) {
            $data['category_id'] = Product::find($data['product_id'])->category_id;
        }

        $quoteRequest = $request->user()->quoteRequests()->create([
            ...$data,
            'reference' => QuoteRequest::newReference(),
            'status' => QuoteRequestStatus::Open,
            'fee_amount' => (int) config('marketplace.quote_request_fee'),
            'expires_at' => now()->addDays(QuoteRequest::OPEN_DAYS),
        ]);

        Notify::quoteRequested($quoteRequest);

        return redirect()->route('quotes.show', $quoteRequest)
            ->with('success', 'Demande publiée. Les fournisseurs vérifiés vont vous envoyer leurs devis.');
    }

    public function show(Request $request, QuoteRequest $quoteRequest): Response
    {
        $this->authorizeRequest($request, $quoteRequest);
        $quoteRequest->load(['category:id,name,icon', 'product:id,name,slug,image_path', 'quotes.shop']);
        $user = $request->user();

        // Le moins cher d'abord, puis le plus rapide.
        $quotes = $quoteRequest->quotes
            ->sortBy([['unit_price', 'asc'], ['delivery_days', 'asc']])
            ->map(fn (Quote $q) => QuotePresenter::quote($q))
            ->values();

        return Inertia::render('Quotes/Show', [
            'request' => QuotePresenter::request($quoteRequest),
            'quotes' => $quotes,
            'paymentMethods' => collect(PaymentSettings::methodsFor((int) $quoteRequest->quotes->max(fn (Quote $q) => $q->total())))->map(fn (PaymentMethod $m) => ['value' => $m->value, 'label' => $m->label()]),
            'defaults' => [
                'delivery_name' => $user->company_name ?: $user->name,
                'delivery_phone' => $user->phone,
                'delivery_city' => $quoteRequest->delivery_city,
            ],
        ]);
    }

    /** Accepter un devis : crée la commande chez ce fournisseur et clôt la demande. */
    public function accept(Request $request, QuoteRequest $quoteRequest, Quote $quote): \Symfony\Component\HttpFoundation\Response
    {
        $this->authorizeRequest($request, $quoteRequest);
        abort_unless($quote->quote_request_id === $quoteRequest->id, 404);

        $data = $request->validate([
            'delivery_name' => ['required', 'string', 'max:255'],
            'delivery_phone' => ['required', 'string', 'max:30'],
            'delivery_city' => ['required', 'string', 'max:100'],
            'delivery_address' => ['required', 'string', 'max:255'],
            'payment_method' => ['required', Rule::in(array_map(fn ($m) => $m->value, PaymentMethod::available()))],
        ], [], [
            'delivery_name' => 'nom du destinataire',
            'delivery_phone' => 'téléphone',
            'delivery_city' => 'ville',
            'delivery_address' => 'adresse',
            'payment_method' => 'moyen de paiement',
        ]);

        $order = DB::transaction(function () use ($quoteRequest, $quote, $data, $request) {
            $quoteRequest = QuoteRequest::lockForUpdate()->findOrFail($quoteRequest->id);
            $quote = Quote::with('shop')->lockForUpdate()->findOrFail($quote->id);

            if ($quoteRequest->status !== QuoteRequestStatus::Open) {
                throw ValidationException::withMessages(['quote' => 'Cette demande a déjà été attribuée ou fermée.']);
            }
            if ($quote->status !== QuoteStatus::Sent || ! $quote->isValid()) {
                throw ValidationException::withMessages(['quote' => 'Ce devis n\'est plus valable.']);
            }
            if (! $quote->shop->isApproved()) {
                throw ValidationException::withMessages(['quote' => 'Ce fournisseur n\'est plus actif sur DEAL TO DEAL.']);
            }

            $subtotal = $quote->total();
            $deliveryFee = Cart::deliveryFeeFor($subtotal);
            if ($data['payment_method'] === PaymentMethod::CashOnDelivery->value && ! PaymentSettings::allowsCashOnDelivery($subtotal + $deliveryFee)) {
                throw ValidationException::withMessages(['payment_method' => 'Le paiement à la livraison n\'est pas possible pour ce montant. Choisissez un autre moyen.']);
            }

            $order = Order::create([
                ...$data,
                'reference' => Order::newReference(),
                'checkout_reference' => 'DEV-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'buyer_id' => $request->user()->id,
                'shop_id' => $quote->shop_id,
                'status' => OrderStatus::Pending,
                'payment_status' => PaymentStatus::Pending,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $subtotal + $deliveryFee,
                'note' => "Commande issue du devis {$quote->reference} (demande {$quoteRequest->reference}).",
            ]);
            $order->items()->create([
                'product_id' => $quoteRequest->product_id,
                'offer_id' => null,
                'product_name' => $quoteRequest->title,
                'unit' => $quoteRequest->unit,
                'unit_price' => $quote->unit_price,
                'quantity' => $quote->quantity,
                'line_total' => $subtotal,
                // Commission de la catégorie du produit demandé, sinon de la catégorie de la demande.
                'commission_rate' => Commissions::rateForProduct($quoteRequest->product_id) ?? Commissions::rateForCategory($quoteRequest->category_id),
            ]);
            Commissions::freeze($order);

            $quote->update(['status' => QuoteStatus::Accepted, 'order_id' => $order->id]);
            $quoteRequest->quotes()->whereKeyNot($quote->id)->update(['status' => QuoteStatus::Declined]);
            $quoteRequest->update(['status' => QuoteRequestStatus::Awarded]);

            return $order;
        });

        if (Payments::isOnline($order->payment_method) && Payments::enabled()) {
            return PaymentController::redirectToGateway(collect([$order]), $order);
        }
        Notify::ordersPlaced(collect([$order]));

        return redirect()->route('orders.show', $order)
            ->with('success', "Devis accepté : commande {$order->reference} envoyée au fournisseur.");
    }

    /** Fermer une demande sans accepter de devis. */
    public function close(Request $request, QuoteRequest $quoteRequest): RedirectResponse
    {
        $this->authorizeRequest($request, $quoteRequest);
        abort_unless($quoteRequest->status === QuoteRequestStatus::Open, 422, 'Cette demande est déjà close.');

        DB::transaction(function () use ($quoteRequest) {
            $quoteRequest->update(['status' => QuoteRequestStatus::Closed]);
            $quoteRequest->quotes()->where('status', QuoteStatus::Sent)->update(['status' => QuoteStatus::Declined]);
        });

        return back()->with('success', 'Demande fermée.');
    }

    private function authorizeRequest(Request $request, QuoteRequest $quoteRequest): void
    {
        abort_unless($quoteRequest->buyer_id === $request->user()->id, 404);
    }
}
