<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Confirmation de l'adresse e-mail par un lien signé, valable 3 jours. */
class EmailVerificationController extends Controller
{
    /** Page d'attente, quand la vérification est exigée (centre de contrôle). */
    public function notice(Request $request): Response|RedirectResponse
    {
        if ($request->user()->email_verified_at) {
            return redirect()->route($request->user()->role->homeRoute());
        }

        return Inertia::render('Auth/VerifyEmail', ['email' => $request->user()->email]);
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->email_verified_at) {
            return back()->with('success', 'Votre adresse e-mail est déjà confirmée.');
        }
        Notify::verifyEmail($user);

        return back()->with('success', "Un lien de confirmation vient de partir à {$user->email}. Pensez à regarder dans les indésirables.");
    }

    /** Lien de l'e-mail : marche même sans être connecté (autre téléphone, autre navigateur). */
    public function verify(Request $request, User $user, string $hash): RedirectResponse
    {
        abort_unless(hash_equals(sha1($user->email), $hash), 403);
        if (! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        $target = $request->user()?->is($user) ? route($user->role->homeRoute()) : route('login');

        return redirect($target)->with('success', 'Merci, votre adresse e-mail est confirmée.');
    }
}
