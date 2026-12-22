<?php

namespace Tests\Feature;

use App\Enums\DisputeDecision;
use App\Enums\DisputeReason;
use App\Enums\DisputeStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Dispute;
use App\Models\Offer;
use App\Models\Order;
use App\Models\QuoteRequest;
use App\Models\SettingChange;
use App\Models\User;
use App\Notifications\Notice;
use App\Support\Commissions;
use App\Support\Payouts;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CategoryCommissionTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/admin/parametres/paiement';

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

    private function category(string $slug): Category
    {
        return Category::where('slug', $slug)->firstOrFail();
    }

    private function settings(array $changes = []): array
    {
        return [...[
            'current_password' => 'password', 'provider' => 'manuel', 'mode' => 'test',
            'methods' => ['wave', 'orange_money', 'free_money', 'carte', 'livraison'], 'cod_max' => 0,
            'commission_percent' => 5, 'delivery_fee' => 2000, 'free_delivery_threshold' => 300000, 'keys' => [],
        ], ...$changes];
    }

    /** Une offre visible du fournisseur textile dans la sous-catégorie donnée. */
    private function offerIn(Category $category): Offer
    {
        return Offer::visible()->whereHas('shop.owner', fn ($q) => $q->where('email', 'fournisseur@dealtodeal.test'))
            ->whereHas('product', fn ($q) => $q->where('category_id', $category->id))->firstOrFail();
    }

    public function test_a_category_without_rate_inherits_from_its_parent_then_the_general_rate(): void
    {
        $clothes = $this->category('vetements');
        $men = $this->category('mode-homme');
        $women = $this->category('mode-femme');
        $phones = $this->category('telephones');
        $clothes->update(['commission_rate' => 0.08]);
        $women->update(['commission_rate' => 0.10]);

        $rates = Commissions::rates();
        $this->assertSame(0.08, $rates[$clothes->id]);
        $this->assertSame(0.08, $rates[$men->id]);   // comme Vêtements
        $this->assertSame(0.10, $rates[$women->id]); // taux propre
        $this->assertSame(0.05, $rates[$phones->id]); // taux général
    }

    public function test_each_item_keeps_the_rate_of_its_category_when_ordered(): void
    {
        $men = $this->category('mode-homme');
        $women = $this->category('mode-femme');
        $this->category('vetements')->update(['commission_rate' => 0.08]);
        $women->update(['commission_rate' => 0.10]);

        $buyer = $this->user('acheteur');
        foreach ([$this->offerIn($men), $this->offerIn($women)] as $offer) {
            $this->actingAs($buyer)->post('/panier', ['offer_id' => $offer->id, 'quantity' => $offer->min_quantity])->assertSessionHasNoErrors();
        }
        $this->actingAs($buyer)->post('/commande', [
            'delivery_name' => 'Awa', 'delivery_phone' => '770000001', 'delivery_city' => 'Pikine', 'delivery_address' => 'Marché', 'payment_method' => 'livraison',
        ])->assertSessionHasNoErrors();

        $order = Order::where('buyer_id', $buyer->id)->latest('id')->firstOrFail()->load('items.product');
        $this->assertCount(2, $order->items);
        $byCategory = $order->items->keyBy(fn ($item) => $item->product->category_id);
        $this->assertSame(0.08, $byCategory[$men->id]->commission_rate);
        $this->assertSame(0.10, $byCategory[$women->id]->commission_rate);

        $expected = (int) round($byCategory[$men->id]->line_total * 0.08 + $byCategory[$women->id]->line_total * 0.10);
        $this->assertSame($expected, Payouts::line($order)['commission']);
        // Le taux moyen est gardé sur la commande pour l'affichage.
        $this->assertEqualsWithDelta($expected / $order->subtotal, $order->commission_rate, 0.0001);

        // Un changement plus tard ne touche pas cette vente.
        $women->update(['commission_rate' => 0.20]);
        $this->category('vetements')->update(['commission_rate' => null]);
        $this->assertSame($expected, Payouts::line($order->fresh())['commission']);
    }

    public function test_a_refund_lowers_the_commission_in_proportion(): void
    {
        $order = Order::create([
            'reference' => Order::newReference(), 'checkout_reference' => 'PAN-TEST',
            'buyer_id' => $this->user('acheteur')->id, 'shop_id' => $this->user('fournisseur')->shop->id,
            'status' => 'livree', 'payment_method' => 'wave', 'payment_status' => 'paye',
            'subtotal' => 100000, 'delivery_fee' => 0, 'total' => 100000,
            'delivery_name' => 'Awa', 'delivery_phone' => '770000001', 'delivery_city' => 'Pikine', 'delivery_address' => 'Marché',
            'delivered_at' => now()->subDays(3), 'received_at' => now()->subDay(),
        ]);
        $order->items()->createMany([
            ['product_name' => 'Pagnes', 'unit' => 'pièce', 'unit_price' => 600, 'quantity' => 100, 'line_total' => 60000, 'commission_rate' => 0.10],
            ['product_name' => 'Câbles', 'unit' => 'pièce', 'unit_price' => 400, 'quantity' => 100, 'line_total' => 40000, 'commission_rate' => 0.05],
        ]);
        $this->assertSame(8000, Payouts::line($order->fresh())['commission']); // 6 000 + 2 000

        Dispute::create([
            'reference' => Dispute::newReference(), 'order_id' => $order->id, 'buyer_id' => $order->buyer_id, 'shop_id' => $order->shop_id,
            'reason' => DisputeReason::Incomplete, 'status' => DisputeStatus::Resolved, 'decision' => DisputeDecision::PartialRefund,
            'refund_amount' => 25000, 'deadline_at' => now(), 'resolved_at' => now(),
        ]);
        // Il reste 75 % de la marchandise : 75 % de la commission.
        $this->assertSame(6000, Payouts::line($order->fresh())['commission']);
    }

    public function test_a_quote_without_product_takes_the_rate_of_the_requested_category(): void
    {
        $shoes = $this->category('chaussures');
        $shoes->update(['commission_rate' => 0.07]);
        $buyer = $this->user('acheteur');
        $supplier = $this->user('chaussures');

        $this->actingAs($buyer)->post('/demandes-de-devis', [
            'title' => '200 paires de sandales', 'category_id' => $shoes->id, 'quantity' => 200, 'unit' => 'paire', 'delivery_city' => 'Pikine',
        ])->assertSessionHasNoErrors();
        $demand = QuoteRequest::where('title', '200 paires de sandales')->sole();
        $this->actingAs($supplier)->post("/fournisseur/demandes-de-devis/{$demand->id}/devis", ['quantity' => 200, 'delivery_days' => 3, 'valid_days' => 5, 'unit_price' => 3000])
            ->assertSessionHasNoErrors();
        $quote = $demand->quotes()->sole();

        $this->actingAs($buyer)->post("/demandes-de-devis/{$demand->id}/devis/{$quote->id}/accepter", [
            'delivery_name' => 'Awa', 'delivery_phone' => '770000001', 'delivery_city' => 'Pikine', 'delivery_address' => 'Marché', 'payment_method' => 'livraison',
        ])->assertSessionHasNoErrors();

        $order = $quote->fresh()->order;
        $this->assertSame(0.07, $order->items()->sole()->commission_rate);
        $this->assertSame(0.07, $order->commission_rate);
        $this->assertSame(42000, Payouts::line($order)['commission']);
    }

    public function test_super_admin_sets_category_rates_and_each_change_is_logged(): void
    {
        $admin = $this->user('admin');
        $shoes = $this->category('chaussures');
        $sandals = $this->category('sandales-et-claquettes');

        $this->actingAs($admin)->get(self::URL)->assertInertia(fn (Assert $p) => $p
            ->where("settings.category_commissions.{$shoes->id}", null)
            ->has('categories', 3));

        $this->actingAs($admin)->put(self::URL, $this->settings([
            'category_commissions' => [$shoes->id => 7, $sandals->id => 6.5],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(0.07, $shoes->fresh()->commission_rate);
        $this->assertSame(0.065, $sandals->fresh()->commission_rate);
        $this->assertSame(2, SettingChange::count());
        Notification::assertSentTo($admin, Notice::class, fn (Notice $n) => in_array('Commission Chaussures : taux général → 7 %', $n->lines, true)
            && in_array('Commission Sandales et claquettes : taux de Chaussures → 6,5 %', $n->lines, true));

        // Champ vidé : la sous-catégorie suit de nouveau Chaussures. Catégorie absente de la requête : inchangée.
        $this->actingAs($admin)->put(self::URL, $this->settings(['category_commissions' => [$sandals->id => null]]))->assertSessionHasNoErrors();
        $this->assertNull($sandals->fresh()->commission_rate);
        $this->assertSame(0.07, $shoes->fresh()->commission_rate);
        $this->assertSame(0.07, Commissions::rates()[$sandals->id]);
        $this->assertTrue(SettingChange::where('summary', 'Commission Sandales et claquettes : 6,5 % → taux de Chaussures')->exists());

        // Même valeur : rien à noter.
        $this->actingAs($admin)->put(self::URL, $this->settings(['category_commissions' => [$shoes->id => 7]]))->assertSessionHas('success', 'Aucun changement.');
    }

    public function test_category_rates_are_checked_and_reserved_to_the_super_admin(): void
    {
        $shoes = $this->category('chaussures');

        $this->actingAs($this->user('admin'))->put(self::URL, $this->settings(['category_commissions' => [$shoes->id => 60]]))
            ->assertSessionHasErrors("category_commissions.{$shoes->id}");
        $this->actingAs($this->user('admin'))->put(self::URL, $this->settings(['category_commissions' => [999999 => 5]]))
            ->assertSessionHasErrors('category_commissions');

        $admin = User::forceCreate(['name' => 'Second admin', 'email' => 'admin2@dealtodeal.test', 'password' => 'password', 'role' => Role::Admin]);
        $this->actingAs($admin)->put(self::URL, $this->settings(['category_commissions' => [$shoes->id => 9]]))->assertForbidden();
        $this->assertNull($shoes->fresh()->commission_rate);

        // Les autres administrateurs voient les taux sur la page Catégories.
        $this->actingAs($admin)->get('/admin/categories')->assertInertia(fn (Assert $p) => $p->where("commissions.{$shoes->id}", '5 %'));
    }

    public function test_supplier_sees_the_rates_by_category(): void
    {
        $this->category('chaussures')->update(['commission_rate' => 0.07]);
        $this->category('sandales-et-claquettes')->update(['commission_rate' => 0.06]);

        $this->actingAs($this->user('chaussures'))->get('/fournisseur/reversements')->assertOk()
            ->assertInertia(fn (Assert $p) => $p->where('commission_rates', fn ($rates) => collect($rates)->contains(fn ($r) => $r['name'] === 'Chaussures' && $r['percent'] === '7 %'
                && $r['children'] === [['name' => 'Sandales et claquettes', 'percent' => '6 %']])));
    }
}
