<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Notice;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OnlinePaymentTest extends TestCase
{
    use RefreshDatabase;

    private const MASTER = 'master_test_ABCD';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        Http::preventStrayRequests();
        config(['marketplace.payment_simulator' => true]);
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@dealtodeal.test")->firstOrFail();
    }

    /** Passe une commande Wave et renvoie la réponse (la redirection vers le paiement). */
    private function placeOrder(?Offer &$offer = null)
    {
        $offer = Offer::visible()->whereHas('shop.owner', fn ($q) => $q->where('email', 'fournisseur@dealtodeal.test'))->firstOrFail();
        $buyer = $this->user('acheteur');
        $this->actingAs($buyer)->post('/panier', ['offer_id' => $offer->id, 'quantity' => $offer->min_quantity])->assertSessionHasNoErrors();

        return $this->actingAs($buyer)->post('/commande', [
            'delivery_name' => 'Awa', 'delivery_phone' => '770000001', 'delivery_city' => 'Pikine', 'delivery_address' => 'Marché', 'payment_method' => 'wave',
        ]);
    }

    private function useProvider(string $provider, array $keys): void
    {
        Setting::put([
            'payment.provider' => $provider,
            ...collect($keys)->mapWithKeys(fn ($v, $k) => ["payment.{$provider}.{$k}" => Crypt::encryptString($v)])->all(),
        ]);
    }

    private function supplierWasToldAbout(Order $order): bool
    {
        return Notification::sent($this->user('fournisseur'), Notice::class)
            ->contains(fn (Notice $n) => $n->subject === "Nouvelle commande {$order->reference}");
    }

    public function test_simulator_payment_unlocks_the_order_for_the_supplier(): void
    {
        $response = $this->placeOrder();
        $payment = Payment::latest('id')->firstOrFail();
        $order = Order::latest('id')->firstOrFail();
        $response->assertRedirect(config('app.url')."/paiement/{$payment->reference}/simulateur");
        $this->assertSame($order->total, $payment->amount);
        $this->assertSame($payment->id, $order->payment_id);

        // Pas encore payé : le fournisseur n'est pas prévenu et ne peut pas la préparer.
        $this->assertFalse($this->supplierWasToldAbout($order));
        $supplier = $this->user('fournisseur');
        $this->actingAs($supplier)->patch("/fournisseur/commandes/{$order->id}", ['status' => 'confirmee'])->assertSessionHas('error');
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        // Un autre acheteur ne peut pas ouvrir ce paiement.
        $other = User::where('role', 'acheteur')->whereKeyNot($order->buyer_id)->firstOrFail();
        $this->actingAs($other)->get("/paiement/{$payment->reference}/simulateur")->assertNotFound();

        $buyer = $this->user('acheteur');
        $this->actingAs($buyer)->post("/paiement/{$payment->reference}/simulateur", ['result' => 'paye'])
            ->assertRedirect("/paiement/{$payment->reference}/retour");
        $this->actingAs($buyer)->get("/paiement/{$payment->reference}/retour")
            ->assertRedirect("/mes-commandes/{$order->id}")->assertSessionHas('success');

        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertTrue($this->supplierWasToldAbout($order));
        Notification::assertSentTo($buyer, Notice::class, fn (Notice $n) => str_starts_with($n->subject, 'Paiement reçu'));

        // Un second retour ou une seconde notification ne refait rien.
        $this->actingAs($buyer)->post("/paiement/{$payment->reference}/simulateur", ['result' => 'paye']);
        $this->assertSame(1, Notification::sent($supplier, Notice::class)->filter(fn (Notice $n) => $n->subject === "Nouvelle commande {$order->reference}")->count());

        $this->actingAs($supplier)->patch("/fournisseur/commandes/{$order->id}", ['status' => 'confirmee'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Confirmed, $order->fresh()->status);
    }

    public function test_abandoned_payment_can_be_retried_then_unpaid_orders_are_cancelled(): void
    {
        $this->placeOrder($offer);
        $stockAfterOrder = $offer->fresh()->stock;
        $first = Payment::latest('id')->firstOrFail();
        $order = Order::latest('id')->firstOrFail();
        $buyer = $this->user('acheteur');

        $this->actingAs($buyer)->post("/paiement/{$first->reference}/simulateur", ['result' => 'annule']);
        $this->actingAs($buyer)->get("/paiement/{$first->reference}/retour")->assertSessionHas('error');
        $this->assertSame(Payment::CANCELLED, $first->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/payer")->assertRedirect();
        $second = Payment::latest('id')->firstOrFail();
        $this->assertNotSame($first->id, $second->id);
        $this->assertSame($second->id, $order->fresh()->payment_id);

        // Paiement d'une ancienne page restée ouverte : l'argent est signalé, pas perdu.
        $this->actingAs($buyer)->post("/paiement/{$first->reference}/simulateur", ['result' => 'paye']);
        $this->assertSame(Payment::PROBLEM, $first->fresh()->status);
        Notification::assertSentTo($this->user('admin'), Notice::class, fn (Notice $n) => str_contains($n->subject, $first->reference));

        $this->travel(25)->hours();
        $this->artisan('commandes:annuler-impayees')->assertSuccessful();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame($stockAfterOrder + $order->items->sum('quantity'), $offer->fresh()->stock);
        Notification::assertSentTo($buyer, Notice::class, fn (Notice $n) => $n->subject === "Commande {$order->reference} annulée");
    }

    public function test_paydunya_invoice_and_signed_notification(): void
    {
        $this->useProvider('paydunya', ['master_key' => self::MASTER, 'private_key' => 'test_private_x', 'public_key' => 'test_public_x', 'token' => 'tok_x']);
        $paid = 0;
        Http::fake([
            'app.paydunya.com/sandbox-api/v1/checkout-invoice/create' => Http::response(['response_code' => '00', 'response_text' => 'https://paydunya.com/sandbox-checkout/invoice/inv123', 'token' => 'inv123']),
            'app.paydunya.com/sandbox-api/v1/checkout-invoice/confirm/inv123' => function () use (&$paid) {
                return Http::response(['response_code' => '00', 'status' => 'completed', 'invoice' => ['total_amount' => $paid]]);
            },
        ]);

        $this->placeOrder()->assertRedirect('https://paydunya.com/sandbox-checkout/invoice/inv123');
        $order = Order::latest('id')->firstOrFail();
        $payment = $order->payment;
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/checkout-invoice/create')
            && $r->header('PAYDUNYA-MASTER-KEY')[0] === self::MASTER
            && $r['invoice']['total_amount'] === $order->total
            && str_ends_with($r['actions']['callback_url'], '/paiement/notification/paydunya'));

        // Fausse notification : refusée.
        $this->post('/paiement/notification/paydunya', ['data' => ['hash' => hash('sha512', 'pas-la-cle'), 'invoice' => ['token' => 'inv123']]])->assertStatus(400);
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        // Montant différent de la commande : rien n'est validé, l'équipe est prévenue.
        $paid = $order->total - 1000;
        $signed = ['data' => ['hash' => hash('sha512', self::MASTER), 'invoice' => ['token' => 'inv123'], 'status' => 'completed']];
        $this->post('/paiement/notification/paydunya', $signed)->assertOk();
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);
        $this->assertSame(Payment::PROBLEM, $payment->fresh()->status);

        // Bon montant (nouveau paiement) : la commande est payée.
        $payment->refresh()->update(['status' => Payment::PENDING, 'problem' => null]);
        $paid = $order->total;
        $this->post('/paiement/notification/paydunya', $signed)->assertOk();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
        $this->assertTrue($this->supplierWasToldAbout($order));
    }

    public function test_paytech_request_and_signed_notification(): void
    {
        $this->useProvider('paytech', ['api_key' => 'pt_key_test', 'api_secret' => 'pt_secret_test']);
        Http::fake(['paytech.sn/api/payment/request-payment' => Http::response(['success' => 1, 'token' => 'ptk1', 'redirect_url' => 'https://paytech.sn/payment/checkout/ptk1'])]);

        $this->placeOrder()->assertRedirect('https://paytech.sn/payment/checkout/ptk1');
        $order = Order::latest('id')->firstOrFail();
        $payment = $order->payment;
        Http::assertSent(fn (HttpRequest $r) => $r->header('API_KEY')[0] === 'pt_key_test' && $r['env'] === 'test'
            && $r['ref_command'] === $payment->reference && $r['item_price'] === $order->total);

        $ipn = ['type_event' => 'sale_complete', 'ref_command' => $payment->reference, 'item_price' => $order->total,
            'api_key_sha256' => hash('sha256', 'pt_key_test'), 'api_secret_sha256' => hash('sha256', 'autre')];
        $this->post('/paiement/notification/paytech', $ipn)->assertStatus(400);
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        // Le retour de l'acheteur seul ne suffit pas : PayTech confirme par notification.
        $this->actingAs($this->user('acheteur'))->get("/paiement/{$payment->reference}/retour")->assertSessionHas('success');
        $this->assertSame(PaymentStatus::Pending, $order->fresh()->payment_status);

        $this->post('/paiement/notification/paytech', [...$ipn, 'api_secret_sha256' => hash('sha256', 'pt_secret_test')])->assertOk();
        $this->assertSame(PaymentStatus::Paid, $order->fresh()->payment_status);
    }

    public function test_gateway_down_keeps_the_order_and_simulator_never_runs_in_production(): void
    {
        $this->useProvider('paydunya', ['master_key' => self::MASTER, 'private_key' => 'p', 'public_key' => 'q', 'token' => 't']);
        Http::fake(['app.paydunya.com/*' => Http::response('Erreur', 500)]);

        $this->placeOrder();
        $order = Order::latest('id')->firstOrFail();
        $this->assertSame(Payment::CANCELLED, $order->payment->status);
        $this->actingAs($this->user('acheteur'))->get("/mes-commandes/{$order->id}")
            ->assertInertia(fn ($p) => $p->where('order.awaiting_payment', true));

        Setting::put(['payment.provider' => 'manuel']);
        $this->app['env'] = 'production';
        $this->assertFalse(\App\Payments\Payments::enabled());
    }
}
