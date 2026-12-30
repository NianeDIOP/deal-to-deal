<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SettingChange;
use App\Support\Notify;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Référencement : textes vus dans Google, indexation, vérification Search Console et Bing. */
class SeoSettingController extends Controller
{
    public function edit(): Response
    {
        $products = Product::visible();

        return Inertia::render('Admin/Settings/Seo', [
            'seo' => [
                'title' => Setting::value('seo.title') ?? '',
                'description' => Setting::value('seo.description') ?? '',
                'indexing' => Seo::indexing(),
                'google' => Seo::google() ?? '',
                'bing' => Seo::bing() ?? '',
            ],
            'defaults' => ['title' => Seo::title(), 'description' => Seo::description()],
            // Points vérifiés par le site lui-même.
            'checks' => [
                ['label' => 'Adresse sécurisée (https)', 'ok' => str_starts_with(config('app.url'), 'https://'), 'help' => 'APP_URL du fichier .env doit commencer par https://.'],
                ['label' => 'Moteurs de recherche autorisés', 'ok' => Seo::indexing(), 'help' => 'Ouvrez l\'indexation ci-dessous.'],
                ['label' => 'Plan du site (sitemap.xml)', 'ok' => true, 'help' => (clone $products)->count().' produits, '.Category::active()->count().' catégories.'],
                ['label' => 'Vérification Google Search Console', 'ok' => (bool) Seo::google(), 'help' => 'Collez le code de vérification fourni par Google.'],
                ['label' => 'Produits avec photo', 'ok' => ($count = (clone $products)->count()) === 0 || (clone $products)->whereNotNull('image_path')->count() === $count, 'help' => (clone $products)->whereNull('image_path')->count().' produit(s) visibles sans photo : Google et WhatsApp affichent alors l\'icône du site.'],
                ['label' => 'Produits avec description', 'ok' => (clone $products)->where(fn ($q) => $q->whereNull('description')->orWhere('description', ''))->doesntExist(), 'help' => (clone $products)->where(fn ($q) => $q->whereNull('description')->orWhere('description', ''))->count().' produit(s) sans description.'],
            ],
            'links' => [
                'site' => url('/'),
                'sitemap' => url('/sitemap.xml'),
                'robots' => url('/robots.txt'),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'title' => ['nullable', 'string', 'max:70'],
            'description' => ['nullable', 'string', 'max:160'],
            'indexing' => ['boolean'],
            'google' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'bing' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9_\-]+$/'],
        ], ['regex' => 'Collez seulement le code (la valeur de « content »), sans la balise.'],
            ['current_password' => 'mot de passe', 'title' => 'titre', 'google' => 'code Google', 'bing' => 'code Bing']);

        $clean = fn ($v) => ($v = trim((string) $v)) === '' ? null : $v;
        $values = [
            'seo.title' => $clean($data['title'] ?? null),
            'seo.description' => $clean($data['description'] ?? null),
            'seo.indexing' => ! empty($data['indexing']) ? '1' : '0',
            'seo.google' => $clean($data['google'] ?? null),
            'seo.bing' => $clean($data['bing'] ?? null),
        ];
        $labels = ['seo.title' => 'Titre', 'seo.description' => 'Description', 'seo.indexing' => 'Indexation', 'seo.google' => 'Code Google', 'seo.bing' => 'Code Bing'];
        $changes = [];
        foreach ($values as $key => $value) {
            $before = $key === 'seo.indexing' ? (Seo::indexing() ? '1' : '0') : Setting::value($key);
            if ((string) $before !== (string) $value) {
                $changes[] = 'Référencement · '.$labels[$key].' : '.match ($key) {
                    'seo.indexing' => $value === '1' ? 'ouverte' : 'coupée',
                    default => $value ?? 'par défaut',
                };
            }
        }
        if (! $changes) {
            return back()->with('success', 'Aucun changement.');
        }
        DB::transaction(function () use ($request, $values, $changes) {
            Setting::put($values);
            foreach ($changes as $summary) {
                SettingChange::create(['user_id' => $request->user()->id, 'summary' => $summary, 'ip' => $request->ip()]);
            }
        });
        Notify::siteSettingsChanged($request->user(), 'Référencement modifié', $changes, '/admin/referencement');

        return back()->with('success', 'Référencement enregistré.');
    }
}
