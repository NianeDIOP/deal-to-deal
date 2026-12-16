<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('unit', 30)->default('pièce');
            $table->unsignedInteger('price');           // prix unitaire de base, en FCFA
            $table->unsignedInteger('min_quantity')->default(1);
            $table->unsignedInteger('stock')->default(0);
            $table->string('image_path')->nullable();
            $table->string('status', 20)->default('en_attente')->index();
            $table->boolean('is_featured')->default(false);
            $table->unsignedInteger('sold_count')->default(0);
            $table->timestamps();
        });

        // Prix dégressifs : à partir de "min_quantity" pièces, le prix unitaire devient "unit_price".
        Schema::create('product_price_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('min_quantity');
            $table->unsignedInteger('unit_price');
            $table->timestamps();
            $table->unique(['product_id', 'min_quantity']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_price_tiers');
        Schema::dropIfExists('products');
    }
};
