<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Données de démonstration : catégories, comptes, boutiques, produits et commandes.
     * Lancer avec : php artisan migrate:fresh --seed
     */
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            DemoSeeder::class,
        ]);
    }
}
