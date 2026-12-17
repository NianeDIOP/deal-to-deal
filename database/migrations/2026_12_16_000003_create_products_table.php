<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fiche produit commune du catalogue. Plusieurs fournisseurs peuvent
        // proposer le même produit : chacun le fait par une offre (table "offers").
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            // Boutique qui a créé la fiche : elle peut la corriger tant qu'elle n'est pas publiée.
            $table->foreignId('created_by_shop_id')->nullable()->constrained('shops')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('unit', 30)->default('pièce');
            $table->string('image_path')->nullable();
            $table->string('status', 20)->default('en_attente')->index();
            $table->boolean('is_featured')->default(false);
            $table->timestamps();
        });

        // Offre d'un fournisseur sur un produit : prix, minimum, stock et délai propres.
        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('price');           // prix unitaire de base, en FCFA
            $table->unsignedInteger('min_quantity')->default(1);
            $table->unsignedInteger('stock')->default(0);
            $table->unsignedTinyInteger('delivery_days')->default(2);
            $table->string('status', 20)->default('active')->index();
            $table->unsignedInteger('sold_count')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'shop_id']);
        });

        // Prix dégressifs d'une offre : à partir de "min_quantity", le prix unitaire devient "unit_price".
        Schema::create('offer_price_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('offer_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('min_quantity');
            $table->unsignedInteger('unit_price');
            $table->timestamps();
            $table->unique(['offer_id', 'min_quantity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('offer_price_tiers');
        Schema::dropIfExists('offers');
        Schema::dropIfExists('products');
    }
};
