<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Shop;
use App\Models\User;
use App\Support\Features;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ControlCenterTest extends TestCase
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

    public function test_control_center_pages_are_reserved_to_super_admin(): void
    {
        $admin = $this->user('admin');
        foreach (['/admin/controle', '/admin/statistiques', '/admin/referencement', '/admin/journal'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $admin->forceFill(['is_super_admin' => false])->save();
        foreach (['/admin/controle', '/admin/statistiques', '/admin/referencement', '/admin/journal'] as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }
        $this->actingAs($admin)->post('/admin/utilisateurs', [])->assertForbidden();
    }

    public function test_closed_feature_disappears_and_its_pages_redirect(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->put('/admin/controle', ['current_password' => 'wrong', 'features' => ['quotes' => false]])
            ->assertSessionHasErrors('current_password');
        $this->assertTrue(Features::on('quotes'));

        $this->actingAs($admin)->put('/admin/controle', ['current_password' => 'password', 'features' => ['quotes' => false, 'orders' => true]])
            ->assertSessionHas('success');
        $this->assertFalse(Features::on('quotes'));
        $this->assertTrue(Features::on('orders'));
        $this->assertDatabaseHas('setting_changes', ['summary' => 'Fonctionnalités · Demandes de devis : fermée']);

        $buyer = $this->user('acheteur');
        $this->actingAs($buyer)->get('/demandes-de-devis')->assertRedirect('/')->assertSessionHas('error');
        $this->actingAs($buyer)->post('/demandes-de-devis', [])->assertSessionHas('error');
        $this->actingAs($this->user('fournisseur'))->get('/fournisseur/demandes-de-devis')->assertRedirect('/');
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('features.quotes', false)->where('features.orders', true));
        // Le panier, lui, reste ouvert.
        $this->actingAs($buyer)->get('/panier')->assertOk();
    }

    public function test_closed_orders_turn_the_site_into_a_showcase(): void
    {
        Setting::put(['feature.orders' => '0']);
        $buyer = $this->user('acheteur');
        $this->actingAs($buyer)->get('/panier')->assertRedirect('/');
        $this->actingAs($buyer)->get('/commande')->assertRedirect('/');
        $this->actingAs($buyer)->get('/catalogue')->assertOk();
    }

    public function test_visits_are_counted_without_ip_for_the_public_only(): void
    {
        $this->get('/', ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile Safari'])->assertOk();
        $this->get('/catalogue?q=Wax', ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/131', 'Referer' => 'https://www.facebook.com/'])->assertOk();
        // Robots, préchargements et équipe : pas comptés.
        $this->get('/', ['User-Agent' => 'Googlebot/2.1'])->assertOk();
        $this->get('/', ['User-Agent' => 'Mozilla/5.0 Chrome', 'Purpose' => 'prefetch'])->assertOk();
        $this->actingAs($this->user('admin'))->get('/catalogue')->assertOk();

        $views = DB::table('page_views')->orderBy('id')->get();
        $this->assertCount(2, $views);
        $this->assertSame(['/', 'mobile'], [$views[0]->path, $views[0]->device]);
        $this->assertSame(['/catalogue', 'ordinateur', 'wax', 'facebook.com'], [$views[1]->path, $views[1]->device, $views[1]->search, $views[1]->referrer]);
        $this->assertSame(16, strlen($views[0]->visitor));
        $this->assertStringNotContainsString('127.0.0.1', json_encode($views));

        $this->actingAs($this->user('admin'))->get('/admin/statistiques?jours=7')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Stats')->where('totals.visitors', 2)->where('totals.views', 2)
                ->has('series', 7)->where('searches.0.label', 'wax')->where('referrers.0.label', 'facebook.com'));

        Setting::put(['feature.visit_stats' => '0']);
        $this->get('/')->assertOk();
        $this->assertSame(2, DB::table('page_views')->count());
    }

    public function test_robots_sitemap_and_meta_follow_seo_settings(): void
    {
        $product = Product::visible()->firstOrFail();
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin')->assertSee('Sitemap: '.url('/sitemap.xml'));
        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/produits/'.$product->slug), false);
        $this->get('/produits/'.$product->slug)->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<meta property="og:title" content="'.e($product->name), false);
        $this->get('/admin')->assertRedirect();

        $this->actingAs($this->user('admin'))->put('/admin/referencement', [
            'current_password' => 'password', 'title' => 'DEAL TO DEAL · Le gros au Sénégal', 'description' => 'Achetez en gros.',
            'indexing' => false, 'google' => 'AbC-123_x', 'bing' => '',
        ])->assertSessionHas('success');
        auth()->logout();

        $this->get('/robots.txt')->assertSee("Disallow: /\n", false)->assertDontSee('Sitemap');
        $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('<meta name="google-site-verification" content="AbC-123_x">', false)
            ->assertSee('<title inertia>DEAL TO DEAL · Le gros au Sénégal</title>', false);
        $this->assertDatabaseHas('setting_changes', ['summary' => 'Référencement · Indexation : coupée']);

        $this->actingAs($this->user('admin'))->put('/admin/referencement', ['current_password' => 'password', 'google' => '<meta name="x">'])
            ->assertSessionHasErrors('google');
    }

    public function test_super_admin_creates_official_supplier_with_activation_link(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post('/admin/utilisateurs', [
            'current_password' => 'password', 'role' => 'fournisseur', 'name' => 'Pathé Kane', 'email' => 'boutique@2deal.sn',
            'phone' => '77 555 44 33', 'city' => 'Dakar', 'shop_name' => 'DEAL TO DEAL Officiel', 'shop_official' => true,
        ])->assertSessionHas('success')->assertSessionHas('activation', fn ($a) => str_contains($a['url'], '/mot-de-passe/nouveau/') && $a['name'] === 'Pathé Kane');
        $url = session('activation')['url'];

        $user = User::where('email', 'boutique@2deal.sn')->firstOrFail();
        $this->assertSame(Role::Supplier, $user->role);
        $this->assertSame('775554433', $user->login_phone);
        $this->assertSame(ShopStatus::Approved, $user->shop->status);
        $this->assertTrue($user->shop->is_official);
        $this->assertDatabaseHas('activity_logs', ['category' => 'comptes', 'summary' => 'Compte Fournisseur créé pour Pathé Kane · boutique officielle']);

        // Même numéro : refusé, chaque compte a le sien.
        $this->actingAs($admin)->post('/admin/utilisateurs', [
            'current_password' => 'password', 'role' => 'admin', 'name' => 'Autre', 'email' => 'autre@2deal.sn', 'phone' => '+221775554433', 'city' => 'Dakar',
        ])->assertSessionHasErrors('phone');

        // La boutique officielle passe en tête de la liste des fournisseurs.
        $this->get('/fournisseurs')->assertInertia(fn (Assert $page) => $page->where('shops.data.0.name', 'DEAL TO DEAL Officiel')->where('shops.data.0.is_official', true));

        // Le lien choisit vraiment le mot de passe.
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $token = basename(parse_url($url, PHP_URL_PATH));
        auth()->logout();
        $this->post('/mot-de-passe/nouveau', ['token' => $token, 'email' => $query['email'], 'password' => 'Nouveau-mot-2027', 'password_confirmation' => 'Nouveau-mot-2027'])
            ->assertSessionHasNoErrors();
        $this->post('/connexion', ['login' => '77 555 44 33', 'password' => 'Nouveau-mot-2027'])->assertRedirect('/fournisseur');
        $this->assertDatabaseHas('activity_logs', ['category' => 'connexion', 'summary' => 'Pathé Kane (Fournisseur) s\'est connecté']);
    }

    public function test_official_badge_and_new_link_and_journal(): void
    {
        $admin = $this->user('admin');
        $shop = Shop::approved()->firstOrFail();
        $this->actingAs($admin)->patch("/admin/fournisseurs/{$shop->id}/officielle", ['is_official' => true])->assertSessionHas('success');
        $this->assertTrue($shop->fresh()->is_official);

        $buyer = $this->user('acheteur');
        $this->actingAs($admin)->post("/admin/utilisateurs/{$buyer->id}/lien")->assertSessionHas('activation');

        auth()->logout();
        $this->post('/connexion', ['login' => 'acheteur@dealtodeal.test', 'password' => 'mauvais']);
        $failed = ActivityLog::where('category', 'connexion')->latest('id')->first();
        $this->assertStringStartsWith('Connexion refusée pour ac', $failed->summary);
        $this->assertStringNotContainsString('acheteur@', $failed->summary);

        $this->actingAs($admin)->get('/admin/journal?type=boutiques')
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Journal')->where('entries.data.0.summary', "{$shop->name} devient boutique officielle"));
        $this->actingAs($admin)->get('/admin/journal')->assertInertia(fn (Assert $page) => $page->has('entries.data', fn ($d) => $d->etc()));
    }

    public function test_company_and_social_links_are_saved_and_shared(): void
    {
        $this->actingAs($this->user('admin'))->put('/admin/parametres/site', [
            'current_password' => 'password', 'name' => 'DEAL TO DEAL', 'signup_buyers' => true, 'signup_suppliers' => true, 'maintenance' => false,
            'rules' => ['dispute_window_hours' => 48, 'dispute_deadline_hours' => 72, 'unpaid_cancel_hours' => 24],
            'company' => ['legal_name' => 'DEAL TO DEAL SARL', 'ninea' => '012345678', 'rccm' => ''],
            'social' => ['facebook' => 'https://facebook.com/dealtodeal', 'instagram' => 'http://non-securise.com'],
        ])->assertSessionHasErrors('social.instagram');

        $this->actingAs($this->user('admin'))->put('/admin/parametres/site', [
            'current_password' => 'password', 'name' => 'DEAL TO DEAL', 'signup_buyers' => true, 'signup_suppliers' => true, 'maintenance' => false,
            'rules' => ['dispute_window_hours' => 48, 'dispute_deadline_hours' => 72, 'unpaid_cancel_hours' => 24],
            'company' => ['legal_name' => 'DEAL TO DEAL SARL', 'ninea' => '012345678', 'rccm' => ''],
            'social' => ['facebook' => 'https://facebook.com/dealtodeal'],
        ])->assertSessionHas('success');

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('site.company.ninea', '012345678')->where('site.social.facebook', 'https://facebook.com/dealtodeal')->missing('site.social.instagram'));
        $this->assertDatabaseHas('setting_changes', ['summary' => 'Site · NINEA : 012345678']);
    }
}
