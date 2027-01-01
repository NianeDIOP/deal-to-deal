<?php

namespace Tests\Feature;

use App\Enums\OfferStatus;
use App\Enums\ProductStatus;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use App\Notifications\Notice;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductEditingTest extends TestCase
{
    use RefreshDatabase;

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

    private function offerData(Offer $offer, array $changes = []): array
    {
        return [...$offer->only(['price', 'min_quantity', 'stock', 'delivery_days']), 'status' => $offer->status->value, ...$changes];
    }

    public function test_l_admin_corrige_la_fiche_et_les_photos(): void
    {
        $product = Product::where('status', ProductStatus::Published)->firstOrFail();
        $admin = $this->user('admin');

        $this->actingAs($admin)->get("/admin/produits/{$product->id}/modifier")->assertOk()
            ->assertInertia(fn ($p) => $p->component('Admin/ProductEdit')->where('product.id', $product->id));

        $this->actingAs($admin)->post("/admin/produits/{$product->id}/fiche", [
            '_method' => 'put', 'name' => 'Nom corrigé par l\'équipe', 'category_id' => $product->category_id,
            'unit' => $product->unit, 'description' => 'Texte corrigé', 'photos_sent' => 1,
            'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        ])->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('Nom corrigé par l\'équipe', $product->name);
        $this->assertCount(2, $product->photoPaths());
        $this->assertSame(ProductStatus::Published, $product->status);
    }

    public function test_l_admin_change_le_prix_d_une_offre_et_le_fournisseur_est_prevenu(): void
    {
        $offer = Offer::with('shop.owner')->where('status', OfferStatus::Active)->firstOrFail();
        $this->actingAs($this->user('admin'))->put("/admin/offres/{$offer->id}", $this->offerData($offer, [
            'price' => 4500, 'price_tiers' => [['min_quantity' => 50, 'unit_price' => 4000]],
        ]))->assertSessionHasNoErrors();

        $offer->refresh();
        $this->assertSame(4500, $offer->price);
        $this->assertSame(4000, $offer->priceTiers()->value('unit_price'));
        Notification::assertSentTo($offer->shop->owner, Notice::class, fn (Notice $n) => $n->subject === 'DEAL TO DEAL a modifié votre offre');
    }

    public function test_seul_l_admin_peut_utiliser_ces_pages(): void
    {
        $offer = Offer::firstOrFail();
        $supplier = $this->user('fournisseur');
        $this->actingAs($supplier)->get("/admin/produits/{$offer->product_id}/modifier")->assertForbidden();
        $this->actingAs($supplier)->put("/admin/offres/{$offer->id}", $this->offerData($offer, ['price' => 1]))->assertForbidden();
    }

    public function test_le_fournisseur_createur_modifie_sa_fiche_publiee(): void
    {
        $supplier = $this->user('fournisseur');
        $product = Product::where('created_by_shop_id', $supplier->shop->id)->where('status', ProductStatus::Published)
            ->whereHas('offers', fn ($q) => $q->where('shop_id', $supplier->shop->id))->firstOrFail();
        $offer = $product->offers()->where('shop_id', $supplier->shop->id)->firstOrFail();

        $this->actingAs($supplier)->get("/fournisseur/produits/{$offer->id}/edit")
            ->assertInertia(fn ($p) => $p->where('product.editable', true));

        $this->actingAs($supplier)->post("/fournisseur/produits/{$offer->id}", [
            ...$this->offerData($offer, ['price' => $offer->price + 100]), '_method' => 'put',
            'name' => 'Fiche mise à jour', 'category_id' => $product->category_id, 'unit' => $product->unit, 'description' => 'Nouveau texte',
        ])->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('Fiche mise à jour', $product->name);
        $this->assertSame(ProductStatus::Published, $product->status); // reste en ligne
    }

    public function test_les_donnees_privees_du_fournisseur_ne_sortent_jamais_du_modele(): void
    {
        $shop = $this->user('fournisseur')->shop;
        $shop->forceFill(['address' => 'Rue secrète 10', 'ninea' => '0012345672G3', 'rccm' => 'SN-DKR-2024-B-123'])->save();
        $json = json_encode($shop->fresh()->toArray());
        foreach (['Rue secrète', '0012345672G3', 'SN-DKR-2024-B-123'] as $secret) {
            $this->assertStringNotContainsString($secret, $json);
        }
        $this->get('/fournisseurs')->assertOk()->assertDontSee('Rue secrète')->assertDontSee('0012345672G3');
    }
}
