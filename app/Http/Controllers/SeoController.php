<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shop;
use App\Support\Features;
use App\Support\Seo;
use Illuminate\Http\Response;

/** Fichiers lus par les moteurs de recherche : robots.txt et plan du site. */
class SeoController extends Controller
{
    public function robots(): Response
    {
        $lines = ['User-agent: *'];
        if (Seo::indexing()) {
            foreach (Seo::PRIVATE as $path) {
                $lines[] = "Disallow: {$path}";
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.url('/sitemap.xml');
        } else {
            // Indexation coupée par le super administrateur : aucun moteur ne doit lire le site.
            $lines[] = 'Disallow: /';
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(): Response
    {
        $urls = [[url('/'), null, 'daily'], [url('/catalogue'), null, 'daily']];
        if (Features::on('shops_directory')) {
            $urls[] = [url('/fournisseurs'), null, 'weekly'];
        }
        if (Seo::indexing()) {
            Category::active()->get(['slug', 'updated_at'])
                ->each(function ($c) use (&$urls) { $urls[] = [url('/catalogue?categorie='.$c->slug), $c->updated_at, 'weekly']; });
            Product::visible()->latest('updated_at')->take(5000)->get(['slug', 'updated_at'])
                ->each(function ($p) use (&$urls) { $urls[] = [url('/produits/'.$p->slug), $p->updated_at, 'weekly']; });
            if (Features::on('shops_directory')) {
                Shop::approved()->get(['slug', 'updated_at'])
                    ->each(function ($s) use (&$urls) { $urls[] = [url('/catalogue?fournisseur='.$s->slug), $s->updated_at, 'weekly']; });
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as [$loc, $date, $freq]) {
            $xml .= '  <url><loc>'.e($loc).'</loc>'.($date ? '<lastmod>'.$date->toDateString().'</lastmod>' : '')."<changefreq>{$freq}</changefreq></url>\n";
        }

        return response($xml.'</urlset>'."\n", 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
