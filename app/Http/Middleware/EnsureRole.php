<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limite une route à un ou plusieurs rôles : ->middleware('role:admin') ou 'role:acheteur,admin'.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $allowed = array_map(fn (string $r) => Role::from($r), $roles);

        // Compte suspendu pendant qu'il était connecté : la session est fermée tout de suite.
        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Votre compte est suspendu. Contactez l\'équipe DEAL TO DEAL.');
        }

        if (! $user || ! $user->hasRole(...$allowed)) {
            abort(403, "Cet espace n'est pas accessible avec votre compte.");
        }

        return $next($request);
    }
}
