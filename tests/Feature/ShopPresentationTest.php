<?php

namespace Tests\Feature;

use App\Enums\ShopStatus;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShopPresentationTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/fournisseur/boutique';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        Notification::fake();
        Storage::fake('public');
    }

    private function user(string $name): User
    {
        return User::where('email', "{$name}@dealtodeal.test")->firstOrFail();
    }

    private function form(Shop $shop, array $changes = []): array
    {
        return [...$shop->only(['name', 'description', 'city', 'area', 'address', 'phone', 'ninea', 'rccm']), ...$changes];
    }

    public function test_supplier_presents_the_shop_and_buyers_see_it(): void
    {
        $supplier = $this->user('fournisseur');
        $shop = $supplier->shop;

        $this->actingAs($supplier)->get(self::URL)->assertOk()
            ->assertInertia(fn (Assert $p) => $p->component('Supplier/Shop')->where('shop.identity_locked', true));

        $this->actingAs($supplier)->post(self::URL, $this->form($shop, [
            'description' => "Grossiste en wax depuis 2010.\nLivraison dans tout Dakar en 24 h.",
            'area' => 'Marché Sandaga',
            'phone' => '+221 77 555 66 77',
            'logo' => UploadedFile::fake()->image('logo.png', 300, 300),
        ]))->assertSessionHas('success');

        $shop->refresh();
        $this->assertSame('Marché Sandaga', $shop->area);
        $this->assertSame('77 555 66 77', $shop->phone);
        Storage::disk('public')->assertExists($shop->logo_path);

        // Vitrine publique : logo, quartier et présentation ; jamais l'adresse ni le téléphone.
        $this->get("/catalogue?fournisseur={$shop->slug}")->assertInertia(fn (Assert $p) => $p
            ->where('currentShop.area', 'Marché Sandaga')
            ->where('currentShop.logo_url', fn ($url) => str_contains($url, $shop->logo_path))
            ->missing('currentShop.address')->missing('currentShop.phone'));
        $this->get('/fournisseurs')->assertInertia(fn (Assert $p) => $p
            ->where('shops.data', fn ($shops) => collect($shops)->contains(fn ($s) => $s['id'] === $shop->id && $s['area'] === 'Marché Sandaga' && ! isset($s['phone']))));

        // Nouveau logo : l'ancien fichier est supprimé. « Retirer » enlève le logo.
        $old = $shop->logo_path;
        $this->actingAs($supplier)->post(self::URL, $this->form($shop, ['logo' => UploadedFile::fake()->image('nouveau.jpg', 200, 200)]));
        Storage::disk('public')->assertMissing($old);
        $this->actingAs($supplier)->post(self::URL, $this->form($shop->fresh(), ['remove_logo' => true]));
        $this->assertNull($shop->fresh()->logo_path);
    }

    public function test_contacts_are_masked_in_the_public_presentation(): void
    {
        $supplier = $this->user('fournisseur');

        $this->actingAs($supplier)->post(self::URL, $this->form($supplier->shop, [
            'description' => 'Appelez le 77 123 45 67 ou écrivez à vente@ndiaye.sn',
        ]))->assertSessionHas('error');

        $description = $supplier->shop->fresh()->description;
        $this->assertStringNotContainsString('77 123 45 67', $description);
        $this->assertStringNotContainsString('vente@ndiaye.sn', $description);
    }

    public function test_name_and_official_numbers_are_locked_once_the_shop_is_validated(): void
    {
        $supplier = $this->user('fournisseur');
        $shop = $supplier->shop;

        $this->actingAs($supplier)->post(self::URL, $this->form($shop, ['name' => 'Autre nom']))->assertSessionHasErrors('name');
        $this->actingAs($supplier)->post(self::URL, $this->form($shop, ['ninea' => 'FAUX-123']))->assertSessionHasErrors('ninea');
        $this->assertSame($shop->name, $shop->fresh()->name);

        // Le même nom renvoyé tel quel ne bloque rien.
        $this->actingAs($supplier)->post(self::URL, $this->form($shop, ['area' => 'HLM']))->assertSessionHasNoErrors();
    }

    public function test_a_shop_waiting_for_validation_fills_its_name_and_numbers(): void
    {
        $supplier = $this->user('nouveau');
        $shop = $supplier->shop;
        $this->assertSame(ShopStatus::Pending, $shop->status);

        $this->actingAs($supplier)->get('/fournisseur')->assertInertia(fn (Assert $p) => $p->where('shop.missing', fn ($m) => collect($m)->contains('NINEA')));

        $this->actingAs($supplier)->post(self::URL, $this->form($shop, ['name' => 'Sandaga Import Export', 'ninea' => ' 0012345 2g3 ', 'rccm' => 'sn-dkr-2026-b-123']))
            ->assertSessionHasNoErrors();

        $shop->refresh();
        $this->assertSame('Sandaga Import Export', $shop->name);
        $this->assertSame('sandaga-import-export', $shop->slug);
        $this->assertSame('0012345 2G3', $shop->ninea);
        $this->assertSame('SN-DKR-2026-B-123', $shop->rccm);
    }

    public function test_bad_files_and_numbers_are_refused_and_buyers_have_no_access(): void
    {
        $supplier = $this->user('fournisseur');
        $shop = $supplier->shop;

        $this->actingAs($supplier)->post(self::URL, $this->form($shop, ['logo' => UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf')]))
            ->assertSessionHasErrors('logo');
        $this->actingAs($supplier)->post(self::URL, $this->form($shop, ['logo' => UploadedFile::fake()->image('petit.png', 40, 40)]))
            ->assertSessionHasErrors(['logo' => 'Le logo doit faire au moins 100 × 100 pixels.']);
        $this->actingAs($supplier)->post(self::URL, $this->form($shop, ['phone' => '12 34']))->assertSessionHasErrors('phone');
        $this->actingAs($supplier)->post(self::URL, $this->form($shop, ['city' => '']))->assertSessionHasErrors('city');

        $this->actingAs($this->user('acheteur'))->get(self::URL)->assertForbidden();
        $this->actingAs($this->user('acheteur'))->post(self::URL, ['city' => 'Dakar'])->assertForbidden();
    }
}
