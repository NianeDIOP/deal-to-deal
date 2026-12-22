<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * L'administration au centre des transactions :
 * - l'argent payé à la livraison est encaissé pour DEAL TO DEAL, qui le reverse ensuite au fournisseur ;
 * - chaque intervention de l'équipe sur une commande est gardée dans son historique, avec les notes internes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('cash_collected_at')->nullable()->after('payment_id');
            $table->foreignId('cash_collected_by')->nullable()->after('cash_collected_at')->constrained('users')->nullOnDelete();
            $table->string('cash_reference', 100)->nullable()->after('cash_collected_by');
        });

        Schema::create('order_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // « note » : écrite par l'équipe ; « action » : trace d'une intervention (statut, encaissement).
            $table->string('kind', 20)->default('note');
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_notes');
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cash_collected_by');
            $table->dropColumn(['cash_collected_at', 'cash_reference']);
        });
    }
};
