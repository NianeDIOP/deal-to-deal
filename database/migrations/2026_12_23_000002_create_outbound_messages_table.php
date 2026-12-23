<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Messages WhatsApp et SMS : chaque envoi est gardé (succès, échec ou simulation)
 * pour suivre ce qui part et ce que cela coûte. Chaque compte peut couper ces messages.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbound_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('channel', 10);   // whatsapp, sms
            $table->string('to', 15);        // 9 chiffres, sans +221
            $table->string('template', 40);
            $table->text('body');
            $table->string('status', 10);    // simule, envoye, echec
            $table->unsignedTinyInteger('segments')->default(1);
            $table->string('provider_id')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();
            $table->index(['created_at', 'channel']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('mobile_alerts')->default(true)->after('email_alerts');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('mobile_alerts'));
        Schema::dropIfExists('outbound_messages');
    }
};
