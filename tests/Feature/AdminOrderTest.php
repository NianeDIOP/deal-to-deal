<?php

namespace Tests\Feature;

use App\Enums\DisputeReason;
use App\Enums\DisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Dispute;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\User;
use App\Notifications\Notice;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** L'administration supervise les commandes et reçoit l'argent payé à la livraison. */
class AdminOrderTest extends TestCase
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

    private function order(array $attributes = []): Order
    {
        return Order::create([
            'reference' => Order::newReference(),
            'checkout_reference' => 'PAN-TEST',
            'buyer_id' => $this->user('acheteur')->id,
            'shop_id' => $this->user('fournisseur')->shop->id,
            'status' => OrderStatus::Confirmed,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_status' => PaymentStatus::Pending,
            'subtotal' => 100000,
            'delivery_fee' => 2000,
            'total' => 102000,
            'commission_rate' => 0.05,
            'delivery_name' => 'Awa', 'delivery_phone' => '770000001', 'delivery_city' => 'Pikine', 'delivery_address' => 'Marché',
            ...$attributes,
        ]);
    }

    public function test_admin_opens_an_order_with_both_parties(): void
    {
        $order = $this->order();

        $this->actingAs($this->user('admin'))->get("/admin/commandes/{$order->id}")->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admin/Orders/Show')
                ->where('order.buyer.phone', $this->user('acheteur')->phone)
                ->where('order.supplier.id', $order->shop_id)
                ->where('money.cash.awaiting', true)
                ->where('money.cash.can_record', false));
    }

    public function test_admin_changes_status_with_a_reason_and_both_parties_are_told(): void
    {
        $order = $this->order();
        $admin = $this->user('admin');

        $this->actingAs($admin)->patch("/admin/commandes/{$order->id}", ['status' => 'expediee'])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->patch("/admin/commandes/{$order->id}", ['status' => 'livree', 'reason' => 'Saut d\'étape'])->assertSessionHasErrors('status');

        $this->actingAs($admin)->patch("/admin/commandes/{$order->id}", ['status' => 'expediee', 'reason' => 'Le fournisseur a confirmé l\'envoi par téléphone.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->shipped_at);
        $this->assertStringContainsString('par téléphone', OrderNote::where('order_id', $order->id)->sole()->body);
        Notification::assertSentTo($this->user('acheteur'), Notice::class);
        Notification::assertSentTo($this->user('fournisseur'), Notice::class, fn (Notice $n) => str_contains($n->subject, 'équipe DEAL TO DEAL'));
    }

    public function test_admin_cancels_a_paid_order_and_is_reminded_to_refund(): void
    {
        $order = $this->order(['status' => OrderStatus::Shipped, 'payment_method' => PaymentMethod::Wave, 'payment_status' => PaymentStatus::Paid]);

        $this->actingAs($this->user('admin'))->patch("/admin/commandes/{$order->id}", ['status' => 'annulee', 'reason' => 'Colis perdu par le transporteur.'])
            ->assertSessionHas('error');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertStringContainsString('à rembourser', OrderNote::where('order_id', $order->id)->sole()->body);
        Notification::assertSentTo($this->user('acheteur'), Notice::class, fn (Notice $n) => str_contains(implode(' ', $n->lines), 'Colis perdu'));
    }

    public function test_open_dispute_blocks_admin_status_changes(): void
    {
        $order = $this->order(['status' => OrderStatus::Shipped]);
        Dispute::create([
            'reference' => Dispute::newReference(), 'order_id' => $order->id, 'buyer_id' => $order->buyer_id, 'shop_id' => $order->shop_id,
            'reason' => DisputeReason::Incomplete, 'status' => DisputeStatus::AwaitingSupplier, 'deadline_at' => now()->addDays(3),
        ]);

        $this->actingAs($this->user('admin'))->patch("/admin/commandes/{$order->id}", ['status' => 'annulee', 'reason' => 'Essai pendant le litige'])
            ->assertSessionHasErrors('status');
        $this->assertSame(OrderStatus::Shipped, $order->fresh()->status);
    }

    public function test_cash_on_delivery_is_collected_by_deal_to_deal_then_paid_out(): void
    {
        $order = $this->order(['status' => OrderStatus::Delivered, 'delivered_at' => now()->subDays(3), 'received_at' => now()->subDays(2)]);
        $admin = $this->user('admin');

        $this->assertFalse(Order::readyForPayout()->whereKey($order->id)->exists());

        // Montant différent du total : refusé.
        $this->actingAs($admin)->post("/admin/commandes/{$order->id}/encaissement", ['amount' => 100000])->assertSessionHasErrors('amount');

        $this->actingAs($admin)->post("/admin/commandes/{$order->id}/encaissement", ['amount' => 102000, 'reference' => 'RECU-12'])
            ->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('RECU-12', $order->cash_reference);
        $this->assertSame($admin->id, $order->cash_collected_by);
        $this->assertTrue(Order::readyForPayout()->whereKey($order->id)->exists());
        Notification::assertSentTo($this->user('fournisseur'), Notice::class, fn (Notice $n) => str_contains($n->subject, 'paiement à la livraison reçu'));

        // Jamais deux fois.
        $this->actingAs($admin)->post("/admin/commandes/{$order->id}/encaissement", ['amount' => 102000])->assertSessionHasErrors('amount');
    }

    public function test_cash_cannot_be_recorded_before_shipping(): void
    {
        $order = $this->order();

        $this->actingAs($this->user('admin'))->post("/admin/commandes/{$order->id}/encaissement", ['amount' => 102000])->assertSessionHasErrors('amount');
        $this->assertNull($order->fresh()->cash_collected_at);
    }

    public function test_internal_notes_stay_with_the_team(): void
    {
        $order = $this->order();

        $this->actingAs($this->user('admin'))->post("/admin/commandes/{$order->id}/notes", ['body' => 'Fournisseur appelé, livraison demain.'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, $order->notes()->count());

        // Ni le client ni le fournisseur n'ont accès à la supervision.
        $this->actingAs($this->user('fournisseur'))->get("/admin/commandes/{$order->id}")->assertForbidden();
        $this->actingAs($this->user('acheteur'))->post("/admin/commandes/{$order->id}/notes", ['body' => 'x'])->assertForbidden();
        $this->actingAs($this->user('fournisseur'))->get("/fournisseur/commandes/{$order->id}")->assertOk()
            ->assertInertia(fn ($page) => $page->missing('notes')->where('order.cash_to_remit', true));
    }
}
