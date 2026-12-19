<?php

use App\Support\PaymentSettings;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Compte Wave, Orange Money ou Free Money sur lequel le fournisseur reçoit ses ventes.
        Schema::table('shops', function (Blueprint $table) {
            $table->string('payout_method', 20)->nullable()->after('rccm');
            $table->string('payout_number', 20)->nullable()->after('payout_method');
            $table->string('payout_name', 120)->nullable()->after('payout_number');
            $table->timestamp('payout_updated_at')->nullable()->after('payout_name');
        });

        // Un reversement = un envoi d'argent fait par l'équipe, qui solde plusieurs commandes.
        // Montant négatif : le fournisseur devait des commissions (paiement à la livraison) et les a réglées.
        Schema::create('payouts', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 30)->unique();
            $table->foreignId('shop_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('orders_count');
            $table->unsignedBigInteger('sales_total');
            $table->unsignedBigInteger('refunds_total');
            $table->unsignedBigInteger('commission_total');
            $table->unsignedBigInteger('collected_by_supplier');
            $table->bigInteger('amount');
            // Compte utilisé, recopié au moment du versement.
            $table->string('method', 20)->nullable();
            $table->string('account_number', 20)->nullable();
            $table->string('account_name', 120)->nullable();
            $table->string('transaction_reference', 100)->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at');
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            // Taux en vigueur au moment de la commande : le changer plus tard ne touche pas les ventes passées.
            $table->decimal('commission_rate', 6, 4)->nullable()->after('total');
            $table->foreignId('payout_id')->nullable()->after('payment_id')->constrained()->nullOnDelete();
            // Chiffres figés au reversement.
            $table->unsignedBigInteger('commission_amount')->nullable()->after('payout_id');
            $table->bigInteger('payout_amount')->nullable()->after('commission_amount');
        });

        DB::table('orders')->whereNull('commission_rate')->update(['commission_rate' => PaymentSettings::commissionRate()]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('payout_id');
            $table->dropColumn(['commission_rate', 'commission_amount', 'payout_amount']);
        });
        Schema::dropIfExists('payouts');
        Schema::table('shops', fn (Blueprint $table) => $table->dropColumn(['payout_method', 'payout_number', 'payout_name', 'payout_updated_at']));
    }
};
