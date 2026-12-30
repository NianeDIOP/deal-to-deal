<?php

namespace App\Http\Middleware;

use App\Support\Features;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Page d'une fonctionnalité coupée par le super administrateur : retour à l'accueil, avec un message. */
class EnsureFeature
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        if (Features::on($feature)) {
            return $next($request);
        }
        $message = Features::LIST[$feature][0].' : cette fonction est fermée pour le moment.';
        if ($request->isMethod('GET') && ! $request->user()?->isAdmin()) {
            return redirect('/')->with('error', $message);
        }
        if ($request->isMethod('GET')) {
            return redirect('/admin')->with('error', $message);
        }

        return back()->with('error', $message);
    }
}
