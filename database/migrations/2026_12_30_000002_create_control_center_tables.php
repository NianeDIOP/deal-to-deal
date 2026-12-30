<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Centre de contrôle : journal d'activité, visites du site, boutique officielle. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category', 20)->index();
            $table->string('summary');
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        // Une ligne par page vue. Aucune adresse IP : seulement une empreinte du jour, illisible.
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->date('day')->index();
            $table->string('path', 191);
            $table->string('search', 100)->nullable();
            $table->string('device', 10);
            $table->string('referrer', 100)->nullable();
            $table->char('visitor', 16);
            $table->index(['day', 'path']);
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->boolean('is_official')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('shops', fn (Blueprint $table) => $table->dropColumn('is_official'));
        Schema::dropIfExists('page_views');
        Schema::dropIfExists('activity_logs');
    }
};
