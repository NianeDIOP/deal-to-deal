<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Activity;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/**
 * « Continuer avec Google » : connexion d'un compte existant (même adresse e-mail),
 * ou début d'inscription avec le nom et l'adresse e-mail déjà confirmés par Google.
 */
class GoogleController extends Controller
{
    public const SESSION = 'google_signup';

    public function redirect(Request $request): SymfonyRedirect|RedirectResponse
    {
        if (! SiteSettings::googleReady()) {
            return redirect()->route('login')->with('error', 'La connexion avec Google n\'est pas disponible pour le moment.');
        }
        $request->session()->put('google_intent', $request->query('profil') === 'fournisseur' ? 'fournisseur' : 'acheteur');

        return $this->driver()->scopes(['openid', 'email', 'profile'])->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! SiteSettings::googleReady()) {
            return redirect()->route('login');
        }
        if ($request->filled('error')) {
            return redirect()->route('login')->with('error', 'Connexion avec Google annulée.');
        }
        try {
            $google = $this->driver()->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->with('error', 'La connexion avec Google a échoué. Réessayez, ou utilisez votre mot de passe.');
        }

        $email = Str::lower((string) $google->getEmail());
        // Seule une adresse confirmée par Google peut ouvrir un compte existant.
        if ($email === '' || ($google->user['email_verified'] ?? $google->user['verified_email'] ?? false) !== true) {
            return redirect()->route('login')->with('error', 'Google n\'a pas confirmé cette adresse e-mail. Utilisez votre mot de passe.');
        }

        $user = User::where('google_id', $google->getId())->first() ?? User::where('email', $email)->first();
        if ($user) {
            if (! $user->is_active) {
                return redirect()->route('login')->with('error', 'Ce compte est suspendu. Contactez l\'équipe DEAL TO DEAL.');
            }
            $user->forceFill([
                'google_id' => $user->google_id ?: $google->getId(),
                'email_verified_at' => $user->email_verified_at ?: now(),
            ])->save();
            Auth::login($user, true);
            $request->session()->regenerate();
            if (! $user->isBuyer()) {
                Activity::log('connexion', $user->name.' ('.$user->role->label().') s\'est connecté avec Google');
            }

            return redirect()->intended(route($user->role->homeRoute()));
        }

        // Pas encore de compte : l'inscription reprend le nom et l'adresse donnés par Google.
        $request->session()->put(self::SESSION, ['id' => $google->getId(), 'email' => $email, 'name' => (string) $google->getName()]);

        return redirect()->route('register', ['role' => $request->session()->pull('google_intent', 'acheteur')])
            ->with('success', 'Adresse Google confirmée. Il ne reste que quelques informations pour créer votre compte.');
    }

    private function driver()
    {
        config(['services.google' => [
            'client_id' => SiteSettings::google('client_id'),
            'client_secret' => SiteSettings::google('client_secret'),
            'redirect' => SiteSettings::googleRedirect(),
        ]]);

        return Socialite::driver('google');
    }
}
