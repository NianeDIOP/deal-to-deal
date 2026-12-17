<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Demande de devis : le commerçant décrit son besoin, les fournisseurs répondent.
        Schema::create('quote_requests', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('details')->nullable();
            $table->unsignedInteger('quantity');
            $table->string('unit', 30)->default('pièce');
            $table->unsignedInteger('target_price')->nullable();   // budget par unité, en FCFA
            $table->string('delivery_city', 100);
            $table->date('needed_by')->nullable();
            $table->string('status', 20)->default('ouverte')->index();
            // Gratuit au lancement ; montant activable plus tard (config marketplace.quote_request_fee).
            $table->unsignedInteger('fee_amount')->default(0);
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });

        // Devis d'un fournisseur en réponse à une demande : un seul par fournisseur et par demande.
        Schema::create('quotes', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('quote_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedTinyInteger('delivery_days')->default(2);
            $table->date('valid_until');
            $table->text('message')->nullable();
            $table->string('status', 20)->default('envoye')->index();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['quote_request_id', 'shop_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('quote_requests');
    }
};
