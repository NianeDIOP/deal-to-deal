<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Activity;
use App\Support\LoginCode;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Connexion par code à usage unique (sans mot de passe).
 * La réponse est la même que le compte existe ou non : personne ne peut
 * vérifier par ici qu'un numéro ou une adresse a un compte.
 */
class LoginCodeController extends Controller
{
    private const SESSION = 'login_code';

    public function create(Request $request): Response|RedirectResponse
    {
        if (! LoginCode::available()) {
            return redirect()->route('login')->with('error', 'La connexion par code n\'est pas disponible pour le moment. Utilisez votre mot de passe.');
        }
        $pending = $request->session()->get(self::SESSION);

        return Inertia::render('Auth/LoginCode', [
            'channels' => LoginCode::channels(),
            'step' => $pending ? 'code' : 'login',
            'sentTo' => $pending['label'] ?? null,
            'login' => $pending['login'] ?? null,
            'minutes' => LoginCode::MINUTES,
            // Seulement en local, pour essayer sans WhatsApp ni e-mail réels.
            'devCode' => app()->environment('local') ? $request->session()->get('login_code_dev') : null,
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        abort_unless(LoginCode::available(), 404);
        $data = $request->validate(['login' => ['required', 'string', 'max:255']],
            ['login.required' => 'Indiquez votre numéro de téléphone ou votre e-mail.']);

        $login = trim($data['login']);
        if (Phone::looksLikePhone($login)) {
            $phone = Phone::normalize($login);
            if ($phone === null) {
                throw ValidationException::withMessages(['login' => 'Ce numéro n\'est pas valide. Écrivez vos 9 chiffres, par exemple 77 123 45 67.']);
            }
            if (! in_array('phone', LoginCode::channels(), true)) {
                throw ValidationException::withMessages(['login' => 'L\'envoi par WhatsApp ou SMS n\'est pas encore branché : indiquez votre adresse e-mail.']);
            }
            [$via, $user, $label] = ['phone', User::where('login_phone', $phone)->first(), 'le '.Phone::format($phone).' (WhatsApp ou SMS)'];
        } else {
            if (! in_array('email', LoginCode::channels(), true)) {
                throw ValidationException::withMessages(['login' => 'L\'envoi par e-mail n\'est pas encore branché : indiquez votre numéro de téléphone.']);
            }
            $email = Str::lower($login);
            [$via, $user, $label] = ['email', User::where('email', $email)->first(), $email];
        }

        // Un code par minute et 5 par heure, par identifiant et par adresse IP.
        foreach ([[$via.'|'.$login, 1, 60], [$via.'|'.$login.'|h', 5, 3600], ['ip|'.$request->ip(), 10, 3600]] as [$key, $max, $decay]) {
            $key = 'login-code-send:'.$key;
            if (RateLimiter::tooManyAttempts($key, $max)) {
                throw ValidationException::withMessages(['login' => 'Un code vient déjà d\'être envoyé. Réessayez dans '.RateLimiter::availableIn($key).' secondes.']);
            }
            RateLimiter::hit($key, $decay);
        }

        $request->session()->forget('login_code_dev');
        if ($user?->is_active) {
            $code = LoginCode::send($user, $via);
            if (app()->environment('local')) {
                $request->session()->put('login_code_dev', $code);
            }
        }
        $request->session()->put(self::SESSION, ['user_id' => $user?->is_active ? $user->id : null, 'via' => $via, 'login' => $login, 'label' => $label]);

        return redirect()->route('login.code');
    }

    public function verify(Request $request): RedirectResponse
    {
        $pending = $request->session()->get(self::SESSION);
        if (! $pending) {
            return redirect()->route('login.code');
        }
        $data = $request->validate(['code' => ['required', 'string']], ['code.required' => 'Tapez le code reçu.']);
        $code = preg_replace('/\D/', '', $data['code']);

        $user = $pending['user_id'] ? User::where('is_active', true)->find($pending['user_id']) : null;
        $result = $user && strlen($code) === 6 ? LoginCode::check($user, $code) : 'wrong';
        if ($result === 'expired') {
            $request->session()->forget([self::SESSION, 'login_code_dev']);

            return redirect()->route('login.code')->with('error', 'Ce code n\'est plus valable. Demandez-en un nouveau.');
        }
        if ($result !== 'ok') {
            Activity::log('connexion', 'Code de connexion refusé pour '.Str::mask($pending['login'], '•', 2, max(1, strlen($pending['login']) - 5)), null);
            throw ValidationException::withMessages(['code' => 'Ce code n\'est pas le bon. Vérifiez le dernier message reçu.']);
        }

        // Code reçu par e-mail : l'adresse est confirmée du même coup.
        if ($pending['via'] === 'email' && ! $user->email_verified_at) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }
        $request->session()->forget([self::SESSION, 'login_code_dev']);
        Auth::login($user, true);
        $request->session()->regenerate();
        if (! $user->isBuyer()) {
            Activity::log('connexion', $user->name.' ('.$user->role->label().') s\'est connecté avec un code');
        }

        return redirect()->intended(route($user->role->homeRoute()));
    }

    /** Recommencer avec un autre numéro ou une autre adresse. */
    public function restart(Request $request): RedirectResponse
    {
        $request->session()->forget([self::SESSION, 'login_code_dev']);

        return redirect()->route('login.code');
    }
}
