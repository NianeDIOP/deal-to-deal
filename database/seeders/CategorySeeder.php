<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            ['Vêtements', 'tshirt', [
                ['Mode homme', 'tshirt'],
                ['Mode femme', 'dress'],
                ['Tissus et wax', 'fabric'],
                ['Uniformes et tenues de travail', 'tshirt'],
            ]],
            ['Chaussures', 'shoe', [
                ['Chaussures homme', 'shoe'],
                ['Chaussures femme', 'sandal'],
                ['Sandales et claquettes', 'sandal'],
                ['Chaussures enfant', 'shoe'],
            ]],
            ['Électronique', 'phone', [
                ['Téléphones', 'phone'],
                ['Accessoires téléphone', 'battery'],
                ['Audio', 'headphones'],
                ['Électroménager', 'blender'],
            ]],
        ];

        foreach ($tree as $position => [$name, $icon, $children]) {
            $parent = Category::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'icon' => $icon, 'position' => $position]
            );

            foreach ($children as $childPosition => [$childName, $childIcon]) {
                Category::updateOrCreate(
                    ['slug' => Str::slug($childName)],
                    ['name' => $childName, 'icon' => $childIcon, 'position' => $childPosition, 'parent_id' => $parent->id]
                );
            }
        }
    }
}
