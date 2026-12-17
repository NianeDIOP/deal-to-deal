<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // « Livrée » est dit par le fournisseur ; « reçue » est confirmé par l'acheteur,
        // ou automatiquement 48 h après la livraison s'il ne signale rien.
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('received_at')->nullable()->after('delivered_at');
            $table->boolean('received_automatically')->default(false)->after('received_at');
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 30);
            $table->string('status', 30)->default('attente_fournisseur')->index();
            $table->timestamp('deadline_at');
            $table->string('decision', 30)->nullable();
            $table->unsignedBigInteger('refund_amount')->default(0);
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            // Le remboursement est fait à la main tant que le paiement en ligne n'est pas branché.
            $table->timestamp('refunded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('dispute_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('author_role', 20); // acheteur, fournisseur ou admin
            $table->text('body');
            $table->json('photos')->nullable(); // chemins sur le disque privé
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dispute_messages');
        Schema::dropIfExists('disputes');
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['received_at', 'received_automatically']));
    }
};
