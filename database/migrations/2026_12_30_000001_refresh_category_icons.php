<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Nouvelles icônes de catégories : seules les catégories qui gardent encore
// l'ancienne icône par défaut sont changées (un choix de l'administration est respecté).
return new class extends Migration
{
    private const CHANGES = [
        'uniformes-et-tenues-de-travail' => ['tshirt', 'uniform'],
        'chaussures-homme' => ['shoe', 'derby'],
        'chaussures-femme' => ['sandal', 'heel'],
        'chaussures-enfant' => ['shoe', 'baby'],
        'sacs-et-accessoires' => ['box', 'bag'],
        'ordinateurs-et-tablettes' => ['phone', 'laptop'],
        'montres' => ['box', 'watch'],
    ];

    public function up(): void
    {
        foreach (self::CHANGES as $slug => [$old, $new]) {
            DB::table('categories')->where('slug', $slug)->where('icon', $old)->update(['icon' => $new]);
        }
    }

    public function down(): void
    {
        foreach (self::CHANGES as $slug => [$old, $new]) {
            DB::table('categories')->where('slug', $slug)->where('icon', $new)->update(['icon' => $old]);
        }
    }
};
