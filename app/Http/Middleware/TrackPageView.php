<?php

namespace App\Http\Middleware;

use App\Support\Features;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Compte les pages vues de la partie publique et des espaces acheteur et fournisseur.
 * Ni cookie ni adresse IP gardée : le visiteur n'est reconnu que le jour même,
 * par une empreinte illisible (adresse + navigateur + date + clé du site).
 */
class TrackPageView
{
    private const SKIP = ['admin', 'admin/*', 'installation/*', 'paiement/*', 'emails-test*', 'alertes-email/*', 'litiges/photos/*', 'sitemap.xml', 'robots.txt', 'up'];

    private const BOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget|python|headless|lighthouse|pagespeed|monitor/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($this->counts($request, $response)) {
                $ua = (string) $request->userAgent();
                $referrer = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);
                DB::table('page_views')->insert([
                    'day' => now()->toDateString(),
                    'path' => Str::limit('/'.ltrim($request->path(), '/'), 180, ''),
                    'search' => ($q = trim((string) $request->query('q'))) !== '' ? Str::limit(Str::lower($q), 90, '') : null,
                    'device' => match (true) {
                        (bool) preg_match('/ipad|tablet|kindle|silk|(android(?!.*mobile))/i', $ua) => 'tablette',
                        (bool) preg_match('/mobi|iphone|ipod|android|opera mini|blackberry/i', $ua) => 'mobile',
                        default => 'ordinateur',
                    },
                    'referrer' => $referrer && $referrer !== $request->getHost() ? Str::limit(preg_replace('/^www\./', '', $referrer), 90, '') : null,
                    'visitor' => substr(hash('sha256', $request->ip().'|'.$ua.'|'.now()->toDateString().'|'.config('app.key')), 0, 16),
                ]);
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $response;
    }

    private function counts(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && ! $request->is(...self::SKIP)
            && ! $request->user()?->isAdmin()
            // Préchargement au survol et rechargements partiels : ce ne sont pas des visites.
            && $request->headers->get('Purpose') !== 'prefetch'
            && ! $request->headers->has('X-Inertia-Partial-Data')
            && ! preg_match(self::BOTS, (string) $request->userAgent())
            && ((bool) $request->header('X-Inertia') || str_contains((string) $response->headers->get('Content-Type'), 'text/html'))
            && Features::on('visit_stats');
    }
}
