<?php

namespace App\Http\Controllers\Buyer;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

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
            'paymentMethods' => collect(PaymentMethod::cases())->map(fn (PaymentMethod $m) => [
                'value' => $m->value,
                'label' => $m->label(),
                'available' => in_array($m, PaymentMethod::available(), true),
            ]),
            'defaults' => [
                'delivery_name' => $user->company_name ?: $user->name,
                'delivery_phone' => $user->phone,
                'delivery_city' => $user->city,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'delivery_name' => ['required', 'string', 'max:255'],
            'delivery_phone' => ['required', 'string', 'max:30'],
            'delivery_city' => ['required', 'string', 'max:100'],
            'delivery_address' => ['required', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in(array_map(fn ($m) => $m->value, PaymentMethod::available()))],
        ], [], [
            'delivery_name' => 'nom du destinataire',
            'delivery_phone' => 'téléphone',
            'delivery_city' => 'ville',
            'delivery_address' => 'adresse',
            'payment_method' => 'moyen de paiement',
        ]);

        $checkoutReference = 'PAN-'.now()->format('ymd').'-'.Str::upper(Str::random(6));

        DB::transaction(function () use ($user, $data, $checkoutReference) {
            $items = $user->cartItems()->with('product.priceTiers', 'product.shop')->lockForUpdate()->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Votre panier est vide.']);
            }

            // Verrouille les produits pour éviter de vendre deux fois le même stock.
            $products = Product::whereIn('id', $items->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');

            foreach ($items->groupBy(fn ($item) => $item->product->shop_id) as $shopId => $shopItems) {
                $lines = [];
                foreach ($shopItems as $item) {
                    $product = $products[$item->product_id];
                    $product->setRelation('priceTiers', $item->product->priceTiers);
                    $product->setRelation('shop', $item->product->shop);

                    if (! $product->isVisible()) {
                        throw ValidationException::withMessages(['cart' => "« {$product->name} » n'est plus disponible."]);
                    }
                    if ($item->quantity < $product->min_quantity || $item->quantity > $product->stock) {
                        throw ValidationException::withMessages(['cart' => "Quantité invalide pour « {$product->name} »."]);
                    }

                    $unitPrice = $product->unitPriceFor($item->quantity);
                    $lines[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'unit' => $product->unit,
                        'unit_price' => $unitPrice,
                        'quantity' => $item->quantity,
                        'line_total' => $unitPrice * $item->quantity,
                    ];

                    $product->decrement('stock', $item->quantity);
                    $product->increment('sold_count', $item->quantity);
                }

                $subtotal = array_sum(array_column($lines, 'line_total'));
                $deliveryFee = Cart::deliveryFeeFor($subtotal);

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
            }

            $user->cartItems()->delete();
        });

        return redirect()->route('orders.index')
            ->with('success', 'Commande enregistrée. Le paiement en ligne sera branché à l\'étape suivante du projet.');
    }
}
