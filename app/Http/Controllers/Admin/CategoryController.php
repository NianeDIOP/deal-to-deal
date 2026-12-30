<?php

namespace App\Http\Controllers\Admin;

use App\Support\Activity;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Commissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Categories', [
            'categories' => Category::roots()
                ->withCount('products')
                ->with(['children' => fn ($q) => $q->withCount('products')])
                ->get(),
            // Commission appliquée à chaque catégorie (propre ou héritée), modifiable dans les paramètres de paiement.
            'commissions' => collect(Commissions::rates())->map(fn (float $rate) => Commissions::percent($rate)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        Category::create($data);
        Activity::log('catalogue', "Catégorie « {$data['name']} » ajoutée");

        return back()->with('success', 'Catégorie ajoutée.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validated($request, $category));
        if ($category->wasChanged('is_active')) {
            Activity::log('catalogue', "Catégorie « {$category->name} » ".($category->is_active ? 'activée' : 'masquée'));
        } elseif ($category->wasChanged()) {
            Activity::log('catalogue', "Catégorie « {$category->name} » modifiée");
        }

        return back()->with('success', 'Catégorie mise à jour.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists() || $category->children()->exists()) {
            return back()->with('error', 'Cette catégorie contient des produits ou des sous-catégories.');
        }
        $category->delete();
        Activity::log('catalogue', "Catégorie « {$category->name} » supprimée");

        return back()->with('success', 'Catégorie supprimée.');
    }

    private function validated(Request $request, ?Category $category = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id'),
                Rule::notIn(array_filter([$category?->id]))],
            'icon' => ['nullable', 'string', 'max:40'],
            'position' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
        ]);
        $data['position'] = $data['position'] ?? 0;

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'categorie';
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
