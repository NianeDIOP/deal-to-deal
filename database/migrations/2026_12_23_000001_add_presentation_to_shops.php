<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Présentation de la boutique par le fournisseur : son logo et le quartier ou le marché
 * où il se trouve (montré aux acheteurs, sans adresse précise).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->string('logo_path')->nullable()->after('description');
            $table->string('area', 100)->nullable()->after('city');
        });
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $table) => $table->dropColumn(['logo_path', 'area']));
    }
};
