<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Shop;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Comptes et produits fictifs pour tester la plateforme en local.
 * Tous les comptes ont le mot de passe : password
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(['email' => 'admin@dealtodeal.test'], [
            'name' => 'Administrateur DEAL TO DEAL',
            'password' => 'password',
            'role' => Role::Admin,
            'phone' => '33 800 00 00',
            'city' => 'Dakar',
        ]);

        $buyer = User::updateOrCreate(['email' => 'acheteur@dealtodeal.test'], [
            'name' => 'Awa Diop',
            'company_name' => 'Boutique Awa Mode',
            'password' => 'password',
            'role' => Role::Buyer,
            'phone' => '77 000 00 01',
            'city' => 'Pikine',
        ]);

        $suppliers = [
            'textile' => $this->supplier('fournisseur@dealtodeal.test', 'Moussa Ndiaye', 'Ets Ndiaye Textile', 'Dakar',
                'Fabricant et grossiste textile au Marché HLM. Tissus wax, t-shirts, polos et uniformes.', ShopStatus::Approved),
            'chaussures' => $this->supplier('chaussures@dealtodeal.test', 'Ibrahima Fall', 'Touba Chaussures Gros', 'Touba',
                'Grossiste en chaussures homme, femme et enfant. Livraison dans tout le Sénégal.', ShopStatus::Approved),
            'electro' => $this->supplier('electro@dealtodeal.test', 'Cheikh Sarr', 'Colobane Électro', 'Dakar',
                'Importateur de téléphones, accessoires et petit électroménager à Colobane.', ShopStatus::Approved),
            'attente' => $this->supplier('nouveau@dealtodeal.test', 'Fatou Sow', 'Sandaga Import', 'Dakar',
                'Nouveau fournisseur en attente de validation.', ShopStatus::Pending),
        ];

        // [boutique, catégorie, nom, unité, prix, minimum, stock, paliers [quantité => prix], à la une]
        $catalog = [
            ['textile', 'mode-homme', 'T-shirt 100 % coton col rond 180 g, 6 coloris, S à XXL', 'pièce', 1750, 12, 2400, [50 => 1500, 200 => 1300], true],
            ['textile', 'mode-homme', 'Polo piqué homme brodable, coton 220 g, M à XXL', 'pièce', 2900, 24, 900, [100 => 2500, 300 => 2300], true],
            ['textile', 'mode-homme', 'Jean slim homme stretch 5 poches, tailles 28 à 40', 'pièce', 4900, 20, 600, [100 => 4500, 250 => 4200], false],
            ['textile', 'mode-femme', 'Robe wax coupe évasée doublée, tailles 38 à 46', 'pièce', 5400, 10, 350, [50 => 4900, 150 => 4600], true],
            ['textile', 'mode-femme', 'Ensemble boubou femme brodé, taille unique', 'pièce', 8500, 6, 180, [30 => 7800], false],
            ['textile', 'tissus-et-wax', 'Tissu wax 100 % coton, pièce de 6 yards, 40 motifs', 'pièce', 3400, 10, 1500, [50 => 3100, 200 => 2900], true],
            ['textile', 'tissus-et-wax', 'Bazin riche teinté, rouleau de 10 m', 'rouleau', 22000, 5, 120, [20 => 20500], false],
            ['textile', 'uniformes-et-tenues-de-travail', 'Uniforme scolaire chemise et pantalon, 6 à 16 ans', 'ensemble', 4500, 30, 1200, [200 => 4000, 500 => 3700], false],
            ['chaussures', 'chaussures-homme', 'Baskets toile homme semelle caoutchouc, 40 à 45', 'paire', 7200, 10, 800, [50 => 6800, 150 => 6500], true],
            ['chaussures', 'chaussures-homme', 'Mocassins cuir homme, 40 à 45', 'paire', 12500, 6, 240, [30 => 11500], false],
            ['chaussures', 'chaussures-femme', 'Sandales cuir femme boucle dorée, 37 à 41', 'paire', 3600, 24, 1100, [100 => 3200, 300 => 3000], true],
            ['chaussures', 'chaussures-femme', 'Escarpins talon 7 cm, 36 à 41', 'paire', 6500, 12, 300, [60 => 5900], false],
            ['chaussures', 'sandales-et-claquettes', 'Claquettes unisexes PVC, 36 à 45', 'paire', 900, 60, 5000, [300 => 750, 1000 => 650], false],
            ['chaussures', 'chaussures-enfant', 'Chaussures scolaires enfant noires, 28 à 38', 'paire', 4200, 20, 700, [100 => 3800], false],
            ['electro', 'telephones', 'Smartphone 6,5 pouces 64 Go double SIM', 'pièce', 52000, 5, 150, [20 => 49500, 50 => 47500], true],
            ['electro', 'telephones', 'Téléphone à touches double SIM avec radio FM', 'pièce', 7500, 10, 600, [50 => 6800, 200 => 6200], false],
            ['electro', 'accessoires-telephone', 'Batterie externe 10 000 mAh, charge rapide 22,5 W', 'pièce', 4900, 10, 1300, [50 => 4500, 200 => 4200], true],
            ['electro', 'accessoires-telephone', 'Câble USB-C 1 m renforcé, lot de 10', 'lot', 6000, 5, 900, [30 => 5400], false],
            ['electro', 'accessoires-telephone', 'Chargeur secteur 20 W USB-C', 'pièce', 2500, 20, 1600, [100 => 2200], false],
            ['electro', 'audio', 'Écouteurs sans fil Bluetooth 5.3 avec boîtier de charge', 'pièce', 3200, 20, 1400, [100 => 2800, 300 => 2600], true],
            ['electro', 'audio', 'Enceinte Bluetooth portable 10 W', 'pièce', 9500, 6, 300, [30 => 8700], false],
            ['electro', 'electromenager', 'Blender 1,5 L 500 W, bol en verre, 2 vitesses', 'pièce', 13000, 6, 260, [30 => 11500], false],
            ['electro', 'electromenager', 'Ventilateur sur pied 16 pouces, 3 vitesses', 'pièce', 15500, 4, 200, [20 => 14200], false],
            ['attente', 'mode-homme', 'Chemise homme manches longues (en attente)', 'pièce', 3500, 12, 300, [], false],
        ];

        $categories = Category::pluck('id', 'slug');

        foreach ($catalog as [$shopKey, $categorySlug, $name, $unit, $price, $min, $stock, $tiers, $featured]) {
            $shop = $suppliers[$shopKey];
            $product = Product::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'shop_id' => $shop->id,
                    'category_id' => $categories[$categorySlug],
                    'name' => $name,
                    'description' => "{$name}.\n\nVendu par {$shop->name} ({$shop->city}). Prix dégressifs selon la quantité commandée.",
                    'unit' => $unit,
                    'price' => $price,
                    'min_quantity' => $min,
                    'stock' => $stock,
                    'status' => $shop->status === ShopStatus::Approved ? ProductStatus::Published : ProductStatus::Pending,
                    'is_featured' => $featured,
                    'sold_count' => $shop->status === ShopStatus::Approved ? random_int(40, 900) : 0,
                ]
            );
            $product->priceTiers()->delete();
            foreach ($tiers as $quantity => $unitPrice) {
                $product->priceTiers()->create(['min_quantity' => $quantity, 'unit_price' => $unitPrice]);
            }
        }

        // Un produit en attente de modération chez un fournisseur vérifié.
        Product::updateOrCreate(['slug' => 'casquette-brodee-logo-personnalise'], [
            'shop_id' => $suppliers['textile']->id,
            'category_id' => $categories['mode-homme'],
            'name' => 'Casquette brodée logo personnalisé',
            'description' => 'Casquette coton, broderie de votre logo à partir de 50 pièces.',
            'unit' => 'pièce',
            'price' => 1900,
            'min_quantity' => 50,
            'stock' => 2000,
            'status' => ProductStatus::Pending,
        ]);

        if (! Order::where('buyer_id', $buyer->id)->exists()) {
            $this->demoOrder($buyer, 't-shirt-100-coton-col-rond-180-g-6-coloris-s-a-xxl', 100, OrderStatus::Shipped, PaymentMethod::Wave);
            $this->demoOrder($buyer, 'sandales-cuir-femme-boucle-doree-37-a-41', 48, OrderStatus::Delivered, PaymentMethod::OrangeMoney);
            $this->demoOrder($buyer, 'batterie-externe-10-000-mah-charge-rapide-225-w', 20, OrderStatus::Pending, PaymentMethod::FreeMoney);
        }
    }

    private function supplier(string $email, string $name, string $shopName, string $city, string $description, ShopStatus $status): Shop
    {
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'company_name' => $shopName,
            'password' => 'password',
            'role' => Role::Supplier,
            'phone' => '77 000 00 '.str_pad((string) random_int(10, 99), 2, '0'),
            'city' => $city,
        ]);

        return Shop::updateOrCreate(['user_id' => $user->id], [
            'name' => $shopName,
            'slug' => Str::slug($shopName),
            'description' => $description,
            'city' => $city,
            'phone' => $user->phone,
            'status' => $status,
            'verified_at' => $status === ShopStatus::Approved ? now()->subYears(2) : null,
        ]);
    }

    private function demoOrder(User $buyer, string $productSlug, int $quantity, OrderStatus $status, PaymentMethod $method): void
    {
        $product = Product::with('priceTiers')->where('slug', $productSlug)->firstOrFail();
        $unitPrice = $product->unitPriceFor($quantity);
        $subtotal = $unitPrice * $quantity;
        $fee = Cart::deliveryFeeFor($subtotal);

        $order = Order::create([
            'reference' => Order::newReference(),
            'checkout_reference' => 'PAN-DEMO-'.Str::upper(Str::random(6)),
            'buyer_id' => $buyer->id,
            'shop_id' => $product->shop_id,
            'status' => OrderStatus::Pending,
            'payment_method' => $method,
            'payment_status' => $status === OrderStatus::Pending ? PaymentStatus::Pending : PaymentStatus::Paid,
            'subtotal' => $subtotal,
            'delivery_fee' => $fee,
            'total' => $subtotal + $fee,
            'delivery_name' => $buyer->company_name,
            'delivery_phone' => $buyer->phone,
            'delivery_city' => 'Pikine',
            'delivery_address' => 'Marché Zinc, cantine 14',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit' => $product->unit,
            'unit_price' => $unitPrice,
            'quantity' => $quantity,
            'line_total' => $subtotal,
        ]);

        foreach ([OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered] as $step) {
            if ($status === OrderStatus::Pending) {
                break;
            }
            $order->moveTo($step);
            if ($step === $status) {
                break;
            }
        }
    }
}
