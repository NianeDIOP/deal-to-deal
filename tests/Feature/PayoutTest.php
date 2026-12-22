<?php

namespace Tests\Feature;

use App\Enums\DisputeDecision;
use App\Enums\DisputeReason;
use App\Enums\DisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\Notice;
use App\Support\Payouts;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@dealtodeal.test")->firstOrFail();
    }

    private function shop(string $owner = 'fournisseur'): Shop
    {
        return $this->user($owner)->shop;
    }

    /** Vente de 100 000 FCFA + 2 000 de livraison, payée par Wave, reçue il y a 3 jours. */
    private function order(array $attributes = []): Order
    {
        return Order::create([
            'reference' => Order::newReference(),
            'checkout_reference' => 'PAN-TEST',
            'buyer_id' => $this->user('acheteur')->id,
            'shop_id' => $this->shop()->id,
            'status' => OrderStatus::Delivered,
            'payment_method' => PaymentMethod::Wave,
            'payment_status' => PaymentStatus::Paid,
            'subtotal' => 100000,
            'delivery_fee' => 2000,
            'total' => 102000,
            'commission_rate' => 0.05,
            'delivery_name' => 'Awa', 'delivery_phone' => '770000001', 'delivery_city' => 'Pikine', 'delivery_address' => 'Marché',
            'delivered_at' => now()->subDays(3),
            'received_at' => now()->subDay(),
            ...$attributes,
        ]);
    }

    private function dispute(Order $order, array $attributes = []): Dispute
    {
        return Dispute::create([
            'reference' => Dispute::newReference(),
            'order_id' => $order->id,
            'buyer_id' => $order->buyer_id,
            'shop_id' => $order->shop_id,
            'reason' => DisputeReason::Incomplete,
            'status' => DisputeStatus::AwaitingSupplier,
            'deadline_at' => now()->addDays(3),
            ...$attributes,
        ]);
    }

    private function giveAccount(Shop $shop): void
    {
        $shop->update(['payout_method' => 'wave', 'payout_number' => '771234567', 'payout_name' => 'Moussa Ndiaye', 'payout_updated_at' => now()->subMonth()]);
    }

    private function isReady(Order $order): bool
    {
        return Order::readyForPayout()->whereKey($order->id)->exists();
    }

    public function test_online_sale_pays_total_minus_commission_on_goods(): void
    {
        $order = $this->order();

        $this->assertTrue($this->isReady($order));
        $this->assertSame(['sales' => 102000, 'refund' => 0, 'commission' => 5000, 'collected' => 0, 'net' => 97000], Payouts::line($order));
    }

    public function test_money_stays_blocked_until_reception_window_and_disputes_are_over(): void
    {
        $inWindow = $this->order(['delivered_at' => now()->subHours(5), 'received_at' => now()->subHours(4)]);
        $notReceived = $this->order(['received_at' => null]);
        $shipped = $this->order(['status' => OrderStatus::Shipped, 'delivered_at' => null, 'received_at' => null]);
        $unpaid = $this->order(['payment_status' => PaymentStatus::Pending]);
        $disputed = $this->order();
        $this->dispute($disputed);

        foreach ([$inWindow, $notReceived, $shipped, $unpaid, $disputed] as $order) {
            $this->assertFalse($this->isReady($order), $order->reference);
        }

        $waiting = Order::awaitingPayout()->pluck('id');
        $this->assertTrue($waiting->contains($inWindow->id));
        $this->assertTrue($waiting->contains($disputed->id));
        $this->assertFalse($waiting->contains($unpaid->id), 'Une commande impayée ne rapporte rien au fournisseur.');
        $this->assertSame('Réclamation en cours', Payouts::waitingReason($disputed));
        $this->assertSame('En route', Payouts::waitingReason($shipped));
        $this->assertStringStartsWith('Délai de réclamation', Payouts::waitingReason($inWindow));
    }

    public function test_resolved_dispute_releases_the_money_minus_the_refund(): void
    {
        $partial = $this->order();
        $this->dispute($partial, ['status' => DisputeStatus::Resolved, 'decision' => DisputeDecision::PartialRefund, 'refund_amount' => 20000, 'resolved_at' => now()]);
        $full = $this->order(['payment_status' => PaymentStatus::Refunded]);
        $this->dispute($full, ['status' => DisputeStatus::Resolved, 'decision' => DisputeDecision::FullRefund, 'refund_amount' => 102000, 'resolved_at' => now()]);
        $rejected = $this->order();
        $this->dispute($rejected, ['status' => DisputeStatus::Resolved, 'decision' => DisputeDecision::Rejected, 'refund_amount' => 0, 'resolved_at' => now()]);

        $this->assertTrue($this->isReady($partial));
        // Commission sur 80 000 de marchandise restée vendue.
        $this->assertSame(['sales' => 102000, 'refund' => 20000, 'commission' => 4000, 'collected' => 0, 'net' => 78000], Payouts::line($partial));
        $this->assertSame(0, Payouts::line($full)['net']);
        $this->assertSame(0, Payouts::line($full)['commission']);
        $this->assertSame(97000, Payouts::line($rejected)['net']);
    }

    public function test_cash_on_delivery_waits_until_the_money_reaches_deal_to_deal(): void
    {
        $order = $this->order(['payment_method' => PaymentMethod::CashOnDelivery, 'payment_status' => PaymentStatus::Pending]);

        $this->assertFalse($this->isReady($order));
        $this->assertTrue(Order::awaitingPayout()->whereKey($order->id)->exists());
        $this->assertSame('Argent de la livraison à remettre à DEAL TO DEAL', Payouts::waitingReason($order));

        $order->update(['cash_collected_at' => now(), 'payment_status' => PaymentStatus::Paid]);

        $this->assertTrue($this->isReady($order));
        $this->assertSame(['sales' => 102000, 'refund' => 0, 'commission' => 5000, 'collected' => 0, 'net' => 97000], Payouts::line($order->fresh()));
    }

    public function test_commission_rate_is_frozen_when_the_order_is_placed(): void
    {
        Setting::put(['fees.commission_rate' => 0.08]);
        $order = $this->order(['commission_rate' => null]);
        $this->assertEqualsWithDelta(0.08, $order->fresh()->commission_rate, 0.0001);

        Setting::put(['fees.commission_rate' => 0.02]);
        $this->assertSame(8000, Payouts::line($order->fresh())['commission']);
    }

    public function test_admin_records_payout_and_supplier_is_told(): void
    {
        $shop = $this->shop();
        $this->giveAccount($shop);
        $a = $this->order();
        $b = $this->order(['payment_method' => PaymentMethod::CashOnDelivery, 'payment_status' => PaymentStatus::Paid, 'cash_collected_at' => now()]);
        $admin = $this->user('admin');

        $this->actingAs($admin)->get('/admin/reversements')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Payouts')->where('balances', fn ($balances) => collect($balances)
                ->contains(fn ($b) => $b['shop']['id'] === $shop->id && $b['account']['number'] === '771234567')));

        // Montant envoyé à l'écran différent du calcul : refusé.
        $this->actingAs($admin)->post('/admin/reversements', ['shop_id' => $shop->id, 'order_ids' => [$a->id, $b->id], 'amount' => 97000, 'transaction_reference' => 'WAVE-1'])
            ->assertSessionHasErrors('amount');
        $this->assertSame(0, Payout::count());

        $this->actingAs($admin)->post('/admin/reversements', ['shop_id' => $shop->id, 'order_ids' => [$a->id, $b->id], 'amount' => 194000, 'transaction_reference' => 'WAVE-1'])
            ->assertSessionHasNoErrors();

        $payout = Payout::sole();
        $this->assertSame(194000, $payout->amount);
        $this->assertSame(10000, $payout->commission_total);
        $this->assertSame('771234567', $payout->account_number);
        $this->assertSame($payout->id, $a->fresh()->payout_id);
        $this->assertSame(97000, $a->fresh()->payout_amount);
        $this->assertSame(97000, $b->fresh()->payout_amount);
        $this->assertFalse($this->isReady($a));
        Notification::assertSentTo($shop->owner, Notice::class, fn (Notice $n) => str_contains($n->subject, "194\u{00A0}000"));

        // Jamais deux fois.
        $this->actingAs($admin)->post('/admin/reversements', ['shop_id' => $shop->id, 'order_ids' => [$a->id], 'amount' => 97000, 'transaction_reference' => 'WAVE-2'])
            ->assertSessionHasErrors('amount');
        $this->assertSame(1, Payout::count());

        // Le fournisseur voit son reversement.
        $this->actingAs($shop->owner)->get('/fournisseur/reversements')->assertOk()
            ->assertInertia(fn ($page) => $page->component('Supplier/Payouts')->where('history.data.0.reference', $payout->reference));
    }

    public function test_payout_needs_an_account_and_a_transaction_reference(): void
    {
        $shop = $this->shop();
        $shop->update(['payout_method' => null, 'payout_number' => null]);
        $order = $this->order();
        $admin = $this->user('admin');
        $payload = ['shop_id' => $shop->id, 'order_ids' => [$order->id], 'amount' => 97000, 'transaction_reference' => 'WAVE-1'];

        $this->actingAs($admin)->post('/admin/reversements', $payload)->assertSessionHasErrors('amount');
        $this->giveAccount($shop);
        $this->actingAs($admin)->post('/admin/reversements', [...$payload, 'transaction_reference' => ''])->assertSessionHasErrors('transaction_reference');
        $this->assertSame(0, Payout::count());
    }

    public function test_orders_of_another_shop_cannot_be_slipped_into_a_payout(): void
    {
        $shop = $this->shop();
        $this->giveAccount($shop);
        $mine = $this->order();
        $other = $this->order(['shop_id' => $this->shop('chaussures')->id]);

        $this->actingAs($this->user('admin'))->post('/admin/reversements', ['shop_id' => $shop->id, 'order_ids' => [$mine->id, $other->id], 'amount' => 194000, 'transaction_reference' => 'WAVE-1'])
            ->assertSessionHasErrors('amount');
        $this->assertNull($other->fresh()->payout_id);
    }

    public function test_only_admins_record_payouts(): void
    {
        $order = $this->order();
        $this->actingAs($this->user('fournisseur'))->post('/admin/reversements', ['shop_id' => $order->shop_id, 'order_ids' => [$order->id], 'amount' => 97000, 'transaction_reference' => 'X'])
            ->assertForbidden();
        $this->actingAs($this->user('acheteur'))->get('/fournisseur/reversements')->assertForbidden();
    }

    public function test_supplier_sets_payout_account_with_password_and_gets_an_email(): void
    {
        $supplier = $this->user('fournisseur');
        $data = ['payout_method' => 'orange_money', 'payout_number' => '+221 78 123 45 67', 'payout_name' => 'Moussa Ndiaye'];

        $this->actingAs($supplier)->put('/fournisseur/reversements/compte', [...$data, 'current_password' => 'mauvais'])->assertSessionHasErrors('current_password');
        $this->actingAs($supplier)->put('/fournisseur/reversements/compte', [...$data, 'payout_number' => '12345', 'current_password' => 'password'])->assertSessionHasErrors('payout_number');
        $this->assertNull($supplier->shop->fresh()->payout_number);

        $this->actingAs($supplier)->put('/fournisseur/reversements/compte', [...$data, 'current_password' => 'password'])->assertSessionHasNoErrors();
        $shop = $supplier->shop->fresh();
        $this->assertSame('781234567', $shop->payout_number);
        $this->assertTrue(Payouts::accountRecentlyChanged($shop));
        Notification::assertSentTo($supplier, Notice::class, fn (Notice $n) => $n->subject === 'Compte de reversement enregistré');

        // Le numéro ne sort jamais dans une page publique.
        $this->assertArrayNotHasKey('payout_number', $shop->toArray());
    }
}
