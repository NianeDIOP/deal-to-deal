<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Promotion simple d'un fournisseur : une remise en % sur tous ses paliers, jusqu'à une date.
        Schema::table('offers', function (Blueprint $table) {
            $table->unsignedTinyInteger('promo_percent')->nullable()->after('price');
            $table->timestamp('promo_ends_at')->nullable()->after('promo_percent')->index();
        });
    }

    public function down(): void
    {
        Schema::table('offers', function (Blueprint $table) {
            $table->dropIndex(['promo_ends_at']);
            $table->dropColumn(['promo_percent', 'promo_ends_at']);
        });
    }
};
