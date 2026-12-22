<?php

use App\Support\Phone;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Connexion par numéro de téléphone : chaque compte garde son numéro sous une forme unique
 * (9 chiffres), propre à lui seul. Le champ « phone » reste tel que la personne l'a écrit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('login_phone', 9)->nullable()->unique()->after('phone');
        });

        // Comptes existants. Un numéro déjà pris reste au compte le plus ancien ;
        // l'autre se connecte avec son e-mail.
        $taken = [];
        DB::table('users')->orderBy('id')->select(['id', 'phone'])->each(function ($user) use (&$taken) {
            $phone = Phone::normalize($user->phone);
            if ($phone !== null && ! isset($taken[$phone])) {
                $taken[$phone] = true;
                DB::table('users')->where('id', $user->id)->update(['login_phone' => $phone]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['login_phone']);
            $table->dropColumn('login_phone');
        });
    }
};
