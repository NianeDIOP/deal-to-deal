<?php

namespace Database\Seeders;

use App\Enums\DisputeDecision;
use App\Enums\DisputeReason;
use App\Enums\DisputeStatus;
use App\Enums\OfferStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Enums\QuoteRequestStatus;
use App\Enums\QuoteStatus;
use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Dispute;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteRequest;
use App\Models\Review;
use App\Models\Shop;
use App\Models\User;
use App\Support\Cart;
use Database\Seeders\Demo\DemoPhotos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Grande démonstration : une place de marché qui a six mois d'activité.
 * À lancer après les données de base :
 *
 *   php artisan db:seed --class=GrandeDemoSeeder
 *
 * Tout est fictif (personnes, boutiques, numéros). Mot de passe : password.
 * Le tirage est fixe : deux lancements donnent la même place de marché.
 */
class GrandeDemoSeeder extends Seeder
{
    private const BUYERS = 70;

    private const ORDERS = 1200;

    private const MONTHS = 6;

    /** [boutique, gérant, ville, rayons, présentation] */
    private const SUPPLIERS = [
        ['Keur Wax Distribution', 'Aïssatou Sarr', 'Dakar', ['tissus-et-wax'], 'Wax et pagnes tissés en gros, plus de 200 motifs en stock.'],
        ['Thiès Textile Gros', 'Mamadou Gueye', 'Thiès', ['tissus-et-wax', 'uniformes-et-tenues-de-travail'], 'Tissus au rouleau, uniformes scolaires et professionnels.'],
        ['Baol Tissus', 'Serigne Mbacké Diouf', 'Touba', ['tissus-et-wax'], 'Grossiste en wax, bazin et pagnes tissés.'],
        ['Saint-Louis Pagnes', 'Ndèye Coumba Fall', 'Saint-Louis', ['tissus-et-wax', 'mode-femme'], 'Pagnes artisanaux et prêt-à-porter femme.'],
        ['Élégance Dakar Gros', 'Rokhaya Ndour', 'Dakar', ['mode-femme', 'sacs-et-accessoires'], 'Robes de ville et de cérémonie, sacs et accessoires.'],
        ['Mode Ndar', 'Fatou Kiné Wade', 'Saint-Louis', ['mode-femme', 'chaussures-femme'], 'Collections femme renouvelées chaque mois.'],
        ['Yoff Fashion Import', 'Cheikh Tidiane Ba', 'Dakar', ['mode-homme', 'mode-femme'], 'Importateur de prêt-à-porter homme et femme.'],
        ['Casa Style', 'Lamine Sané', 'Ziguinchor', ['mode-homme', 'sacs-et-accessoires'], 'Chemises, t-shirts et accessoires pour la Casamance.'],
        ['Kaolack Habits Gros', 'Ousmane Cissé', 'Kaolack', ['mode-homme', 'uniformes-et-tenues-de-travail'], 'Vêtements homme et tenues d\'équipe.'],
        ['Accessoires Plus', 'Mariama Sy', 'Dakar', ['sacs-et-accessoires', 'montres'], 'Sacs, lunettes et montres par lots.'],
        ['Pointure Gros', 'Abdoulaye Kane', 'Dakar', ['chaussures-homme', 'chaussures-femme', 'sandales-et-claquettes'], 'Chaussures homme et femme, toutes pointures.'],
        ['Diourbel Chaussures', 'Modou Ndiaye', 'Diourbel', ['chaussures-homme', 'sandales-et-claquettes', 'chaussures-enfant'], 'Baskets, sandales et chaussures d\'enfant.'],
        ['Pas à Pas Import', 'Seynabou Diagne', 'Rufisque', ['chaussures-femme', 'chaussures-enfant', 'chaussures-homme'], 'Arrivages de chaussures toutes les deux semaines.'],
        ['Mbour Sneakers', 'Pape Samba Diop', 'Mbour', ['chaussures-homme'], 'Spécialiste de la basket en gros.'],
        ['Médina Mobile Gros', 'Ibrahima Sow', 'Dakar', ['telephones', 'accessoires-telephone'], 'Téléphones neufs et reconditionnés, garantis.'],
        ['Teranga Phones', 'Khadim Seck', 'Dakar', ['telephones', 'ordinateurs-et-tablettes'], 'Smartphones, tablettes et ordinateurs pour revendeurs.'],
        ['Thiès Télécom Gros', 'Alioune Badara Thiam', 'Thiès', ['telephones', 'accessoires-telephone', 'audio'], 'Téléphonie et accessoires pour la région de Thiès.'],
        ['Digital Ndar', 'Moustapha Diallo', 'Saint-Louis', ['ordinateurs-et-tablettes', 'accessoires-telephone'], 'Informatique reconditionnée et accessoires.'],
        ['Son et Lumière Pro', 'Babacar Faye', 'Dakar', ['audio', 'accessoires-telephone'], 'Casques, enceintes et matériel pour créateurs.'],
        ['Accessoires Express', 'Awa Cheikh Mbengue', 'Rufisque', ['accessoires-telephone', 'audio', 'montres'], 'Petits accessoires à forte rotation, livrés en 24 h.'],
        ['Maison Plus Gros', 'El Hadj Malick Camara', 'Dakar', ['electromenager'], 'Petit électroménager et ustensiles de cuisine.'],
        ['Kaolack Ménager', 'Adama Touré', 'Kaolack', ['electromenager', 'audio'], 'Équipement de la maison pour le Saloum.'],
        ['Tamba Équipement', 'Boubacar Baldé', 'Tambacounda', ['electromenager', 'telephones'], 'Électroménager et téléphones pour l\'est du pays.'],
        ['Touba Électro Gros', 'Mame Cheikh Lo', 'Touba', ['electromenager', 'ordinateurs-et-tablettes', 'accessoires-telephone'], 'Électronique et maison, en gros uniquement.'],
    ];

    private const FIRST_NAMES = ['Awa', 'Fatou', 'Ndèye', 'Mariama', 'Aminata', 'Khady', 'Sokhna', 'Adja', 'Bineta', 'Astou', 'Moussa', 'Ousmane', 'Ibrahima', 'Cheikh', 'Mamadou', 'Abdou', 'Pape', 'Modou', 'Alioune', 'Samba', 'Lamine', 'Daouda', 'Coumba', 'Yacine', 'Oumy'];

    private const LAST_NAMES = ['Diop', 'Ndiaye', 'Fall', 'Sarr', 'Sow', 'Ba', 'Diallo', 'Faye', 'Gueye', 'Sy', 'Cissé', 'Mbaye', 'Thiam', 'Diouf', 'Kane', 'Wade', 'Seck', 'Ndour', 'Camara', 'Sané', 'Badji', 'Mendy', 'Touré', 'Niang', 'Dieng'];

    private const CITIES = ['Dakar', 'Dakar', 'Dakar', 'Pikine', 'Pikine', 'Guédiawaye', 'Rufisque', 'Thiès', 'Thiès', 'Touba', 'Mbour', 'Kaolack', 'Saint-Louis', 'Ziguinchor', 'Diourbel', 'Louga', 'Tambacounda', 'Kolda', 'Fatick'];

    private const COMMENTS = [
        5 => ['Commande complète, reçue à l\'heure. Je recommande.', 'Très bonne qualité, mes clients sont contents.', 'Bien emballé, rien à dire.', 'Conforme à la photo, je vais recommander.', 'Livraison rapide et produit solide.', 'Bon prix pour la quantité, tout s\'est vendu en une semaine.'],
        4 => ['Bonne qualité, livraison un peu longue.', 'Bien dans l\'ensemble, l\'emballage pourrait être meilleur.', 'Produit correct, bon rapport qualité prix.', 'Conforme. Un jour de retard mais j\'étais prévenu.'],
        3 => ['Qualité moyenne pour le prix.', 'Deux articles avec un petit défaut, remplacés ensuite.', 'Correct, mais la couleur est un peu différente de la photo.'],
        2 => ['Trois jours de retard, j\'ai raté un marché.', 'Finitions décevantes sur une partie du lot.'],
        1 => ['Le lot reçu ne correspondait pas à ma commande.'],
    ];

    private const REPLIES = ['Merci pour votre confiance, à bientôt !', 'Merci beaucoup. Le prochain arrivage est prévu dans deux semaines.', 'Merci pour votre retour, nous allons améliorer l\'emballage.', 'Désolé pour ce désagrément, nous avons contrôlé le reste du stock.'];

    private DemoPhotos $photos;

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Données de démonstration : interdites en production.');

            return;
        }
        if (User::where('email', 'boutique01@demo.dealtodeal.test')->exists()) {
            $this->command?->warn('La grande démonstration est déjà installée. Pour repartir de zéro : php artisan migrate:fresh --seed');

            return;
        }

        mt_srand(20261217);
        $this->photos = new DemoPhotos();
        $password = Hash::make('password'); // un seul calcul pour tous les comptes

        $this->command?->info('Photos et catalogue (le premier lancement télécharge les photos)…');
        $products = $this->products($this->categories());
        $this->photosForBaseProducts();
        $this->ageBaseData();

        $this->command?->info('Fournisseurs, commerçants et offres…');
        $shops = $this->shops($password);
        $buyers = $this->buyers($password);
        $this->offers($products, $shops);

        $this->command?->info('Six mois de commandes et d\'avis…');
        DB::transaction(fn () => $this->orders($buyers));
        DB::transaction(function () use ($buyers) {
            $this->disputes();
            $this->quoteRequests($buyers);
            $this->conversations();
        });

        if ($this->photos->missing) {
            $this->command?->warn("{$this->photos->missing} photo(s) non téléchargée(s) : le dessin de la catégorie est affiché à la place.");
        }
        $this->command?->info(sprintf('Terminé : %d produits, %d offres, %d commandes, %d avis, %d comptes.', Product::count(), Offer::count(), Order::count(), Review::count(), User::count()));
    }

    private function categories(): Collection
    {
        foreach ([
            ['vetements', 'Sacs et accessoires', 'box', 5],
            ['electronique', 'Ordinateurs et tablettes', 'phone', 5],
            ['electronique', 'Montres', 'box', 6],
        ] as [$parent, $name, $icon, $position]) {
            Category::firstOrCreate(['slug' => Str::slug($name)], [
                'parent_id' => Category::where('slug', $parent)->value('id'), 'name' => $name, 'icon' => $icon, 'position' => $position,
            ]);
        }

        return Category::pluck('id', 'slug');
    }

    /** @return Collection<int, array{product: Product, category: string, price: int, min: int}> */
    private function products(Collection $categories): Collection
    {
        $rows = require __DIR__.'/Demo/catalogue.php';

        return collect($rows)->map(function (array $row, int $i) use ($categories) {
            [$category, $name, $unit, $price, $min, $photo, $description] = $row;
            $product = Product::updateOrCreate(['slug' => Str::slug($name)], [
                'category_id' => $categories[$category],
                'name' => $name,
                'description' => "{$description}\n\nPrix dégressifs selon la quantité. Photos données à titre d'exemple.",
                'unit' => $unit,
                'image_path' => $this->photos->path($photo),
                'status' => ProductStatus::Published,
                'is_featured' => $i % 14 === 0,
            ]);
            // Arrivages étalés sur six mois, quelques nouveautés cette semaine.
            $product->forceFill(['created_at' => $i % 12 === 0 ? now()->subDays(mt_rand(0, 6)) : now()->subDays($i % 3 === 0 ? mt_rand(8, 30 * self::MONTHS) : 30 * self::MONTHS + mt_rand(1, 60))])->saveQuietly();

            return ['product' => $product, 'category' => $category, 'price' => $price, 'min' => $min];
        });
    }

    /** Les produits des données de base reçoivent une vraie photo quand il en existe une adaptée. */
    private function photosForBaseProducts(): void
    {
        foreach ([
            'tissu-wax-100-coton' => 'wax-12', 'ventilateur-sur-pied' => 'fan-22', 'enceinte-bluetooth-portable' => 'speaker-0',
            'chaussures-scolaires-enfant' => 'shoes-9', 'jean-slim-homme' => 'jeans-16', 'cable-usb-c-1-m' => 'cable-2',
            'batterie-externe-10-000' => 'power-4', 'chargeur-secteur-20-w' => 'charger-7', 'blender-15-l' => 'dj-boxed-blender',
            'ecouteurs-sans-fil' => 'dj-apple-airpods', 'escarpins-talon-7' => 'dj-pampi-shoes',
        ] as $slug => $photo) {
            if ($path = $this->photos->path($photo)) {
                Product::where('slug', 'like', "{$slug}%")->update(['image_path' => $path]);
            }
        }
    }

    /** Les comptes et produits de base existaient avant les six mois de commandes simulés. */
    private function ageBaseData(): void
    {
        $opening = now()->subDays(30 * self::MONTHS + 20);
        User::where('created_at', '>', $opening)->update(['created_at' => $opening]);
        Product::whereHas('offers')->where('created_at', '>', $opening)->update(['created_at' => $opening]);
        // Une commande de base déjà notée a forcément été reçue.
        Order::whereHas('items.review')->whereNull('received_at')->whereNotNull('delivered_at')->update(['received_at' => DB::raw('delivered_at')]);
    }

    /** @return Collection<int, array{shop: Shop, categories: string[]}> */
    private function shops(string $password): Collection
    {
        return collect(self::SUPPLIERS)->map(function (array $row, int $i) use ($password) {
            [$name, $owner, $city, $categories, $description] = $row;
            $number = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
            $joined = now()->subDays(mt_rand(30 * self::MONTHS + 5, 30 * 30));
            $user = User::forceCreate([
                'name' => $owner, 'company_name' => $name, 'email' => "boutique{$number}@demo.dealtodeal.test", 'password' => $password,
                'role' => Role::Supplier, 'phone' => "77 000 01 {$number}", 'city' => $city, 'created_at' => $joined,
            ]);
            // Les deux dernières attendent encore la validation de l'équipe.
            $approved = $i < count(self::SUPPLIERS) - 2;
            $shop = Shop::create([
                'user_id' => $user->id, 'name' => $name, 'slug' => Str::slug($name), 'description' => $description, 'city' => $city, 'phone' => $user->phone,
                'ninea' => 'DEMO-'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT), 'rccm' => "SN-DEMO-2026-{$number}",
                'status' => $approved ? ShopStatus::Approved : ShopStatus::Pending, 'verified_at' => $approved ? $joined->copy()->addDays(2) : null,
            ]);

            return ['shop' => $shop, 'categories' => $categories];
        });
    }

    private function buyers(string $password): Collection
    {
        $names = [];
        $kinds = ['Boutique', 'Chez', 'Keur', 'Espace', 'Commerce'];

        return collect(range(1, self::BUYERS))->map(function (int $i) use ($password, &$names, $kinds) {
            do {
                $first = $this->pick(self::FIRST_NAMES);
                $last = $this->pick(self::LAST_NAMES);
                $company = $this->pick($kinds)." {$first} {$last}";
            } while (isset($names[$company]));
            $names[$company] = true;
            $number = str_pad((string) $i, 2, '0', STR_PAD_LEFT);

            return User::forceCreate([
                'name' => "{$first} {$last}", 'company_name' => $company, 'email' => "commercant{$number}@demo.dealtodeal.test", 'password' => $password,
                'role' => Role::Buyer, 'phone' => "78 000 02 {$number}", 'city' => $this->pick(self::CITIES), 'created_at' => now()->subDays(mt_rand(5, 30 * self::MONTHS)),
            ]);
        });
    }

    private function offers(Collection $products, Collection $shops): void
    {
        foreach ($products as ['product' => $product, 'category' => $category, 'price' => $price, 'min' => $min]) {
            $candidates = $shops->filter(fn (array $s) => in_array($category, $s['categories'], true))->values()->all();
            $count = min(count($candidates), mt_rand(1, 4));
            foreach ($this->sample($candidates, $count) as $i => ['shop' => $shop]) {
                if ($i === 0) {
                    $product->update(['created_by_shop_id' => $shop->id]);
                }
                $step = $price >= 20000 ? 500 : ($price >= 3000 ? 100 : 50);
                $base = max($step, (int) (round($price * mt_rand(92, 112) / 100 / $step) * $step));
                $promo = mt_rand(1, 100) <= 7;
                $offer = Offer::create([
                    'product_id' => $product->id, 'shop_id' => $shop->id, 'price' => $base,
                    'promo_percent' => $promo ? $this->pick([8, 10, 12, 15, 20, 25]) : null,
                    'promo_ends_at' => $promo ? now()->addDays(mt_rand(1, 6))->endOfDay() : null,
                    'min_quantity' => max(1, $min * $this->pick([1, 1, 1, 2])),
                    'stock' => mt_rand(1, 100) <= 4 ? 0 : $min * mt_rand(8, 120),
                    'delivery_days' => $this->pick([1, 1, 2, 2, 3, 4]), 'status' => OfferStatus::Active, 'sold_count' => 0,
                ]);
                foreach ([[5, 94], [15, 88]] as [$factor, $percent]) {
                    $tier = (int) (round($base * $percent / 100 / $step) * $step);
                    if ($tier < $base && $tier > 0) {
                        $offer->priceTiers()->create(['min_quantity' => $offer->min_quantity * $factor, 'unit_price' => $tier]);
                    }
                }
            }
        }
    }

    private function orders(Collection $buyers): void
    {
        $offers = Offer::visible()->with(['priceTiers', 'product'])->get()->groupBy('shop_id');
        $shopIds = $offers->keys()->all();
        $owners = Shop::pluck('user_id', 'id');
        $sold = [];
        $references = [];

        for ($n = 0; $n < self::ORDERS; $n++) {
            $buyer = $buyers[(int) (mt_rand(0, 1000) ** 2 / 1_000_000 * (self::BUYERS - 1))]; // quelques clients très fidèles
            $shopId = $this->pick($shopIds);
            // L'activité augmente au fil des mois.
            $days = (int) (30 * self::MONTHS * (1 - sqrt(mt_rand(0, 10000) / 10000)));
            $at = max($buyer->created_at->copy()->addHours(3), now()->subDays($days)->setTime(mt_rand(7, 21), mt_rand(0, 59)));
            if ($at->isFuture()) {
                $at = now()->subMinutes(mt_rand(10, 600));
            }
            // On ne commande que ce qui était déjà en ligne ce jour-là.
            $available = $offers[$shopId]->filter(fn (Offer $o) => $o->product->created_at->lte($at))->all();
            if ($available === []) {
                continue;
            }
            $steps = $this->timeline($at);

            $items = [];
            foreach ($this->sample(array_values($available), mt_rand(1, min(3, count($available)))) as $offer) {
                $quantity = $offer->min_quantity * $this->pick([1, 1, 2, 2, 3, 5, 6, 10]);
                $unit = $this->regularPrice($offer, $quantity);
                $items[] = [
                    'product_id' => $offer->product_id, 'offer_id' => $offer->id, 'product_name' => $offer->product->name, 'unit' => $offer->product->unit,
                    'unit_price' => $unit, 'quantity' => $quantity, 'line_total' => $unit * $quantity, 'created_at' => $at, 'updated_at' => $at,
                ];
                if ($steps['status'] !== OrderStatus::Cancelled) {
                    $sold[$offer->id] = ($sold[$offer->id] ?? 0) + $quantity;
                }
            }

            do {
                $reference = 'CMD-'.$at->format('ymd').'-'.$this->code(5);
            } while (isset($references[$reference]));
            $references[$reference] = true;
            $subtotal = array_sum(array_column($items, 'line_total'));
            $fee = Cart::deliveryFeeFor($subtotal);
            $method = $this->pick([PaymentMethod::Wave, PaymentMethod::Wave, PaymentMethod::Wave, PaymentMethod::OrangeMoney, PaymentMethod::OrangeMoney, PaymentMethod::CashOnDelivery, PaymentMethod::FreeMoney, PaymentMethod::Card]);
            $paid = $method === PaymentMethod::CashOnDelivery ? $steps['status'] === OrderStatus::Delivered : ! in_array($steps['status'], [OrderStatus::Pending, OrderStatus::Cancelled], true);

            $orderId = DB::table('orders')->insertGetId([
                'reference' => $reference, 'checkout_reference' => 'PAN-DEMO-'.$n, 'buyer_id' => $buyer->id, 'shop_id' => $shopId,
                'status' => $steps['status']->value, 'payment_method' => $method->value, 'payment_status' => ($paid ? PaymentStatus::Paid : PaymentStatus::Pending)->value,
                'subtotal' => $subtotal, 'delivery_fee' => $fee, 'total' => $subtotal + $fee,
                'delivery_name' => $buyer->company_name, 'delivery_phone' => $buyer->phone, 'delivery_city' => $buyer->city, 'delivery_address' => $this->pick(['Marché central', 'Grand marché', 'Quartier Escale', 'Route nationale', 'Marché aux tissus']).', cantine '.mt_rand(1, 180),
                'confirmed_at' => $steps['confirmed'], 'shipped_at' => $steps['shipped'], 'delivered_at' => $steps['delivered'], 'received_at' => $steps['received'],
                'received_automatically' => $steps['automatic'], 'cancelled_at' => $steps['cancelled'], 'created_at' => $at, 'updated_at' => $at,
            ]);
            foreach ($items as $item) {
                $itemId = DB::table('order_items')->insertGetId(['order_id' => $orderId, ...$item]);
                if ($steps['received'] && mt_rand(1, 100) <= 55) {
                    $this->review($itemId, $item['product_id'], $buyer->id, $shopId, $steps['received']);
                }
            }
        }

        foreach ($sold as $offerId => $quantity) {
            Offer::whereKey($offerId)->increment('sold_count', $quantity);
        }
    }

    /** Étapes d'une commande passée à une date donnée, cohérentes avec son ancienneté. */
    private function timeline(Carbon $at): array
    {
        $steps = ['status' => OrderStatus::Pending, 'confirmed' => null, 'shipped' => null, 'delivered' => null, 'received' => null, 'automatic' => false, 'cancelled' => null];
        if (mt_rand(1, 100) <= 5) {
            $cancelled = $at->copy()->addHours(mt_rand(2, 30));

            return $cancelled->isPast() ? [...$steps, 'status' => OrderStatus::Cancelled, 'cancelled' => $cancelled] : $steps;
        }
        $moment = $at->copy();
        foreach ([['confirmed', OrderStatus::Confirmed, 1, 14], ['shipped', OrderStatus::Shipped, 6, 40], ['delivered', OrderStatus::Delivered, 12, 72]] as [$key, $status, $min, $max]) {
            $moment = $moment->copy()->addHours(mt_rand($min, $max));
            if ($moment->isFuture()) {
                return $steps;
            }
            $steps[$key] = $moment;
            $steps['status'] = $status;
        }
        $manual = mt_rand(1, 100) <= 70;
        $received = $moment->copy()->addHours($manual ? mt_rand(1, 30) : 48);

        return $received->isPast() ? [...$steps, 'received' => $received, 'automatic' => ! $manual] : $steps;
    }

    private function regularPrice(Offer $offer, int $quantity): int
    {
        return (int) min($offer->price, $offer->priceTiers->where('min_quantity', '<=', $quantity)->min('unit_price') ?? $offer->price);
    }

    private function review(int $itemId, int $productId, int $buyerId, int $shopId, Carbon $after): void
    {
        $rating = $this->pick([5, 5, 5, 5, 5, 5, 5, 5, 4, 4, 4, 4, 4, 4, 4, 3, 3, 3, 2, 1]);
        $at = min($after->copy()->addHours(mt_rand(1, 90)), now());
        $reply = mt_rand(1, 100) <= 45;
        DB::table('reviews')->insert([
            'order_item_id' => $itemId, 'buyer_id' => $buyerId, 'shop_id' => $shopId, 'product_id' => $productId, 'rating' => $rating,
            'comment' => mt_rand(1, 100) <= 70 ? $this->pick(self::COMMENTS[$rating]) : null,
            'reply' => $reply ? ($rating >= 4 ? $this->pick(array_slice(self::REPLIES, 0, 3)) : self::REPLIES[3]) : null,
            'replied_at' => $reply ? min($at->copy()->addHours(mt_rand(2, 50)), now()) : null,
            'is_hidden' => false, 'created_at' => $at, 'updated_at' => $at,
        ]);
    }

    private function disputes(): void
    {
        $admin = User::where('role', Role::Admin)->firstOrFail();
        $texts = [
            'non_recue' => ['La commande est annoncée expédiée mais je n\'ai rien reçu.', 'Le colis a été remis au transporteur, nous vérifions avec lui.'],
            'incomplete' => ['Il manque des pièces dans le deuxième carton.', 'Nous avons préparé la commande complète, le bordereau l\'indique.'],
            'non_conforme' => ['Les couleurs reçues ne sont pas celles que j\'ai choisies.', 'Le lot a été préparé selon les couleurs disponibles ce jour-là.'],
            'endommagee' => ['Plusieurs articles sont arrivés abîmés, le carton était écrasé.', 'Les articles étaient en bon état au départ.'],
            'contrefacon' => ['Les étiquettes ne sont pas celles de la marque annoncée.', 'Nous pouvons fournir la facture d\'achat.'],
            'autre' => ['Les pointures reçues sont différentes du bon de commande.', 'Nous proposons un échange.'],
        ];
        $open = Order::where('status', OrderStatus::Shipped)->inRandomOrder(1)->take(3)->get()
            ->concat(Order::where('status', OrderStatus::Delivered)->whereNull('received_at')->inRandomOrder(1)->take(5)->get());
        $closed = Order::whereNotNull('received_at')->where('reference', 'like', 'CMD-%')->whereDoesntHave('items.review')->where('delivered_at', '<', now()->subDays(5))->orderBy('id')->take(400)->get()->filter(fn ($o, $i) => $i % 12 === 0)->take(22);

        // Un dossier oublié depuis plus de 72 h, pour montrer l'alerte « hors délai ».
        $late = Order::whereNotNull('received_at')->whereDoesntHave('items.review')->whereBetween('delivered_at', [now()->subDays(12), now()->subDays(5)])->orderBy('id')->first();
        $late?->forceFill(['received_at' => null, 'received_automatically' => false])->save();
        $closed = $closed->reject(fn (Order $o) => $o->is($late));

        foreach ($open->push(...array_filter([$late]))->concat($closed)->unique('id') as $order) {
            if ($order->dispute()->exists()) {
                continue;
            }
            $isOpen = $order->received_at === null;
            $reason = $order->status === OrderStatus::Shipped ? DisputeReason::NotReceived : $this->pick([DisputeReason::Incomplete, DisputeReason::Incomplete, DisputeReason::NotAsDescribed, DisputeReason::Damaged, DisputeReason::Other, DisputeReason::Counterfeit]);
            $at = $order->is($late) ? $order->delivered_at->copy()->addHours(20) : ($isOpen ? max(now()->subHours(mt_rand(2, 90)), ($order->delivered_at ?? $order->shipped_at)->copy()->addMinutes(20)) : $order->delivered_at->copy()->addHours(mt_rand(1, 30)));
            $answered = ! $isOpen || mt_rand(0, 1) === 1;
            $decision = $isOpen ? null : $this->pick([DisputeDecision::PartialRefund, DisputeDecision::PartialRefund, DisputeDecision::FullRefund, DisputeDecision::ReturnAndRefund, DisputeDecision::Rejected, DisputeDecision::Rejected]);
            $resolved = $isOpen ? null : $at->copy()->addHours(mt_rand(14, 80));
            $dispute = new Dispute([
                'reference' => 'LIT-'.$at->format('ymd').'-'.$this->code(4), 'order_id' => $order->id, 'buyer_id' => $order->buyer_id, 'shop_id' => $order->shop_id, 'reason' => $reason,
                'status' => $isOpen ? ($answered ? DisputeStatus::Mediation : DisputeStatus::AwaitingSupplier) : DisputeStatus::Resolved,
                'deadline_at' => $at->copy()->addHours(72), 'decision' => $decision,
                'refund_amount' => match ($decision) {
                    DisputeDecision::PartialRefund => (int) round($order->total * mt_rand(10, 40) / 100),
                    DisputeDecision::FullRefund, DisputeDecision::ReturnAndRefund => $order->total,
                    default => 0,
                },
                'decided_by' => $isOpen ? null : $admin->id, 'resolved_at' => $resolved,
                'refunded_at' => $decision && $decision !== DisputeDecision::Rejected && mt_rand(1, 10) > 2 ? $resolved->copy()->addHours(5) : null,
            ]);
            $dispute->forceFill(['created_at' => $at])->save();

            [$claim, $answer] = $texts[$reason->value];
            $lines = [[$order->buyer_id, Role::Buyer, $claim, $at]];
            if ($answered) {
                $lines[] = [$order->shop->user_id, Role::Supplier, $answer, $at->copy()->addHours(mt_rand(1, 10))];
            }
            if ($decision) {
                $lines[] = [$admin->id, Role::Admin, "Décision : {$decision->label()}.\nAprès étude des éléments fournis par les deux parties.", $resolved];
                $order->forceFill(['received_at' => $resolved, 'received_automatically' => false])->save();
            }
            foreach ($lines as [$userId, $role, $body, $when]) {
                $dispute->messages()->make(['user_id' => $userId, 'author_role' => $role->value, 'body' => $body])->forceFill(['created_at' => min($when, now())])->save();
            }
        }
    }

    private function quoteRequests(Collection $buyers): void
    {
        $products = Product::where('status', ProductStatus::Published)->with('offers.shop')->whereHas('offers')->get()->all();
        $details = ['Livraison en une seule fois.', 'Logo à broder, je peux envoyer le modèle.', 'Couleurs assorties si possible.', 'Merci d\'indiquer le délai.', null];
        foreach ($this->sample($products, 60) as $i => $product) {
            $offers = $product->offers->filter(fn (Offer $o) => $o->shop->isApproved());
            if ($offers->isEmpty()) {
                continue;
            }
            $base = $offers->min('price');
            $quantity = max(10, $offers->min('min_quantity') * $this->pick([10, 20, 30, 50]));
            $open = $i < 18;
            $at = $open ? now()->subHours(mt_rand(1, 130)) : now()->subDays(mt_rand(9, 150));
            $awarded = ! $open && $i % 3 !== 0;
            $request = new QuoteRequest([
                'reference' => 'DR-'.$at->format('ymd').'-'.$this->code(4), 'buyer_id' => $this->pick($buyers->all())->id, 'category_id' => $product->category_id, 'product_id' => $product->id,
                'title' => number_format($quantity, 0, ',', ' ').' × '.Str::lcfirst($product->name), 'details' => $this->pick($details), 'quantity' => $quantity, 'unit' => $product->unit,
                'target_price' => mt_rand(0, 1) ? (int) (round($base * 0.85 / 50) * 50) : null, 'delivery_city' => $this->pick(self::CITIES),
                'status' => $awarded ? QuoteRequestStatus::Awarded : QuoteRequestStatus::Open, 'expires_at' => $at->copy()->addDays(QuoteRequest::OPEN_DAYS),
            ]);
            $request->forceFill(['created_at' => $at])->save();

            foreach ($offers->take($open ? mt_rand(0, 3) : 3)->values() as $n => $offer) {
                Quote::create([
                    'reference' => 'DV-'.$at->format('ymd').'-'.$this->code(4), 'quote_request_id' => $request->id, 'shop_id' => $offer->shop_id,
                    'unit_price' => max(50, (int) (round($offer->price * mt_rand(80, 93) / 100 / 50) * 50)), 'quantity' => $quantity, 'delivery_days' => mt_rand(1, 6),
                    'valid_until' => $at->copy()->addDays(mt_rand(7, 14))->toDateString(), 'message' => $this->pick(['Stock disponible immédiatement.', 'Prix valable pour la quantité complète.', 'Échantillon possible avant la commande.', null]),
                    'status' => $awarded ? ($n === 0 ? QuoteStatus::Accepted : QuoteStatus::Declined) : QuoteStatus::Sent,
                ]);
            }
        }
    }

    private function conversations(): void
    {
        $dialogues = [
            ['Bonjour, ce modèle est-il disponible en plusieurs tailles ?', 'Bonjour, oui, toutes les tailles indiquées sont en stock.', 'Parfait, je passe commande.'],
            ['Bonjour, pouvez-vous livrer avant vendredi ?', 'Bonjour, si vous commandez aujourd\'hui, oui.'],
            ['Je peux mélanger les couleurs dans un même carton ?', 'Oui, à partir de deux cartons.', 'Très bien, merci.'],
            ['Quand arrive le prochain lot ?', 'Dans dix jours environ.'],
            ['Bonjour, la commande est-elle partie ?', 'Oui, elle a été remise au transporteur ce matin.', 'Merci pour votre réactivité.'],
        ];
        $orders = Order::with('shop')->where('checkout_reference', 'like', 'PAN-DEMO-%')->latest('created_at')->get()->unique(fn (Order $o) => "{$o->buyer_id}-{$o->shop_id}")->take(130);
        foreach ($orders as $order) {
            $conversation = Conversation::firstOrCreate(['buyer_id' => $order->buyer_id, 'shop_id' => $order->shop_id]);
            $lines = $this->pick($dialogues);
            $at = min($order->created_at->copy()->addMinutes(mt_rand(10, 600)), now()->subHours(3));
            $unread = mt_rand(1, 100) <= 25;
            foreach ($lines as $i => $body) {
                $at = min($at->copy()->addMinutes(mt_rand(3, 90)), now());
                $conversation->messages()->make([
                    'sender_id' => $i % 2 === 0 ? $order->buyer_id : $order->shop->user_id, 'body' => $body, 'order_id' => $i === 0 ? $order->id : null,
                    'read_at' => $unread && $i === count($lines) - 1 ? null : $at,
                ])->forceFill(['created_at' => $at])->save();
            }
            $conversation->update(['last_message_at' => $at]);
        }
    }

    private function pick(array $values): mixed
    {
        return $values[mt_rand(0, count($values) - 1)];
    }

    /** Tire $count éléments différents, dans un ordre reproductible. */
    private function sample(array $values, int $count): array
    {
        for ($i = count($values) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$values[$i], $values[$j]] = [$values[$j], $values[$i]];
        }

        return array_slice($values, 0, $count);
    }

    private function code(int $length): string
    {
        return implode('', array_map(fn () => $this->pick(str_split('ABCDEFGHJKLMNPQRSTUVWXYZ23456789')), range(1, $length)));
    }
}
