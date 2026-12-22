<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PaymentController;
use App\Payments\Payments;
use App\Models\Order;
use App\Models\Offer;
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
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CheckoutController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $summary = (new Cart($user))->summary();

        if ($summary['count'] === 0) {
            return redirect()->route('cart.index');
        }
        if ($summary['has_errors']) {
            return redirect()->route('cart.index')->with('error', 'Corrigez les quantités signalées avant de valider.');
        }

        return Inertia::render('Checkout/Create', [
            'cart' => $summary,
            'paymentMethods' => collect(PaymentMethod::available())->map(fn (PaymentMethod $m) => [
                'value' => $m->value,
                'label' => $m->label(),
                'available' => $m !== PaymentMethod::CashOnDelivery || PaymentSettings::allowsCashOnDelivery((int) collect($summary['groups'])->max('total')),
                'note' => $m === PaymentMethod::CashOnDelivery && PaymentSettings::cashOnDeliveryMax()
                    ? 'Jusqu\'à '.number_format(PaymentSettings::cashOnDeliveryMax(), 0, ',', ' ').' FCFA par fournisseur' : null,
            ])->values(),
            'testMode' => PaymentSettings::mode() === 'test',
            'onlinePayment' => Payments::enabled(),
            'defaults' => [
                'delivery_name' => $user->company_name ?: $user->name,
                'delivery_phone' => $user->phone,
                'delivery_city' => $user->city,
            ],
        ]);
    }

    public function store(Request $request): HttpResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'delivery_name' => ['required', 'string', 'max:255'],
            'delivery_phone' => ['required', 'string', 'max:30'],
            'delivery_city' => ['required', 'string', 'max:100'],
            'delivery_address' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in(array_map(fn ($m) => $m->value, PaymentMethod::available()))],
        ], ['payment_method.in' => 'Ce moyen de paiement n\'est pas proposé pour le moment.'], [
            'delivery_name' => 'nom du destinataire',
            'delivery_phone' => 'téléphone',
            'delivery_city' => 'ville',
            'delivery_address' => 'adresse',
            'payment_method' => 'moyen de paiement',
        ]);

        $data['note'] = ContactFilter::clean($data['note'] ?? null); // la note est lue par le fournisseur

        $checkoutReference = 'PAN-'.now()->format('ymd').'-'.Str::upper(Str::random(6));

        $orders = DB::transaction(function () use ($user, $data, $checkoutReference) {
            $orders = collect();
            $commissionRates = Commissions::rates();
            $items = $user->cartItems()->with('offer.priceTiers', 'offer.shop', 'offer.product')->lockForUpdate()->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Votre panier est vide.']);
            }

            // Verrouille les offres pour éviter de vendre deux fois le même stock.
            $offers = Offer::whereIn('id', $items->pluck('offer_id'))->lockForUpdate()->get()->keyBy('id');

            foreach ($items->groupBy(fn ($item) => $item->offer->shop_id) as $shopId => $shopItems) {
                $lines = [];
                foreach ($shopItems as $item) {
                    $offer = $offers[$item->offer_id];
                    $offer->setRelation('priceTiers', $item->offer->priceTiers);
                    $offer->setRelation('shop', $item->offer->shop);
                    $offer->setRelation('product', $item->offer->product);
                    $product = $offer->product;

                    if (! $offer->isVisible()) {
                        throw ValidationException::withMessages(['cart' => "« {$product->name} » n'est plus disponible chez ce fournisseur."]);
                    }
                    if ($item->quantity < $offer->min_quantity || $item->quantity > $offer->stock) {
                        throw ValidationException::withMessages(['cart' => "Quantité invalide pour « {$product->name} »."]);
                    }

                    $unitPrice = $offer->unitPriceFor($item->quantity);
                    $lines[] = [
                        'product_id' => $product->id,
                        'offer_id' => $offer->id,
                        'product_name' => $product->name,
                        'unit' => $product->unit,
                        'unit_price' => $unitPrice,
                        'quantity' => $item->quantity,
                        'line_total' => $unitPrice * $item->quantity,
                        'commission_rate' => Commissions::rateForCategory($product->category_id, $commissionRates),
                    ];

                    $offer->decrement('stock', $item->quantity);
                    $offer->increment('sold_count', $item->quantity);
                }

                $subtotal = array_sum(array_column($lines, 'line_total'));
                $deliveryFee = Cart::deliveryFeeFor($subtotal);
                if ($data['payment_method'] === PaymentMethod::CashOnDelivery->value && ! PaymentSettings::allowsCashOnDelivery($subtotal + $deliveryFee)) {
                    throw ValidationException::withMessages(['payment_method' => 'Le paiement à la livraison est limité à '.number_format(PaymentSettings::cashOnDeliveryMax(), 0, ',', ' ').' FCFA par fournisseur. Choisissez un autre moyen.']);
                }

                $order = Order::create([
                    ...$data,
                    'reference' => Order::newReference(),
                    'checkout_reference' => $checkoutReference,
                    'buyer_id' => $user->id,
                    'shop_id' => $shopId,
                    'status' => OrderStatus::Pending,
                    'payment_status' => PaymentStatus::Pending,
                    'subtotal' => $subtotal,
                    'delivery_fee' => $deliveryFee,
                    'total' => $subtotal + $deliveryFee,
                ]);
                $order->items()->createMany($lines);
                Commissions::freeze($order);
                $orders->push($order);
            }

            $user->cartItems()->delete();

            return $orders;
        });
        // Paiement en ligne : le fournisseur n'est prévenu qu'une fois l'argent reçu.
        if (Payments::isOnline(PaymentMethod::from($data['payment_method'])) && Payments::enabled()) {
            return PaymentController::redirectToGateway($orders);
        }
        Notify::ordersPlaced($orders);

        return redirect()->route('orders.index')->with('success', Payments::isOnline(PaymentMethod::from($data['payment_method']))
            ? 'Commande enregistrée. Le paiement en ligne n\'est pas encore ouvert : nous vous recontacterons pour le règlement.'
            : 'Commande enregistrée. Vous paierez à la livraison.');
    }
}
