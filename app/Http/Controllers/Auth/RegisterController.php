<?php

namespace App\Http\Controllers\Auth;

use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use App\Support\Notify;
use App\Support\Phone;
use App\Support\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    public function create(Request $request): Response
    {
        $google = $request->session()->get(GoogleController::SESSION);

        return Inertia::render('Auth/Register', [
            'defaultRole' => $request->query('role') === 'fournisseur' ? 'fournisseur' : 'acheteur',
            // Inscription commencée avec Google : nom et adresse déjà connus, pas de mot de passe à choisir.
            'google' => $google ? ['name' => $google['name'], 'email' => $google['email']] : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $google = $request->session()->get(GoogleController::SESSION);
        if ($google) {
            // L'adresse vient de Google, elle ne se change pas ici.
            $request->merge(['email' => $google['email']]);
        }
        $data = $request->validate([
            'role' => ['required', Rule::in([Role::Buyer->value, Role::Supplier->value]), function (string $attribute, mixed $value, \Closure $fail) {
                // Inscriptions fermées par le super administrateur pour ce profil.
                if (! SiteSettings::signupOpen((string) $value)) {
                    $fail($value === Role::Supplier->value
                        ? 'Les inscriptions des fournisseurs sont fermées pour le moment.'
                        : 'Les inscriptions des acheteurs sont fermées pour le moment.');
                }
            }],
            'name' => ['required', 'string', 'max:255'],
            'company_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail) {
                $phone = Phone::normalize($value);
                if ($phone === null) {
                    $fail('Indiquez un numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.');
                } elseif (User::where('login_phone', $phone)->exists()) {
                    $fail('Ce numéro a déjà un compte. Connectez-vous, ou utilisez « Mot de passe oublié ».');
                }
            }],
            'city' => ['required', 'string', 'max:100'],
            'password' => $google ? ['nullable'] : ['required', 'confirmed', Password::min(8)],
            // Accord pour le suivi par WhatsApp ou SMS (demandé par WhatsApp avant tout envoi).
            'mobile_alerts' => ['boolean'],
        ], [], [
            'name' => 'nom complet',
            'company_name' => $request->input('role') === 'fournisseur' ? 'nom de l\'entreprise' : 'nom de la boutique',
            'phone' => 'téléphone',
            'city' => 'ville',
            'password' => 'mot de passe',
        ]);

        // Numéro enregistré sous une forme lisible : 77 123 45 67.
        $data['phone'] = Phone::format(Phone::normalize($data['phone']));
        $data['mobile_alerts'] = $request->boolean('mobile_alerts', true);

        if ($google) {
            // Connexion par Google (ou par code) : un mot de passe au hasard, à changer avec « Mot de passe oublié ».
            $data['password'] = Str::random(40);
        }
        $user = DB::transaction(function () use ($data, $google) {
            $user = User::create($data);
            if ($google) {
                $user->forceFill(['google_id' => $google['id'], 'email_verified_at' => now()])->save();
            }

            if ($user->isSupplier()) {
                $slug = Str::slug($data['company_name']) ?: 'boutique';
                Shop::create([
                    'user_id' => $user->id,
                    'name' => $data['company_name'],
                    'slug' => Shop::where('slug', $slug)->exists() ? $slug.'-'.$user->id : $slug,
                    'city' => $data['city'],
                    'phone' => $data['phone'],
                    'status' => ShopStatus::Pending,
                ]);
            }

            return $user;
        });

        $request->session()->forget(GoogleController::SESSION);
        Notify::welcome($user);
        if (! $user->email_verified_at) {
            Notify::verifyEmail($user);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->role->homeRoute())
            ->with('success', $user->isSupplier()
                ? 'Compte créé. Votre boutique sera visible dès sa validation par notre équipe.'
                : 'Bienvenue sur DEAL TO DEAL !');
    }
}
