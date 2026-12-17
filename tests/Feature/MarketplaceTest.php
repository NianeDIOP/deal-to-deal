<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ShopStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_public_pages_show_only_published_products_of_approved_shops(): void
    {
        $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Home'));

        $this->get('/catalogue')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Catalog/Index')
            ->where('products.total', Product::visible()->count()));

        $pending = Product::where('status', ProductStatus::Pending)->first();
        $this->get("/produits/{$pending->slug}")->assertNotFound();

        $visible = Product::visible()->first();
        $this->get("/produits/{$visible->slug}")->assertOk();
    }

    public function test_catalog_filters_by_parent_category(): void
    {
        $this->get('/catalogue?categorie=chaussures')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('products.total', 6));
    }

    public function test_login_redirects_each_role_to_its_space(): void
    {
        $this->post('/connexion', ['email' => 'admin@dealtodeal.test', 'password' => 'password'])->assertRedirect('/admin');
        $this->post('/deconnexion');
        $this->post('/connexion', ['email' => 'fournisseur@dealtodeal.test', 'password' => 'password'])->assertRedirect('/fournisseur');
        $this->post('/deconnexion');
        $this->post('/connexion', ['email' => 'acheteur@dealtodeal.test', 'password' => 'password'])->assertRedirect('/');
    }

    public function test_spaces_are_protected_by_role(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $this->actingAs($buyer)->get('/admin')->assertForbidden();
        $this->actingAs($buyer)->get('/fournisseur')->assertForbidden();
        $this->actingAs($this->user('fournisseur@dealtodeal.test'))->get('/panier')->assertForbidden();
        auth()->logout();
        $this->get('/mes-commandes')->assertRedirect('/connexion');
    }

    public function test_supplier_registration_creates_a_pending_shop(): void
    {
        $this->post('/inscription', [
            'role' => 'fournisseur',
            'name' => 'Aminata Ba',
            'company_name' => 'Ba Textile',
            'email' => 'ba@example.test',
            'phone' => '770000000',
            'city' => 'Thiès',
            'password' => 'motdepasse1',
            'password_confirmation' => 'motdepasse1',
        ])->assertRedirect('/fournisseur');

        $shop = User::where('email', 'ba@example.test')->first()->shop;
        $this->assertSame(ShopStatus::Pending, $shop->status);
    }

    public function test_buyer_can_order_with_tier_prices_and_stock_is_reserved(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $tshirt = Product::where('slug', 't-shirt-100-coton-col-rond-180-g-6-coloris-s-a-xxl')->first();
        $phone = Product::visible()->whereHas('shop', fn ($q) => $q->where('name', 'Colobane Électro'))->first();
        $stock = $tshirt->stock;

        $this->actingAs($buyer)->post('/panier', ['product_id' => $tshirt->id, 'quantity' => 60])->assertSessionHas('success');
        $this->actingAs($buyer)->post('/panier', ['product_id' => $phone->id, 'quantity' => $phone->min_quantity]);

        $this->actingAs($buyer)->get('/panier')->assertInertia(fn (Assert $page) => $page
            ->component('Cart/Index')
            ->where('cart.count', 2)
            ->where('cart.has_errors', false));

        $before = Order::count();
        $this->actingAs($buyer)->post('/commande', [
            'delivery_name' => 'Boutique Awa Mode',
            'delivery_phone' => '770000001',
            'delivery_city' => 'Pikine',
            'delivery_address' => 'Marché Zinc',
            'payment_method' => 'wave',
        ])->assertRedirect('/mes-commandes');

        // Deux fournisseurs, donc deux commandes.
        $this->assertSame($before + 2, Order::count());
        $order = Order::where('shop_id', $tshirt->shop_id)->latest('id')->first();
        $this->assertSame(1500, $order->items->first()->unit_price); // palier dès 50 pièces
        $this->assertSame(90000 + 2000, $order->total);
        $this->assertSame($stock - 60, $tshirt->fresh()->stock);
        $this->assertSame(0, $buyer->cartItems()->count());
    }

    public function test_cart_refuses_more_than_stock(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $product = Product::visible()->first();

        $this->actingAs($buyer)->post('/panier', ['product_id' => $product->id, 'quantity' => $product->stock + 1])
            ->assertSessionHas('error');
        $this->assertSame(0, $buyer->cartItems()->count());
    }

    public function test_supplier_creates_product_and_admin_publishes_it(): void
    {
        $supplier = $this->user('fournisseur@dealtodeal.test');
        $category = \App\Models\Category::where('slug', 'mode-homme')->first();

        $this->actingAs($supplier)->post('/fournisseur/produits', [
            'name' => 'Chemise lin homme',
            'category_id' => $category->id,
            'unit' => 'pièce',
            'price' => 6000,
            'min_quantity' => 10,
            'stock' => 300,
            'price_tiers' => [['min_quantity' => 50, 'unit_price' => 5500]],
        ])->assertRedirect('/fournisseur/produits');

        $product = Product::where('name', 'Chemise lin homme')->first();
        $this->assertSame(ProductStatus::Pending, $product->status);
        $this->assertSame(5500, $product->unitPriceFor(50));

        $this->actingAs($this->user('admin@dealtodeal.test'))
            ->patch("/admin/produits/{$product->id}", ['status' => 'publie']);
        $this->assertTrue($product->fresh()->isVisible());
    }

    public function test_tier_price_must_be_lower_than_base_price(): void
    {
        $supplier = $this->user('fournisseur@dealtodeal.test');
        $category = \App\Models\Category::where('slug', 'mode-homme')->first();

        $this->actingAs($supplier)->post('/fournisseur/produits', [
            'name' => 'Produit mal tarifé',
            'category_id' => $category->id,
            'unit' => 'pièce',
            'price' => 1000,
            'min_quantity' => 1,
            'stock' => 10,
            'price_tiers' => [['min_quantity' => 50, 'unit_price' => 1200]],
        ])->assertSessionHasErrors('price_tiers.0.unit_price');
    }

    public function test_supplier_cannot_edit_another_shop_product(): void
    {
        $supplier = $this->user('fournisseur@dealtodeal.test');
        $other = Product::where('shop_id', '!=', $supplier->shop->id)->first();

        $this->actingAs($supplier)->get("/fournisseur/produits/{$other->id}/edit")->assertNotFound();
    }

    public function test_supplier_moves_order_forward_and_cancel_restores_stock(): void
    {
        $supplier = $this->user('chaussures@dealtodeal.test');
        $order = Order::where('shop_id', $supplier->shop->id)->where('status', OrderStatus::Delivered)->first()
            ?? Order::where('shop_id', $supplier->shop->id)->first();

        $pending = Order::where('status', OrderStatus::Pending)->first();
        $owner = $pending->shop->owner;
        $item = $pending->items->first();
        $stock = $item->product->stock;

        $this->actingAs($owner)->patch("/fournisseur/commandes/{$pending->id}", ['status' => 'livree'])
            ->assertSessionHasErrors('status'); // on ne saute pas d'étape
        $this->actingAs($owner)->patch("/fournisseur/commandes/{$pending->id}", ['status' => 'annulee']);

        $this->assertSame(OrderStatus::Cancelled, $pending->fresh()->status);
        $this->assertSame($stock + $item->quantity, $item->product->fresh()->stock);

        $this->actingAs($supplier)->patch("/fournisseur/commandes/{$pending->id}", ['status' => 'confirmee'])
            ->assertNotFound();
        $this->assertNotNull($order);
    }

    public function test_admin_approves_pending_supplier(): void
    {
        $shop = Shop::where('status', ShopStatus::Pending)->first();
        $this->actingAs($this->user('admin@dealtodeal.test'))
            ->patch("/admin/fournisseurs/{$shop->id}", ['status' => 'valide']);

        $this->assertTrue($shop->fresh()->isApproved());
        $this->assertNotNull($shop->fresh()->verified_at);
    }

    public function test_supplier_never_receives_buyer_identity(): void
    {
        $order = Order::where('status', OrderStatus::Pending)->firstOrFail();
        $owner = $order->shop->owner;
        $buyer = $order->buyer;

        // Listes et tableau de bord : ni e-mail, ni nom, ni téléphone de l'acheteur.
        foreach (['/fournisseur', '/fournisseur/commandes'] as $url) {
            $response = $this->actingAs($owner)->get($url)->assertOk();
            $props = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
            $this->assertStringNotContainsString($buyer->email, $props);
            $this->assertStringNotContainsString($buyer->name, $props);
            if ($buyer->phone) {
                $this->assertStringNotContainsString($buyer->phone, $props);
            }
        }

        // Fiche de commande : jamais l'e-mail ni le nom du compte acheteur.
        $response = $this->actingAs($owner)->get("/fournisseur/commandes/{$order->id}")->assertOk();
        $props = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString($buyer->email, $props);
        $this->assertStringNotContainsString($buyer->name, $props);

        // Commande en cours : l'adresse de livraison est donnée pour livrer.
        $this->actingAs($owner)->get("/fournisseur/commandes/{$order->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.buyer.code', 'CL-'.str_pad((string) $buyer->id, 5, '0', STR_PAD_LEFT))
                ->missing('order.buyer.name')
                ->where('order.delivery.masked', false)
                ->where('order.delivery.delivery_address', $order->delivery_address));

        // Commande terminée : l'adresse et le téléphone disparaissent.
        $order->moveTo(OrderStatus::Cancelled);
        $this->actingAs($owner)->get("/fournisseur/commandes/{$order->id}")
            ->assertInertia(fn (Assert $page) => $page
                ->where('order.delivery.masked', true)
                ->missing('order.delivery.delivery_address')
                ->missing('order.delivery.delivery_phone'));
    }

    public function test_buyer_can_choose_cash_on_delivery(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $product = Product::visible()->where('stock', '>', 50)->firstOrFail();
        $buyer->cartItems()->delete();
        $buyer->cartItems()->create(['product_id' => $product->id, 'quantity' => $product->min_quantity]);

        $this->actingAs($buyer)->post('/commande', [
            'delivery_name' => 'Boutique test',
            'delivery_phone' => '770000000',
            'delivery_city' => 'Dakar',
            'delivery_address' => 'Marché Sandaga',
            'payment_method' => 'livraison',
        ])->assertRedirect('/mes-commandes');

        $this->assertSame('livraison', $buyer->orders()->latest('id')->first()->payment_method->value);
    }

    public function test_admin_commission_counts_delivered_orders_only(): void
    {
        $rate = config('marketplace.commission_rate');
        $delivered = (int) Order::where('status', OrderStatus::Delivered)->sum('subtotal');

        $this->actingAs($this->user('admin@dealtodeal.test'))->get('/admin')
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.commission', (int) round($delivered * $rate)));
    }

    public function test_every_space_page_renders(): void
    {
        $admin = $this->user('admin@dealtodeal.test');
        foreach (['/admin', '/admin/fournisseurs', '/admin/produits', '/admin/commandes', '/admin/utilisateurs', '/admin/categories'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $supplier = $this->user('fournisseur@dealtodeal.test');
        $product = $supplier->shop->products()->first();
        $order = $supplier->shop->orders()->first();
        foreach (['/fournisseur', '/fournisseur/produits', '/fournisseur/produits/create', "/fournisseur/produits/{$product->id}/edit", '/fournisseur/commandes', "/fournisseur/commandes/{$order->id}"] as $url) {
            $this->actingAs($supplier)->get($url)->assertOk();
        }

        $buyer = $this->user('acheteur@dealtodeal.test');
        $buyerOrder = $buyer->orders()->first();
        foreach (['/panier', '/mes-commandes', "/mes-commandes/{$buyerOrder->id}"] as $url) {
            $this->actingAs($buyer)->get($url)->assertOk();
        }
    }
}
