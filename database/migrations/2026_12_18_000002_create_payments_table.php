<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Un paiement = un passage sur la page de l'agrégateur. Il peut régler
        // plusieurs commandes (un panier avec plusieurs fournisseurs).
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->string('provider', 20);
            $table->string('mode', 10);
            $table->unsignedBigInteger('amount');
            $table->string('status', 20)->default('en_attente')->index();
            $table->string('provider_token', 191)->nullable()->index();
            $table->text('checkout_url')->nullable();
            $table->string('problem', 500)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('payment_id')->nullable()->after('payment_status')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payment_id');
        });
        Schema::dropIfExists('payments');
    }
};
