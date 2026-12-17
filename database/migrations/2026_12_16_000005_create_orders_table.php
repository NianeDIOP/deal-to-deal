<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Une commande = un acheteur + un fournisseur. Un panier avec plusieurs
        // fournisseurs donne plusieurs commandes, liées par "checkout_reference".
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('checkout_reference')->index();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('shop_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('en_attente')->index();
            $table->string('payment_method', 20);
            $table->string('payment_status', 20)->default('en_attente');
            $table->unsignedBigInteger('subtotal');
            $table->unsignedInteger('delivery_fee')->default(0);
            $table->unsignedBigInteger('total');
            $table->string('delivery_name');
            $table->string('delivery_phone', 30);
            $table->string('delivery_city', 100);
            $table->string('delivery_address');
            $table->text('note')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('offer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');
            $table->string('unit', 30);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('line_total');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
