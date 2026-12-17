<?php

namespace Database\Seeders;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Models\Category;
use App\Models\Offer;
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

        // Deux fournisseurs de plus, pour que plusieurs offres se disputent les mêmes produits.
        $suppliers['textile2'] = $this->supplier('textile2@dealtodeal.test', 'Khady Mbaye', 'Médina Wax et Textile', 'Dakar',
            'Grossiste en tissus wax et prêt-à-porter à la Médina.', ShopStatus::Approved);
        $suppliers['electro2'] = $this->supplier('electro2@dealtodeal.test', 'Omar Diallo', 'Sandaga Phone Center', 'Dakar',
            'Accessoires de téléphone en gros, arrivages chaque semaine.', ShopStatus::Approved);

        // [catégorie, nom, unité, à la une, offres : [boutique, prix, minimum, stock, paliers [quantité => prix], délai en jours]]
        $catalog = [
            ['mode-homme', 'T-shirt 100 % coton col rond 180 g, 6 coloris, S à XXL', 'pièce', true, [
                ['textile', 1750, 12, 2400, [50 => 1500, 200 => 1300], 2],
                ['textile2', 1650, 24, 1800, [100 => 1450, 300 => 1350], 3],
            ]],
            ['mode-homme', 'Polo piqué homme brodable, coton 220 g, M à XXL', 'pièce', true, [
                ['textile', 2900, 24, 900, [100 => 2500, 300 => 2300], 2],
                ['textile2', 3100, 12, 500, [60 => 2700], 1],
            ]],
            ['mode-homme', 'Jean slim homme stretch 5 poches, tailles 28 à 40', 'pièce', false, [
                ['textile', 4900, 20, 600, [100 => 4500, 250 => 4200], 3],
            ]],
            ['mode-femme', 'Robe wax coupe évasée doublée, tailles 38 à 46', 'pièce', true, [
                ['textile', 5400, 10, 350, [50 => 4900, 150 => 4600], 3],
                ['textile2', 5200, 10, 420, [50 => 4800], 2],
            ]],
            ['mode-femme', 'Ensemble boubou femme brodé, taille unique', 'pièce', false, [
                ['textile', 8500, 6, 180, [30 => 7800], 4],
            ]],
            ['tissus-et-wax', 'Tissu wax 100 % coton, pièce de 6 yards, 40 motifs', 'pièce', true, [
                ['textile', 3400, 10, 1500, [50 => 3100, 200 => 2900], 2],
                ['textile2', 3300, 20, 2600, [100 => 3000, 300 => 2800], 1],
            ]],
            ['tissus-et-wax', 'Bazin riche teinté, rouleau de 10 m', 'rouleau', false, [
                ['textile', 22000, 5, 120, [20 => 20500], 3],
            ]],
            ['uniformes-et-tenues-de-travail', 'Uniforme scolaire chemise et pantalon, 6 à 16 ans', 'ensemble', false, [
                ['textile', 4500, 30, 1200, [200 => 4000, 500 => 3700], 5],
            ]],
            ['chaussures-homme', 'Baskets toile homme semelle caoutchouc, 40 à 45', 'paire', true, [
                ['chaussures', 7200, 10, 800, [50 => 6800, 150 => 6500], 3],
            ]],
            ['chaussures-homme', 'Mocassins cuir homme, 40 à 45', 'paire', false, [
                ['chaussures', 12500, 6, 240, [30 => 11500], 3],
            ]],
            ['chaussures-femme', 'Sandales cuir femme boucle dorée, 37 à 41', 'paire', true, [
                ['chaussures', 3600, 24, 1100, [100 => 3200, 300 => 3000], 3],
            ]],
            ['chaussures-femme', 'Escarpins talon 7 cm, 36 à 41', 'paire', false, [
                ['chaussures', 6500, 12, 300, [60 => 5900], 3],
            ]],
            ['sandales-et-claquettes', 'Claquettes unisexes PVC, 36 à 45', 'paire', false, [
                ['chaussures', 900, 60, 5000, [300 => 750, 1000 => 650], 3],
            ]],
            ['chaussures-enfant', 'Chaussures scolaires enfant noires, 28 à 38', 'paire', false, [
                ['chaussures', 4200, 20, 700, [100 => 3800], 3],
            ]],
            ['telephones', 'Smartphone 6,5 pouces 64 Go double SIM', 'pièce', true, [
                ['electro', 52000, 5, 150, [20 => 49500, 50 => 47500], 2],
            ]],
            ['telephones', 'Téléphone à touches double SIM avec radio FM', 'pièce', false, [
                ['electro', 7500, 10, 600, [50 => 6800, 200 => 6200], 2],
                ['electro2', 7300, 20, 900, [100 => 6600], 1],
            ]],
            ['accessoires-telephone', 'Batterie externe 10 000 mAh, charge rapide 22,5 W', 'pièce', true, [
                ['electro', 4900, 10, 1300, [50 => 4500, 200 => 4200], 2],
                ['electro2', 4700, 20, 2000, [100 => 4300, 300 => 4000], 1],
            ]],
            ['accessoires-telephone', 'Câble USB-C 1 m renforcé, lot de 10', 'lot', false, [
                ['electro', 6000, 5, 900, [30 => 5400], 2],
                ['electro2', 5800, 10, 1500, [50 => 5200], 1],
            ]],
            ['accessoires-telephone', 'Chargeur secteur 20 W USB-C', 'pièce', false, [
                ['electro', 2500, 20, 1600, [100 => 2200], 2],
                ['electro2', 2600, 10, 1200, [100 => 2100], 1],
            ]],
            ['audio', 'Écouteurs sans fil Bluetooth 5.3 avec boîtier de charge', 'pièce', true, [
                ['electro', 3200, 20, 1400, [100 => 2800, 300 => 2600], 2],
                ['electro2', 3100, 30, 1100, [150 => 2750], 1],
            ]],
            ['audio', 'Enceinte Bluetooth portable 10 W', 'pièce', false, [
                ['electro', 9500, 6, 300, [30 => 8700], 2],
            ]],
            ['electromenager', 'Blender 1,5 L 500 W, bol en verre, 2 vitesses', 'pièce', false, [
                ['electro', 13000, 6, 260, [30 => 11500], 3],
            ]],
            ['electromenager', 'Ventilateur sur pied 16 pouces, 3 vitesses', 'pièce', false, [
                ['electro', 15500, 4, 200, [20 => 14200], 3],
            ]],
        ];

        $categories = Category::pluck('id', 'slug');

        foreach ($catalog as [$categorySlug, $name, $unit, $featured, $offers]) {
            $creator = $suppliers[$offers[0][0]];
            $product = Product::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'category_id' => $categories[$categorySlug],
                    'created_by_shop_id' => $creator->id,
                    'name' => $name,
                    'description' => "{$name}.\n\nPrix dégressifs selon la quantité commandée. Comparez les offres des fournisseurs vérifiés.",
                    'unit' => $unit,
                    'status' => ProductStatus::Published,
                    'is_featured' => $featured,
                ]
            );
            foreach ($offers as [$shopKey, $price, $min, $stock, $tiers, $days]) {
                $this->offer($product, $suppliers[$shopKey], $price, $min, $stock, $tiers, $days, random_int(40, 900));
            }
        }

        // Fiches en attente de modération : chez un fournisseur vérifié, et chez un fournisseur pas encore validé.
        $pending = [
            ['textile', 'mode-homme', 'Casquette brodée logo personnalisé', 'Casquette coton, broderie de votre logo à partir de 50 pièces.', 1900, 50, 2000],
            ['attente', 'mode-homme', 'Chemise homme manches longues (en attente)', 'Chemise coton, coloris assortis.', 3500, 12, 300],
        ];
        foreach ($pending as [$shopKey, $categorySlug, $name, $description, $price, $min, $stock]) {
            $product = Product::updateOrCreate(['slug' => Str::slug($name)], [
                'category_id' => $categories[$categorySlug],
                'created_by_shop_id' => $suppliers[$shopKey]->id,
                'name' => $name,
                'description' => $description,
                'unit' => 'pièce',
                'status' => ProductStatus::Pending,
            ]);
            $this->offer($product, $suppliers[$shopKey], $price, $min, $stock, [], 3, 0);
        }

        if (! Order::where('buyer_id', $buyer->id)->exists()) {
            $this->demoOrder($buyer, $suppliers['textile'], 't-shirt-100-coton-col-rond-180-g-6-coloris-s-a-xxl', 100, OrderStatus::Shipped, PaymentMethod::Wave);
            $this->demoOrder($buyer, $suppliers['chaussures'], 'sandales-cuir-femme-boucle-doree-37-a-41', 48, OrderStatus::Delivered, PaymentMethod::OrangeMoney);
            $this->demoOrder($buyer, $suppliers['electro'], 'batterie-externe-10-000-mah-charge-rapide-225-w', 20, OrderStatus::Pending, PaymentMethod::FreeMoney);
        }
    }

    private function offer(Product $product, Shop $shop, int $price, int $min, int $stock, array $tiers, int $days, int $sold): Offer
    {
        $offer = Offer::updateOrCreate(['product_id' => $product->id, 'shop_id' => $shop->id], [
            'price' => $price,
            'min_quantity' => $min,
            'stock' => $stock,
            'delivery_days' => $days,
            'status' => OfferStatus::Active,
            'sold_count' => $sold,
        ]);
        $offer->priceTiers()->delete();
        foreach ($tiers as $quantity => $unitPrice) {
            $offer->priceTiers()->create(['min_quantity' => $quantity, 'unit_price' => $unitPrice]);
        }

        return $offer;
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

    private function demoOrder(User $buyer, Shop $shop, string $productSlug, int $quantity, OrderStatus $status, PaymentMethod $method): void
    {
        $product = Product::where('slug', $productSlug)->firstOrFail();
        $offer = Offer::with('priceTiers')->where('product_id', $product->id)->where('shop_id', $shop->id)->firstOrFail();
        $unitPrice = $offer->unitPriceFor($quantity);
        $subtotal = $unitPrice * $quantity;
        $fee = Cart::deliveryFeeFor($subtotal);

        $order = Order::create([
            'reference' => Order::newReference(),
            'checkout_reference' => 'PAN-DEMO-'.Str::upper(Str::random(6)),
            'buyer_id' => $buyer->id,
            'shop_id' => $shop->id,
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
            'offer_id' => $offer->id,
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
