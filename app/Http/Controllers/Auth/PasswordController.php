<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Mot de passe oublié : demandé avec son numéro ou son e-mail, un lien valable une heure part par e-mail. */
class PasswordController extends Controller
{
    public function request(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['login' => ['required', 'string', 'max:255']], [
            'login.required' => 'Indiquez votre numéro de téléphone ou votre adresse e-mail.',
        ]);
        // Numéro ou e-mail : le lien part toujours à l'adresse e-mail du compte.
        $login = trim($data['login']);
        if (Phone::looksLikePhone($login)) {
            $phone = Phone::normalize($login);
            if ($phone === null) {
                throw ValidationException::withMessages(['login' => 'Ce numéro n\'est pas valide. Écrivez vos 9 chiffres, par exemple 77 123 45 67.']);
            }
            Password::sendResetLink(['login_phone' => $phone]);
        } elseif (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            Password::sendResetLink(['email' => Str::lower($login)]);
        } else {
            throw ValidationException::withMessages(['login' => 'Cette adresse e-mail n\'est pas valide.']);
        }

        // Même réponse que le compte existe ou non : on ne révèle pas qui est inscrit.
        return back()->with('success', 'Si un compte existe, un e-mail vient de partir à son adresse e-mail. Pensez à regarder dans les courriers indésirables.');
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', ['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'password.required' => 'Choisissez un mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'Les deux mots de passe ne sont pas identiques.',
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            // Déconnecte les autres appareils : le mot de passe a peut-être été volé.
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'Ce lien n\'est plus valable. Demandez-en un nouveau.']);
        }

        return redirect()->route('login')->with('success', 'Mot de passe changé. Vous pouvez vous connecter.');
    }
}
