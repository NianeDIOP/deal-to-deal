<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Activity;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], ['login.required' => 'Indiquez votre numéro de téléphone ou votre e-mail.']);

        // Numéro de téléphone (77 123 45 67, +221…) ou adresse e-mail.
        $login = trim($data['login']);
        if (Phone::looksLikePhone($login)) {
            $phone = Phone::normalize($login);
            if ($phone === null) {
                throw ValidationException::withMessages(['login' => 'Ce numéro n\'est pas valide. Écrivez vos 9 chiffres, par exemple 77 123 45 67.']);
            }
            $credentials = ['login_phone' => $phone];
        } else {
            $credentials = ['email' => Str::lower($login)];
        }

        $key = implode('|', [...array_values($credentials), $request->ip()]);
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'login' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.',
            ]);
        }

        if (! Auth::attempt($credentials + ['password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            RateLimiter::hit($key);
            // Identifiant à moitié masqué : le journal montre les essais sans exposer le compte.
            $who = $credentials['login_phone'] ?? $credentials['email'];
            Activity::log('connexion', 'Connexion refusée pour '.Str::mask($who, '•', 2, max(1, strlen($who) - 5)), null);
            throw ValidationException::withMessages([
                'login' => isset($credentials['login_phone']) ? 'Numéro ou mot de passe incorrect.' : 'Adresse e-mail ou mot de passe incorrect.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        // Connexions de l'équipe et des fournisseurs (les acheteurs sont trop nombreux pour le journal).
        if (! $request->user()->isBuyer()) {
            Activity::log('connexion', $request->user()->name.' ('.$request->user()->role->label().') s\'est connecté');
        }

        return redirect()->intended(route($request->user()->role->homeRoute()));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
