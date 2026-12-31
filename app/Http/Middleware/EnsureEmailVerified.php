<?php

namespace App\Http\Middleware;

use App\Support\Features;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Quand le super administrateur exige la vérification de l'e-mail (centre de contrôle),
 * un compte non confirmé ne peut pas utiliser son espace : il est renvoyé vers la page
 * « Confirmez votre adresse ». L'équipe n'est jamais bloquée, le site public reste ouvert.
 */
class EnsureEmailVerified
{
    private const ALLOWED = ['verification.notice', 'verification.send', 'verification.verify', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && ! $user->email_verified_at && ! $user->isAdmin()
            && ! in_array($request->route()?->getName(), self::ALLOWED, true)
            && in_array('auth', $request->route()?->gatherMiddleware() ?? [], true)
            && Features::on('email_verification')) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}
