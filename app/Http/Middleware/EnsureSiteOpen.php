<?php

namespace App\Http\Middleware;

use App\Support\SiteSettings;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Site fermé par le super administrateur (« site en pause ») : le public voit une page
 * d'attente, l'équipe d'administration continue de travailler et peut se connecter.
 * Les notifications de l'agrégateur de paiement passent toujours.
 */
class EnsureSiteOpen
{
    private const ALWAYS_OPEN = ['connexion', 'deconnexion', 'mot-de-passe/*', 'paiement/notification/*', 'paiement/*/retour'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! SiteSettings::maintenance() || $request->user()?->isAdmin() || $request->is(...self::ALWAYS_OPEN)) {
            return $next($request);
        }

        return Inertia::render('Maintenance', [
            'message' => SiteSettings::maintenanceMessage(),
        ])->toResponse($request)->setStatusCode(503)->header('Retry-After', '600');
    }
}
