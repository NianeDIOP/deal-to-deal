<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\ShopStatus;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
        $this->post('/connexion', ['login' => 'admin@dealtodeal.test', 'password' => 'password'])->assertRedirect('/admin');
        $this->post('/deconnexion');
        $this->post('/connexion', ['login' => 'fournisseur@dealtodeal.test', 'password' => 'password'])->assertRedirect('/fournisseur');
        $this->post('/deconnexion');
        $this->post('/connexion', ['login' => 'acheteur@dealtodeal.test', 'password' => 'password'])->assertRedirect('/');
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
        $tshirt = Offer::whereHas('product', fn ($q) => $q->where('slug', 't-shirt-100-coton-col-rond-180-g-6-coloris-s-a-xxl'))
            ->whereHas('shop', fn ($q) => $q->where('name', 'Ets Ndiaye Textile'))->firstOrFail();
        $phone = Offer::visible()->whereHas('shop', fn ($q) => $q->where('name', 'Colobane Électro'))->firstOrFail();
        $stock = $tshirt->stock;

        $this->actingAs($buyer)->post('/panier', ['offer_id' => $tshirt->id, 'quantity' => 60])->assertSessionHas('success');
        $this->actingAs($buyer)->post('/panier', ['offer_id' => $phone->id, 'quantity' => $phone->min_quantity]);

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
        $this->assertSame($tshirt->id, $order->items->first()->offer_id);
        $this->assertSame(90000 + 2000, $order->total);
        $this->assertSame($stock - 60, $tshirt->fresh()->stock);
        $this->assertSame(0, $buyer->cartItems()->count());
    }

    public function test_cart_refuses_more_than_stock(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $offer = Offer::visible()->first();

        $this->actingAs($buyer)->post('/panier', ['offer_id' => $offer->id, 'quantity' => $offer->stock + 1])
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
            'delivery_days' => 2,
            'price_tiers' => [['min_quantity' => 50, 'unit_price' => 5500]],
        ])->assertRedirect('/fournisseur/produits');

        $product = Product::where('name', 'Chemise lin homme')->first();
        $this->assertSame(ProductStatus::Pending, $product->status);
        $this->assertSame($supplier->shop->id, $product->created_by_shop_id);
        $offer = $product->offers()->sole();
        $this->assertSame(5500, $offer->unitPriceFor(50));
        $this->assertFalse(Product::visible()->whereKey($product->id)->exists());

        $this->actingAs($this->user('admin@dealtodeal.test'))
            ->patch("/admin/produits/{$product->id}", ['status' => 'publie']);
        $this->assertTrue(Product::visible()->whereKey($product->id)->exists());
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
            'delivery_days' => 2,
            'price_tiers' => [['min_quantity' => 50, 'unit_price' => 1200]],
        ])->assertSessionHasErrors('price_tiers.0.unit_price');
    }

    public function test_supplier_cannot_edit_another_shop_product(): void
    {
        $supplier = $this->user('fournisseur@dealtodeal.test');
        $other = Offer::where('shop_id', '!=', $supplier->shop->id)->first();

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
        $stock = $item->offer->stock;

        $this->actingAs($owner)->patch("/fournisseur/commandes/{$pending->id}", ['status' => 'livree'])
            ->assertSessionHasErrors('status'); // on ne saute pas d'étape
        $this->actingAs($owner)->patch("/fournisseur/commandes/{$pending->id}", ['status' => 'annulee']);

        $this->assertSame(OrderStatus::Cancelled, $pending->fresh()->status);
        $this->assertSame($stock + $item->quantity, $item->offer->fresh()->stock);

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
        $offer = Offer::visible()->where('stock', '>', 50)->firstOrFail();
        $buyer->cartItems()->delete();
        $buyer->cartItems()->create(['offer_id' => $offer->id, 'quantity' => $offer->min_quantity]);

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

    public function test_product_page_compares_offers_cheapest_first(): void
    {
        $this->get('/produits/t-shirt-100-coton-col-rond-180-g-6-coloris-s-a-xxl')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Catalog/Show')
                ->where('product.offers_count', 2)
                ->where('product.price', 1650)
                ->has('offers', 2)
                ->where('offers.0.shop.name', 'Médina Wax et Textile')
                ->where('offers.0.price', 1650)
                ->where('offers.1.price', 1750)
                ->missing('offers.0.shop.phone')
                ->missing('offers.0.shop.address'));
    }

    public function test_paused_offer_and_unapproved_shop_are_hidden(): void
    {
        $offer = Offer::whereHas('shop', fn ($q) => $q->where('name', 'Médina Wax et Textile'))
            ->whereHas('product', fn ($q) => $q->where('slug', 't-shirt-100-coton-col-rond-180-g-6-coloris-s-a-xxl'))->firstOrFail();
        $offer->update(['status' => 'pause']);

        $this->get('/produits/t-shirt-100-coton-col-rond-180-g-6-coloris-s-a-xxl')
            ->assertInertia(fn (Assert $page) => $page->has('offers', 1)->where('product.price', 1750));

        $buyer = $this->user('acheteur@dealtodeal.test');
        $this->actingAs($buyer)->post('/panier', ['offer_id' => $offer->id, 'quantity' => $offer->min_quantity])->assertNotFound();
    }

    public function test_supplier_sells_an_existing_product(): void
    {
        $supplier = $this->user('electro2@dealtodeal.test');
        $product = Product::where('slug', 'enceinte-bluetooth-portable-10-w')->firstOrFail();
        $this->assertSame(1, $product->offers()->count());

        $this->actingAs($supplier)->get("/fournisseur/produits/create?produit={$product->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('product.id', $product->id)->where('product.editable', false));

        $this->actingAs($supplier)->post('/fournisseur/produits', [
            'product_id' => $product->id,
            'price' => 9200,
            'min_quantity' => 6,
            'stock' => 150,
            'delivery_days' => 1,
        ])->assertRedirect('/fournisseur/produits');

        // L'offre est en vente tout de suite, sans nouvelle modération, et passe devant (moins chère).
        $this->get('/produits/enceinte-bluetooth-portable-10-w')
            ->assertInertia(fn (Assert $page) => $page->has('offers', 2)->where('offers.0.price', 9200));

        // Une seule offre par fournisseur et par produit.
        $this->actingAs($supplier)->post('/fournisseur/produits', [
            'product_id' => $product->id, 'price' => 9000, 'min_quantity' => 6, 'stock' => 10, 'delivery_days' => 1,
        ])->assertStatus(422);
    }

    public function test_supplier_search_suggests_existing_products(): void
    {
        $supplier = $this->user('electro2@dealtodeal.test');
        $this->actingAs($supplier)->get('/fournisseur/produits/create?q=Enceinte')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('search.matches', 1)
                ->where('search.matches.0.name', 'Enceinte Bluetooth portable 10 W'));

        // Un produit déjà vendu par ce fournisseur n'est pas proposé.
        $this->actingAs($supplier)->get('/fournisseur/produits/create?q=Batterie')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('search.matches', 0));
    }

    public function test_supplier_cannot_edit_a_sheet_created_by_another_shop(): void
    {
        $supplier = $this->user('fournisseur@dealtodeal.test');
        // Il vend un produit dont la fiche a été créée par une autre boutique.
        $product = \App\Models\Product::where('status', 'publie')->where('created_by_shop_id', '!=', $supplier->shop->id)
            ->whereDoesntHave('offers', fn ($q) => $q->where('shop_id', $supplier->shop->id))->firstOrFail();
        $offer = $product->offers()->create(['shop_id' => $supplier->shop->id, 'price' => 1000, 'min_quantity' => 1, 'stock' => 5, 'delivery_days' => 2, 'status' => 'active']);
        $name = $offer->product->name;

        $this->actingAs($supplier)->put("/fournisseur/produits/{$offer->id}", [
            'name' => 'Nom modifié',
            'category_id' => $offer->product->category_id,
            'unit' => 'pièce',
            'price' => 999,
            'min_quantity' => 1,
            'stock' => 5,
            'delivery_days' => 2,
        ])->assertRedirect('/fournisseur/produits');

        $this->assertSame($name, $offer->product->fresh()->name); // fiche commune inchangée
        $this->assertSame(999, $offer->fresh()->price);           // offre mise à jour
    }

    public function test_quote_request_full_cycle(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $supplier = $this->user('chaussures@dealtodeal.test');
        $other = $this->user('textile2@dealtodeal.test');

        $this->actingAs($buyer)->post('/demandes-de-devis', [
            'title' => '300 paires de baskets blanches',
            'quantity' => 300,
            'unit' => 'paire',
            'delivery_city' => 'Pikine',
        ])->assertSessionHasNoErrors();
        $demand = QuoteRequest::where('title', '300 paires de baskets blanches')->sole();
        $this->assertSame(0, $demand->fee_amount); // gratuit au lancement

        // Le fournisseur voit le besoin, jamais l'identité de l'acheteur.
        $response = $this->actingAs($supplier)->get("/fournisseur/demandes-de-devis/{$demand->id}")->assertOk();
        $props = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
        foreach ([$buyer->name, $buyer->email, $buyer->phone, $buyer->company_name] as $secret) {
            $this->assertStringNotContainsString($secret, $props);
        }

        $quote = ['quantity' => 300, 'delivery_days' => 3, 'valid_days' => 5];
        $this->actingAs($supplier)->post("/fournisseur/demandes-de-devis/{$demand->id}/devis", [...$quote, 'unit_price' => 6000]);
        $this->actingAs($supplier)->post("/fournisseur/demandes-de-devis/{$demand->id}/devis", [...$quote, 'unit_price' => 5800]);
        $this->actingAs($other)->post("/fournisseur/demandes-de-devis/{$demand->id}/devis", [...$quote, 'unit_price' => 5900]);
        $this->assertSame(2, $demand->quotes()->count()); // un seul devis par fournisseur, modifiable

        $this->actingAs($buyer)->get("/demandes-de-devis/{$demand->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('quotes', 2)->where('quotes.0.unit_price', 5800)->missing('quotes.0.shop.phone'));

        $winner = $demand->quotes()->where('shop_id', $supplier->shop->id)->sole();
        $this->actingAs($buyer)->post("/demandes-de-devis/{$demand->id}/devis/{$winner->id}/accepter", [
            'delivery_name' => 'Boutique Awa Mode',
            'delivery_phone' => '770000001',
            'delivery_city' => 'Pikine',
            'delivery_address' => 'Marché Zinc',
            'payment_method' => 'livraison',
        ])->assertSessionHasNoErrors();

        $order = $winner->fresh()->order;
        $this->assertSame($supplier->shop->id, $order->shop_id);
        $this->assertSame(5800 * 300, $order->subtotal);
        $this->assertSame('attribuee', $demand->fresh()->status->value);
        $this->assertSame('decline', $demand->quotes()->whereKeyNot($winner->id)->sole()->status->value);

        // Demande attribuée : plus de nouveau devis.
        $this->actingAs($other)->post("/fournisseur/demandes-de-devis/{$demand->id}/devis", [...$quote, 'unit_price' => 5000])
            ->assertStatus(422);
    }

    public function test_quote_access_rules(): void
    {
        $demand = QuoteRequest::firstOrFail();
        $stranger = User::factory()->create(['role' => 'acheteur']);
        $this->actingAs($stranger)->get("/demandes-de-devis/{$demand->id}")->assertNotFound();

        // Un fournisseur non validé peut lire les demandes mais pas répondre.
        $this->actingAs($this->user('nouveau@dealtodeal.test'))->post("/fournisseur/demandes-de-devis/{$demand->id}/devis", [
            'unit_price' => 100, 'quantity' => 1, 'delivery_days' => 1, 'valid_days' => 1,
        ])->assertForbidden();

        // Délai dépassé : la demande n'accepte plus de devis.
        $demand->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($this->user('electro@dealtodeal.test'))->post("/fournisseur/demandes-de-devis/{$demand->id}/devis", [
            'unit_price' => 100, 'quantity' => 1, 'delivery_days' => 1, 'valid_days' => 1,
        ])->assertStatus(422);
    }

    public function test_promotion_lowers_prices_everywhere_until_it_ends(): void
    {
        $supplier = $this->user('electro@dealtodeal.test');
        $offer = $supplier->shop->offers()->whereHas('product', fn ($q) => $q->where('slug', 'enceinte-bluetooth-portable-10-w'))->sole();
        $form = ['price' => 10000, 'min_quantity' => 6, 'stock' => 300, 'delivery_days' => 2, 'price_tiers' => [['min_quantity' => 30, 'unit_price' => 8000]]];

        // Une remise sans date de fin est refusée.
        $this->actingAs($supplier)->put("/fournisseur/produits/{$offer->id}", [...$form, 'promo_percent' => 20])->assertSessionHasErrors('promo_ends_at');
        $this->actingAs($supplier)->put("/fournisseur/produits/{$offer->id}", [...$form, 'promo_percent' => 20, 'promo_ends_at' => now()->addDays(2)->toDateString()])
            ->assertSessionHasNoErrors();

        $offer->refresh();
        $this->assertSame(8000, $offer->unitPriceFor(6));
        $this->assertSame(6400, $offer->unitPriceFor(30)); // palier et promotion se cumulent

        $this->get('/produits/enceinte-bluetooth-portable-10-w')->assertInertia(fn (Assert $page) => $page
            ->where('offers.0.price', 8000)->where('offers.0.original_price', 10000)->where('offers.0.price_tiers.0.unit_price', 6400));

        // Le filtre de prix porte sur le prix réellement payé.
        $url = '/catalogue?q=Enceinte&prix_max=8000';
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('products.total', 1));
        $this->get('/catalogue?q=Enceinte&selection=offres')->assertInertia(fn (Assert $page) => $page->where('products.total', 1));

        $buyer = $this->user('acheteur@dealtodeal.test');
        $this->actingAs($buyer)->post('/panier', ['offer_id' => $offer->id, 'quantity' => 30]);
        $this->actingAs($buyer)->get('/panier')->assertInertia(fn (Assert $page) => $page->where('cart.subtotal', 30 * 6400));

        // Après la date de fin, les prix normaux reviennent seuls.
        $this->travel(4)->days();
        $this->assertSame(8000, $offer->fresh()->unitPriceFor(30));
        $this->get($url)->assertInertia(fn (Assert $page) => $page->where('products.total', 0));
        $this->get('/catalogue?q=Enceinte&selection=offres')->assertInertia(fn (Assert $page) => $page->where('products.total', 0));
    }

    public function test_home_shows_real_data_without_exposing_buyers(): void
    {
        $response = $this->get('/')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->has('deals', 6)->has('requests.items', 5)->has('shops', 3)->has('recommended.products', 12)->where('account', null));
        $props = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
        foreach (User::where('role', 'acheteur')->get() as $buyer) {
            foreach ([$buyer->name, $buyer->email, $buyer->phone, $buyer->company_name] as $secret) {
                $this->assertStringNotContainsString($secret, $props);
            }
        }
        foreach (Shop::all() as $shop) {
            $this->assertStringNotContainsString($shop->phone, $props);
        }

        $this->actingAs($this->user('acheteur@dealtodeal.test'))->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('account.order.status', 'en_attente')->has('recommended.based_on', 2));
        $this->get('/fournisseurs')->assertOk()->assertInertia(fn (Assert $page) => $page->where('shops.total', 5));
    }

    public function test_messages_mask_contacts_and_hide_buyer_identity(): void
    {
        $buyer = $this->user('acheteur2@dealtodeal.test');
        $supplier = $this->user('electro@dealtodeal.test');
        $shop = $supplier->shop;
        $product = Product::visible()->first();

        // Le fournisseur ne peut pas démarcher un acheteur avec qui il n'a aucun lien.
        $this->actingAs($supplier)->get("/fournisseur/messages/{$buyer->id}")->assertNotFound();
        $this->actingAs($supplier)->post("/fournisseur/messages/{$buyer->id}", ['body' => 'Bonjour'])->assertNotFound();

        // Ouvrir la page ne crée pas de conversation vide.
        $this->actingAs($buyer)->get("/messages/{$shop->slug}?produit={$product->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('thread.subject.id', $product->id)->has('thread.messages', 0));
        $this->assertSame(0, Conversation::where('buyer_id', $buyer->id)->count());

        $this->actingAs($buyer)->post("/messages/{$shop->slug}", ['body' => 'Bonjour, appelez-moi au 77 123 45 67', 'produit' => $product->id])
            ->assertSessionHas('error');
        $message = Message::latest('id')->first();
        $this->assertSame('Bonjour, appelez-moi au [coordonnée masquée]', $message->body);
        $this->assertTrue($message->was_masked);
        $this->assertSame($product->id, $message->product_id);

        // Le fournisseur voit la pastille, lit et répond, sans jamais voir qui est l'acheteur.
        $this->actingAs($supplier)->get('/fournisseur')->assertInertia(fn (Assert $page) => $page->where('unreadMessages', 1));
        $response = $this->actingAs($supplier)->get("/fournisseur/messages/{$buyer->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('thread.messages', 1)->where('thread.party.name', 'CL-'.str_pad((string) $buyer->id, 5, '0', STR_PAD_LEFT)));
        $props = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
        foreach ([$buyer->name, $buyer->email, $buyer->phone, $buyer->company_name] as $secret) {
            $this->assertStringNotContainsString($secret, $props);
        }
        $this->assertNotNull($message->fresh()->read_at);
        $this->actingAs($supplier)->post("/fournisseur/messages/{$buyer->id}", ['body' => 'Oui, en stock.'])->assertSessionMissing('error');

        $response = $this->actingAs($buyer)->get("/messages/{$shop->slug}")->assertInertia(fn (Assert $page) => $page->has('thread.messages', 2));
        $props = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
        foreach ([$supplier->email, $supplier->phone, $supplier->name] as $secret) {
            $this->assertStringNotContainsString($secret, $props);
        }
        $this->assertSame(1, Conversation::where('buyer_id', $buyer->id)->count());

        // Un sujet qui appartient à quelqu'un d'autre est ignoré.
        $foreign = Order::where('buyer_id', '!=', $buyer->id)->first();
        $this->actingAs($buyer)->get("/messages/{$foreign->shop->slug}?commande={$foreign->id}")
            ->assertInertia(fn (Assert $page) => $page->where('thread.subject', null)->has('thread.orders', 0));

        // L'administration repère les tentatives.
        $this->actingAs($this->user('admin@dealtodeal.test'))->get('/admin/utilisateurs?signales=1')
            ->assertInertia(fn (Assert $page) => $page->has('users.data', 1)->where('users.data.0.masked_messages_count', 1));
    }

    public function test_contacts_are_masked_in_quotes_products_and_order_notes(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $supplier = $this->user('fournisseur@dealtodeal.test');

        $this->actingAs($buyer)->post('/demandes-de-devis', ['title' => '50 sacs, tel 771234567', 'details' => 'awa@gmail.com', 'quantity' => 50, 'unit' => 'sac', 'delivery_city' => 'Dakar']);
        $demand = QuoteRequest::latest('id')->first();
        $this->assertStringNotContainsString('771234567', $demand->title);
        $this->assertStringNotContainsString('gmail', $demand->details);

        $this->actingAs($supplier)->post("/fournisseur/demandes-de-devis/{$demand->id}/devis", ['unit_price' => 900, 'quantity' => 50, 'delivery_days' => 2, 'valid_days' => 3, 'message' => 'wa.me/221771234567']);
        $this->assertStringNotContainsString('wa.me', $demand->quotes()->sole()->message);

        $this->actingAs($supplier)->post('/fournisseur/produits', ['name' => 'Sac cabas', 'description' => 'Contact 78 123 45 67', 'category_id' => \App\Models\Category::first()->id, 'unit' => 'pièce', 'price' => 900, 'min_quantity' => 1, 'stock' => 5, 'delivery_days' => 1]);
        $this->assertStringNotContainsString('123 45', Product::where('name', 'Sac cabas')->sole()->description);

        $offer = Offer::visible()->first();
        $buyer->cartItems()->create(['offer_id' => $offer->id, 'quantity' => $offer->min_quantity]);
        $this->actingAs($buyer)->post('/commande', ['delivery_name' => 'Awa', 'delivery_phone' => '770000001', 'delivery_city' => 'Pikine', 'delivery_address' => 'Marché', 'payment_method' => 'wave', 'note' => 'Écrivez à awa@gmail.com']);
        $this->assertStringNotContainsString('gmail', Order::latest('id')->first()->note);
    }

    public function test_buyer_confirms_reception_then_reviews(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $order = $buyer->orders()->where('status', OrderStatus::Shipped)->firstOrFail();
        $item = $order->items()->sole();
        $review = ['item_id' => $item->id, 'rating' => 4, 'comment' => 'Bonne qualité. Mon numéro : 77 123 45 67'];

        // Pas d'avis avant la livraison, ni sur la commande d'un autre.
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/avis", $review)->assertStatus(422);
        $this->actingAs($this->user('acheteur2@dealtodeal.test'))->post("/mes-commandes/{$order->id}/recue")->assertNotFound();

        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/recue")->assertSessionHas('success');
        $this->assertSame(OrderStatus::Delivered, $order->fresh()->status);
        $this->assertNotNull($order->fresh()->delivered_at);
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/recue")->assertSessionHas('error'); // une seule fois

        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/avis", ['item_id' => $item->id, 'rating' => 6])->assertSessionHasErrors('rating');
        $foreign = Order::where('buyer_id', '!=', $buyer->id)->first()->items->first();
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/avis", [...$review, 'item_id' => $foreign->id])->assertSessionHasErrors('item_id');

        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/avis", $review)->assertSessionHasNoErrors();
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/avis", [...$review, 'rating' => 2])->assertSessionHasNoErrors();
        $saved = Review::where('order_item_id', $item->id)->sole(); // modifié, pas doublé
        $this->assertSame(2, $saved->rating);
        $this->assertStringNotContainsString('123', $saved->comment);

        // Le fournisseur répond une fois ; l'avis est alors figé.
        $supplier = $order->shop->owner;
        $this->actingAs($this->user('electro@dealtodeal.test'))->post("/fournisseur/avis/{$saved->id}/reponse", ['reply' => 'x'])->assertNotFound();
        $this->actingAs($supplier)->post("/fournisseur/avis/{$saved->id}/reponse", ['reply' => 'Désolé, écrivez à moi@gmail.com'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('gmail', $saved->fresh()->reply);
        $this->actingAs($supplier)->post("/fournisseur/avis/{$saved->id}/reponse", ['reply' => 'Encore'])->assertStatus(422);
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/avis", $review)->assertStatus(422);
    }

    public function test_ratings_stay_anonymous_and_ignore_hidden_reviews(): void
    {
        $url = '/produits/t-shirt-100-coton-col-rond-180-g-6-coloris-s-a-xxl';
        $author = $this->user('acheteur3@dealtodeal.test');

        $response = $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('product.rating', 4.5)->where('product.reviews_count', 2)->has('reviews.items', 2)
            ->where('reviews.distribution.0.count', 1)->where('reviews.items.0.author', 'Commerçant vérifié'));
        $props = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
        $supplierPage = $this->actingAs($this->user('fournisseur@dealtodeal.test'))->get('/fournisseur/avis')->assertOk();
        $props .= json_encode($supplierPage->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
        foreach ([$author->name, $author->email, $author->phone, $author->company_name] as $secret) {
            $this->assertStringNotContainsString($secret, $props);
        }

        $bad = Review::where('rating', 4)->whereHas('product', fn ($q) => $q->where('slug', 'like', 't-shirt%'))->sole();
        $this->actingAs($author)->patch("/admin/avis/{$bad->id}", ['is_hidden' => true])->assertForbidden();
        $this->actingAs($this->user('admin@dealtodeal.test'))->patch("/admin/avis/{$bad->id}", ['is_hidden' => true]);
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('product.rating', fn ($rating) => (float) $rating === 5.0)->where('product.reviews_count', 1)->has('reviews.items', 1));
    }

    public function test_dispute_full_cycle_with_photos_and_decision(): void
    {
        Storage::fake('local');
        $buyer = $this->user('acheteur@dealtodeal.test');
        $order = $buyer->orders()->where('status', OrderStatus::Shipped)->firstOrFail();
        $supplier = $order->shop->owner;
        $admin = $this->user('admin@dealtodeal.test');
        $form = ['reason' => 'incomplete', 'body' => 'Reçu 80 t-shirts sur 100. Appelez le 77 123 45 67'];

        $this->actingAs($this->user('acheteur2@dealtodeal.test'))->post("/mes-commandes/{$order->id}/reclamation", $form)->assertNotFound();
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/reclamation", [...$form, 'photos' => [UploadedFile::fake()->create('virus.php', 5)]])->assertSessionHasErrors('photos.0');
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/reclamation", [...$form, 'photos' => [UploadedFile::fake()->image('carton.jpg')]])->assertSessionHasNoErrors();

        $dispute = $order->dispute()->sole();
        $message = $dispute->messages()->sole();
        $this->assertStringNotContainsString('123', $message->body);
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/reclamation", $form)->assertStatus(422); // une seule par commande

        // Photo privée : les trois parties, personne d'autre.
        $photo = "/litiges/photos/{$message->id}/0";
        foreach ([$buyer, $supplier, $admin] as $party) {
            $this->actingAs($party)->get($photo)->assertOk();
        }
        $this->actingAs($this->user('electro@dealtodeal.test'))->get($photo)->assertNotFound();
        $this->actingAs($this->user('electro@dealtodeal.test'))->get("/fournisseur/reclamations/{$dispute->id}")->assertNotFound();

        // Commande bloquée pendant le litige.
        $this->actingAs($supplier)->patch("/fournisseur/commandes/{$order->id}", ['status' => 'livree'])->assertStatus(422);
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/recue")->assertSessionHas('error');

        $response = $this->actingAs($supplier)->get("/fournisseur/reclamations/{$dispute->id}")->assertOk();
        $props = json_encode($response->viewData('page')['props'], JSON_UNESCAPED_UNICODE);
        foreach ([$buyer->name, $buyer->email, $buyer->phone, $buyer->company_name] as $secret) {
            $this->assertStringNotContainsString($secret, $props);
        }
        $this->actingAs($supplier)->post("/fournisseur/reclamations/{$dispute->id}/messages", ['body' => 'Nous avons remis 100 pièces.']);
        $this->assertSame('mediation', $dispute->fresh()->status->value);

        $decision = ['decision' => 'remboursement_partiel', 'refund_amount' => 30000, 'explanation' => 'Vingt pièces manquantes confirmées.'];
        $this->actingAs($supplier)->post("/admin/reclamations/{$dispute->id}/decision", $decision)->assertForbidden();
        $this->actingAs($admin)->post("/admin/reclamations/{$dispute->id}/decision", [...$decision, 'refund_amount' => $order->total])->assertSessionHasErrors('refund_amount');
        $commission = fn () => $this->actingAs($admin)->get('/admin')->viewData('page')['props']['stats']['delivered_volume'];
        $before = $commission();
        $this->actingAs($admin)->post("/admin/reclamations/{$dispute->id}/decision", $decision)->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertNotNull($order->received_at);
        $this->assertSame($before + $order->subtotal - 30000, $commission()); // pas de commission sur ce qui est remboursé
        $this->actingAs($admin)->post("/admin/reclamations/{$dispute->id}/decision", $decision)->assertStatus(422);
        $this->actingAs($admin)->post("/admin/reclamations/{$dispute->id}/rembourse")->assertSessionHas('success');
        $this->actingAs($admin)->post("/admin/reclamations/{$dispute->id}/rembourse")->assertStatus(422);
    }

    public function test_reception_is_confirmed_automatically_after_48_hours(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $order = $buyer->orders()->where('status', OrderStatus::Shipped)->firstOrFail();
        $this->actingAs($order->shop->owner)->patch("/fournisseur/commandes/{$order->id}", ['status' => 'livree']);
        $this->assertNull($order->fresh()->received_at); // « livrée » dit par le fournisseur ne suffit pas

        $this->artisan('commandes:confirmer-receptions');
        $this->assertNull($order->fresh()->received_at);

        $this->travel(49)->hours();
        $this->artisan('commandes:confirmer-receptions');
        $this->assertTrue($order->fresh()->received_automatically);
        $this->actingAs($buyer)->get("/mes-commandes/{$order->id}/reclamation")->assertForbidden(); // délai passé
    }

    public function test_open_dispute_blocks_automatic_reception_and_undelivered_refund_cancels(): void
    {
        $buyer = $this->user('acheteur@dealtodeal.test');
        $order = $buyer->orders()->where('status', OrderStatus::Shipped)->firstOrFail();
        $this->actingAs($buyer)->post("/mes-commandes/{$order->id}/reclamation", ['reason' => 'non_recue', 'body' => 'Rien reçu depuis une semaine.']);
        $this->travel(5)->days();
        $this->artisan('commandes:confirmer-receptions');
        $this->assertNull($order->fresh()->received_at);

        $admin = $this->user('admin@dealtodeal.test');
        $this->actingAs($admin)->get('/admin/reclamations?filtre=retard')->assertInertia(fn (Assert $page) => $page->where('stats.late', 1)->has('disputes.data', 1));
        $this->actingAs($admin)->post("/admin/reclamations/{$order->dispute->id}/decision", ['decision' => 'remboursement_total', 'explanation' => 'Aucune preuve de livraison fournie.']);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->actingAs($admin)->post("/admin/reclamations/{$order->dispute->id}/rembourse");
        $this->assertSame('rembourse', $order->fresh()->payment_status->value);
    }

    public function test_every_space_page_renders(): void
    {
        $admin = $this->user('admin@dealtodeal.test');
        foreach (['/admin', '/admin/fournisseurs', '/admin/produits', '/admin/commandes', '/admin/utilisateurs', '/admin/categories', '/admin/reclamations', '/admin/reclamations?filtre=clos', '/admin/avis', '/admin/avis?filtre=negatifs'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }

        $supplier = $this->user('fournisseur@dealtodeal.test');
        $offer = $supplier->shop->offers()->first();
        $order = $supplier->shop->orders()->first();
        foreach (['/fournisseur', '/fournisseur/produits', '/fournisseur/produits/create', "/fournisseur/produits/{$offer->id}/edit", '/fournisseur/commandes', "/fournisseur/commandes/{$order->id}", '/fournisseur/demandes-de-devis', '/fournisseur/demandes-de-devis?onglet=mes-devis', '/fournisseur/messages', '/fournisseur/reclamations', '/fournisseur/avis', '/fournisseur/avis?filtre=sans-reponse'] as $url) {
            $this->actingAs($supplier)->get($url)->assertOk();
        }

        $buyer = $this->user('acheteur@dealtodeal.test');
        $buyerOrder = $buyer->orders()->first();
        foreach (['/panier', '/mes-commandes', "/mes-commandes/{$buyerOrder->id}", '/demandes-de-devis', '/demandes-de-devis/nouvelle?besoin=polos&quantite=20', '/messages', '/reclamations'] as $url) {
            $this->actingAs($buyer)->get($url)->assertOk();
        }
    }
}
