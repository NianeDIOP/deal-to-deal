<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Commission selon la catégorie :
 * - une catégorie (ou une sous-catégorie) peut avoir son propre taux ; vide, elle prend celui de sa
 *   catégorie parente, puis le taux général des paramètres de paiement ;
 * - chaque article commandé garde le taux en vigueur au moment de la commande.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->decimal('commission_rate', 6, 4)->nullable()->after('is_active');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('commission_rate', 6, 4)->nullable()->after('line_total');
        });

        // Les articles déjà commandés gardent le taux de leur commande.
        DB::table('order_items')->whereNull('commission_rate')->update([
            'commission_rate' => DB::raw('(SELECT orders.commission_rate FROM orders WHERE orders.id = order_items.order_id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('commission_rate'));
        Schema::table('categories', fn (Blueprint $table) => $table->dropColumn('commission_rate'));
    }
};
