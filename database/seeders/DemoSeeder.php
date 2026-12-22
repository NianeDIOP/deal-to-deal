<?php

namespace Database\Seeders;

use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\QuoteRequestStatus;
use App\Enums\QuoteStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteRequest;
use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use App\Support\Cart;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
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

        // Super administrateur : règle les paiements. Jamais par formulaire.
        User::where('email', 'admin@dealtodeal.test')->update(['is_super_admin' => true]);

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
                'Fabricant et grossiste textile. Tissus wax, t-shirts, polos et uniformes.', ShopStatus::Approved),
            'chaussures' => $this->supplier('chaussures@dealtodeal.test', 'Ibrahima Fall', 'Touba Chaussures Gros', 'Touba',
                'Grossiste en chaussures homme, femme et enfant. Livraison dans tout le Sénégal.', ShopStatus::Approved),
            'electro' => $this->supplier('electro@dealtodeal.test', 'Cheikh Sarr', 'Colobane Électro', 'Dakar',
                'Importateur de téléphones, accessoires et petit électroménager.', ShopStatus::Approved),
            'attente' => $this->supplier('nouveau@dealtodeal.test', 'Fatou Sow', 'Sandaga Import', 'Dakar',
                'Nouveau fournisseur en attente de validation.', ShopStatus::Pending),
        ];

        // Deux fournisseurs de plus, pour que plusieurs offres se disputent les mêmes produits.
        $suppliers['textile2'] = $this->supplier('textile2@dealtodeal.test', 'Khady Mbaye', 'Médina Wax et Textile', 'Dakar',
            'Grossiste en tissus wax et prêt-à-porter.', ShopStatus::Approved);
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
            // Visuels des maquettes pour les produits sans illustration de catégorie adaptée.
            $image = match (true) {
                str_starts_with($name, 'Polo') => 'polo.svg',
                str_starts_with($name, 'Jean') => 'jean.svg',
                default => null,
            };
            if ($image) {
                Storage::disk('public')->put("produits/demo/{$image}", file_get_contents(__DIR__."/images/{$image}"));
                $product->update(['image_path' => "produits/demo/{$image}"]);
            }
            foreach ($offers as [$shopKey, $price, $min, $stock, $tiers, $days]) {
                $this->offer($product, $suppliers[$shopKey], $price, $min, $stock, $tiers, $days, random_int(40, 900));
            }
        }

        // Promotions de démonstration, et dates de publication étalées (pour le badge « Nouveau »).
        foreach ([
            ['electro2', 'ecouteurs-sans-fil', 18], ['chaussures', 'baskets-toile', 12], ['textile', 'polo-pique', 25],
            ['electro2', 'batterie-externe', 20], ['textile2', 'robe-wax', 15], ['electro', 'blender', 10],
        ] as [$shopKey, $slug, $percent]) {
            Offer::where('shop_id', $suppliers[$shopKey]->id)
                ->whereHas('product', fn ($q) => $q->where('slug', 'like', "{$slug}%"))
                ->update(['promo_percent' => $percent, 'promo_ends_at' => now()->addDay()->endOfDay()]);
        }
        Product::where('status', ProductStatus::Published)->orderBy('id')->get()
            ->each(fn (Product $p, int $i) => $p->forceFill(['created_at' => now()->subDays(60 - $i * 3 > 0 ? 60 - $i * 3 : 2)])->saveQuietly());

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

        if (! QuoteRequest::where('buyer_id', $buyer->id)->exists()) {
            $polo = Product::where('slug', 'polo-pique-homme-brodable-coton-220-g-m-a-xxl')->first();
            $demand = $buyer->quoteRequests()->create([
                'reference' => QuoteRequest::newReference(),
                'category_id' => $polo?->category_id,
                'product_id' => $polo?->id,
                'title' => '200 polos bleu marine taille XL, logo brodé sur la poitrine',
                'details' => "Logo 1 couleur, environ 8 cm. Livraison à Pikine avant le 22 décembre.",
                'quantity' => 200,
                'unit' => 'pièce',
                'target_price' => 2600,
                'delivery_city' => 'Pikine',
                'needed_by' => now()->addDays(5)->toDateString(),
                'status' => QuoteRequestStatus::Open,
                'expires_at' => now()->addDays(QuoteRequest::OPEN_DAYS),
            ]);
            foreach ([
                ['textile', 2750, 2, 'Bonjour, marquage brodé compris. Je peux livrer sous 48 h à Pikine.'],
                ['textile2', 2650, 4, 'Broderie 1 couleur incluse, échantillon possible avant production.'],
            ] as [$shopKey, $price, $days, $message]) {
                $demand->quotes()->create([
                    'reference' => Quote::newReference(),
                    'shop_id' => $suppliers[$shopKey]->id,
                    'unit_price' => $price,
                    'quantity' => 200,
                    'delivery_days' => $days,
                    'valid_until' => now()->addDays(5)->toDateString(),
                    'message' => $message,
                    'status' => QuoteStatus::Sent,
                ]);
            }

            $buyer->quoteRequests()->create([
                'reference' => QuoteRequest::newReference(),
                'category_id' => $categories['sandales-et-claquettes'],
                'title' => '500 paires de claquettes enfant, pointures 28 à 34',
                'details' => 'Coloris assortis, emballage par paire.',
                'quantity' => 500,
                'unit' => 'paire',
                'delivery_city' => 'Pikine',
                'status' => QuoteRequestStatus::Open,
                'expires_at' => now()->addDays(QuoteRequest::OPEN_DAYS),
            ]);
        }

        $buyer2 = User::updateOrCreate(['email' => 'acheteur2@dealtodeal.test'], [
            'name' => 'Serigne Gueye',
            'company_name' => 'Keur Serigne Shop',
            'password' => 'password',
            'role' => Role::Buyer,
            'phone' => '77 000 00 02',
            'city' => 'Guédiawaye',
        ]);
        if (! QuoteRequest::where('buyer_id', $buyer2->id)->exists()) {
            foreach ([
                ['uniformes-et-tenues-de-travail', '350 uniformes scolaires bleu ciel, 6 à 14 ans', 350, 'ensemble', 'Thiès', 180],
                ['accessoires-telephone', '1 000 chargeurs USB-C 20 W', 1000, 'pièce', 'Dakar', 45],
                ['tissus-et-wax', '120 pièces de wax, motifs assortis', 120, 'pièce', 'Kaolack', 320],
            ] as [$slug, $title, $quantity, $unit, $city, $minutes]) {
                $buyer2->quoteRequests()->make([
                    'reference' => QuoteRequest::newReference(),
                    'category_id' => $categories[$slug],
                    'title' => $title,
                    'quantity' => $quantity,
                    'unit' => $unit,
                    'delivery_city' => $city,
                    'status' => QuoteRequestStatus::Open,
                    'expires_at' => now()->addDays(QuoteRequest::OPEN_DAYS),
                ])->forceFill(['created_at' => now()->subMinutes($minutes)])->save();
            }
        }

        // Commandes livrées et notées par une troisième boutique, pour montrer des avis.
        $buyer3 = User::updateOrCreate(['email' => 'acheteur3@dealtodeal.test'], [
            'name' => 'Ndeye Fatou Seck',
            'company_name' => 'Seck Boutique',
            'password' => 'password',
            'role' => Role::Buyer,
            'phone' => '77 000 00 03',
            'city' => 'Thiès',
        ]);
        if (! Order::where('buyer_id', $buyer3->id)->exists()) {
            foreach ([
                ['textile', 't-shirt-100-coton', 100, 5, 'Commande de 100 pièces reçue complète et à l\'heure. Coutures solides, couleurs fidèles.', 'Merci beaucoup, à bientôt pour le réassort.', 20],
                ['textile2', 't-shirt-100-coton', 48, 4, 'Bonne qualité pour le prix. Un jour de retard sur la livraison.', null, 12],
                ['textile', 'polo-pique', 30, 5, 'Mes clients les adorent, la broderie tient au lavage.', null, 9],
                ['textile2', 'tissu-wax', 40, 5, 'Motifs variés, tissu épais.', null, 16],
                ['chaussures', 'baskets-toile', 24, 3, 'Deux paires avec un défaut de colle, remplacées ensuite.', 'Désolé pour ce défaut, le lot a été contrôlé depuis.', 7],
                ['electro2', 'batterie-externe', 50, 4, null, null, 5],
                ['electro2', 'ecouteurs-sans-fil', 60, 5, 'Bon son, emballage soigné.', null, 3],
            ] as [$shopKey, $slug, $quantity, $rating, $comment, $reply, $days]) {
                $slug = Product::where('slug', 'like', "{$slug}%")->value('slug');
                $order = $this->demoOrder($buyer3, $suppliers[$shopKey], $slug, $quantity, OrderStatus::Delivered, PaymentMethod::Wave);
                $at = now()->subDays($days);
                $order->forceFill(['created_at' => $at->copy()->subDays(4), 'confirmed_at' => $at->copy()->subDays(3), 'shipped_at' => $at->copy()->subDays(2), 'delivered_at' => $at])->save();
                $item = $order->items()->first();
                Review::make([
                    'order_item_id' => $item->id,
                    'buyer_id' => $buyer3->id,
                    'shop_id' => $order->shop_id,
                    'product_id' => $item->product_id,
                    'rating' => $rating,
                    'comment' => $comment,
                    'reply' => $reply,
                    'replied_at' => $reply ? $at : null,
                ])->forceFill(['created_at' => $at])->save();
            }
        }

        if (! Conversation::where('buyer_id', $buyer->id)->exists()) {
            $demand = QuoteRequest::where('buyer_id', $buyer->id)->oldest('id')->first();
            $this->conversation($buyer, $suppliers['textile'], [
                [true, 'Bonjour, je cherche 200 polos bleu marine en XL avec mon logo sur la poitrine. Livraison à Pikine avant le 22 décembre, c\'est possible ?', 64, $demand],
                [false, 'Bonjour, oui c\'est possible. Pour 200 pièces, marquage brodé compris, je vous fais 2 750 FCFA la pièce. Je vous ai envoyé le devis.', 22, null],
                [false, 'Je peux aussi préparer un échantillon avant la production.', 20, null],
            ]);
            $this->conversation($buyer, $suppliers['chaussures'], [
                [true, 'Bonjour, avez-vous les sandales en pointure 42 ?', 1500, null],
                [false, 'Bonjour, pas pour ce modèle : il s\'arrête au 41. Un nouvel arrivage est prévu en janvier.', 1440, null],
                [true, 'D\'accord, merci.', 1430, null],
            ], read: true);
        }

        if (! Order::where('buyer_id', $buyer->id)->exists()) {
            $this->demoOrder($buyer, $suppliers['textile'], 't-shirt-100-coton-col-rond-180-g-6-coloris-s-a-xxl', 100, OrderStatus::Shipped, PaymentMethod::Wave);
            $this->demoOrder($buyer, $suppliers['chaussures'], 'sandales-cuir-femme-boucle-doree-37-a-41', 48, OrderStatus::Delivered, PaymentMethod::OrangeMoney);
            $this->demoOrder($buyer, $suppliers['electro'], 'batterie-externe-10-000-mah-charge-rapide-225-w', 20, OrderStatus::Pending, PaymentMethod::FreeMoney);
        }
    }

    /** @param array<array{0: bool, 1: string, 2: int, 3: ?QuoteRequest}> $lines [écrit par l'acheteur, texte, il y a N minutes, demande liée] */
    private function conversation(User $buyer, Shop $shop, array $lines, bool $read = false): void
    {
        $conversation = Conversation::create(['buyer_id' => $buyer->id, 'shop_id' => $shop->id]);
        foreach ($lines as [$fromBuyer, $body, $minutes, $demand]) {
            $at = now()->subMinutes($minutes);
            $conversation->messages()->make([
                'sender_id' => $fromBuyer ? $buyer->id : $shop->user_id,
                'body' => $body,
                'quote_request_id' => $demand?->id,
                'read_at' => $read || $fromBuyer ? $at : null,
            ])->forceFill(['created_at' => $at])->save();
            $conversation->update(['last_message_at' => $at]);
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

    /** Fin du numéro du prochain fournisseur de démonstration (77 000 00 10, 11…). */
    private int $supplierPhone = 10;

    private function supplier(string $email, string $name, string $shopName, string $city, string $description, ShopStatus $status): Shop
    {
        $user = User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'company_name' => $shopName,
            'password' => 'password',
            'role' => Role::Supplier,
            'phone' => '77 000 00 '.$this->supplierPhone++, // un numéro différent par fournisseur, pour se connecter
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

    private function demoOrder(User $buyer, Shop $shop, string $productSlug, int $quantity, OrderStatus $status, PaymentMethod $method): Order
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

        return $order;
    }
}
