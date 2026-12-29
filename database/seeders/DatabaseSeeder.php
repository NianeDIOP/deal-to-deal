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
        // En ligne : seulement les catégories, jamais les comptes de démonstration (mot de passe « password »).
        if (app()->isProduction()) {
            $this->call(CategorySeeder::class);

            return;
        }

        $this->call([
            CategorySeeder::class,
            DemoSeeder::class,
        ]);
    }
}
