<?php

namespace Tests\Feature;

use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductPhotosTest extends TestCase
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

    private function supplier(): User
    {
        return User::where('email', 'fournisseur@dealtodeal.test')->firstOrFail();
    }

    private function form(array $extra = []): array
    {
        return [
            'name' => 'Sac de riz parfumé test photos', 'category_id' => Category::whereNotNull('parent_id')->value('id'),
            'unit' => 'sac', 'price' => 15000, 'min_quantity' => 1, 'stock' => 10, 'delivery_days' => 2,
            'photos_sent' => 1, ...$extra,
        ];
    }

    private function created(): Product
    {
        return Product::where('name', 'Sac de riz parfumé test photos')->firstOrFail();
    }

    private function photos(int $n): array
    {
        return array_map(fn ($i) => UploadedFile::fake()->image("photo{$i}.jpg", 400, 400), range(1, $n));
    }

    public function test_un_fournisseur_ajoute_jusqu_a_six_photos(): void
    {
        $this->actingAs($this->supplier())->post('/fournisseur/produits', $this->form(['photos' => $this->photos(6)]))->assertSessionHasNoErrors();

        $product = $this->created();
        $this->assertCount(6, $product->photoPaths());
        $this->assertCount(5, $product->gallery);
        foreach ($product->photoPaths() as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_sept_photos_sont_refusees(): void
    {
        $this->actingAs($this->supplier())->post('/fournisseur/produits', $this->form(['photos' => $this->photos(7)]))->assertSessionHasErrors('photos');
        $this->assertFalse(Product::where('name', 'Sac de riz parfumé test photos')->exists());
    }

    public function test_modifier_garde_retire_et_ajoute_des_photos(): void
    {
        $supplier = $this->supplier();
        $this->actingAs($supplier)->post('/fournisseur/produits', $this->form(['photos' => $this->photos(3)]));
        $product = $this->created();
        [$a, $b, $c] = $product->photoPaths();
        $offer = $product->offers()->firstOrFail();

        // On garde c puis a (c devient principale), on retire b, on ajoute 4 nouvelles : 6 en tout.
        $this->actingAs($supplier)->post("/fournisseur/produits/{$offer->id}", [
            ...$this->form(['category_id' => $product->category_id]), '_method' => 'put', 'keep' => [$c, $a], 'photos' => $this->photos(4),
        ])->assertSessionHasNoErrors();

        $paths = $product->fresh()->photoPaths();
        $this->assertCount(6, $paths);
        $this->assertSame([$c, $a], array_slice($paths, 0, 2));
        Storage::disk('public')->assertMissing($b);

        // Plus de place : une photo de trop est refusée.
        $this->actingAs($supplier)->post("/fournisseur/produits/{$offer->id}", [
            ...$this->form(['category_id' => $product->category_id]), '_method' => 'put', 'keep' => $paths, 'photos' => $this->photos(1),
        ])->assertSessionHasErrors('photos');
        $this->assertCount(6, $product->fresh()->photoPaths());
    }

    public function test_l_admin_et_la_fiche_recoivent_toutes_les_photos(): void
    {
        $this->actingAs($this->supplier())->post('/fournisseur/produits', $this->form(['photos' => $this->photos(3)]));
        $admin = User::where('email', 'admin@dealtodeal.test')->firstOrFail();

        $this->actingAs($admin)->get('/admin/produits')
            ->assertInertia(fn ($page) => $page->where('products.data', fn ($rows) => collect($rows)->firstWhere('name', 'Sac de riz parfumé test photos')['image_urls'] !== null
                && count(collect($rows)->firstWhere('name', 'Sac de riz parfumé test photos')['image_urls']) === 3));

        $product = $this->created();
        $product->update(['status' => ProductStatus::Published]);
        $this->get("/produits/{$product->slug}")
            ->assertInertia(fn ($page) => $page->has('product.image_urls', 3));
    }
}
