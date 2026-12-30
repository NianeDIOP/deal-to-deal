<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Http\Controllers\Controller;
use App\Models\Shop;
use App\Models\User;
use App\Support\Activity;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $role = $request->input('role');

        $flagged = $request->boolean('signales');

        $users = User::query()
            ->with('shop:id,user_id,name,slug,status,is_official')
            ->withCount('maskedMessages')
            ->when($flagged, fn ($q) => $q->has('maskedMessages')->orderByDesc('masked_messages_count'))
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($request->input('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('company_name', 'like', "%{$term}%")))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $u) => [
                ...$u->only(['id', 'name', 'email', 'phone', 'company_name', 'city', 'is_active', 'masked_messages_count']),
                'role' => $u->role->value,
                'role_label' => $u->role->label(),
                'is_super_admin' => (bool) $u->is_super_admin,
                'shop' => $u->shop ? ['name' => $u->shop->name, 'slug' => $u->shop->slug, 'is_official' => (bool) $u->shop->is_official, 'status' => $u->shop->status->label()] : null,
                'created_at' => $u->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => ['role' => $role, 'q' => $request->input('q'), 'signales' => $flagged],
            'flaggedCount' => User::has('maskedMessages')->count(),
            'roles' => collect(Role::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()]),
            'canCreate' => $request->user()->isSuperAdmin(),
            'activation' => $request->session()->get('activation'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Vous ne pouvez pas désactiver votre propre compte.');
        // Un compte du super administrateur ne se suspend que depuis « Équipe d'administration ».
        abort_if($user->isSuperAdmin() && ! $request->user()->isSuperAdmin(), 403);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $user->update($data);
        if (! $user->is_active) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }
        Activity::log('comptes', "{$user->name} ({$user->role->label()}) : ".($user->is_active ? 'compte réactivé' : 'compte désactivé'));

        return back()->with('success', $data['is_active'] ? 'Compte réactivé.' : 'Compte désactivé.');
    }

    /**
     * Compte ouvert par le super administrateur (acheteur, fournisseur ou membre de l'équipe).
     * Il ne choisit jamais le mot de passe : il reçoit un lien d'activation à transmettre,
     * avec lequel la personne choisit le sien.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'role' => ['required', Rule::enum(Role::class)],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'shop_name' => ['nullable', 'required_if:role,fournisseur', 'string', 'max:100'],
            'shop_ninea' => ['nullable', 'string', 'max:30'],
            'shop_official' => ['boolean'],
            'is_super_admin' => ['boolean'],
        ], ['email.unique' => 'Cette adresse a déjà un compte sur le site.', 'shop_name.required_if' => 'Donnez un nom à la boutique.'],
            ['current_password' => 'mot de passe', 'name' => 'nom', 'phone' => 'téléphone', 'city' => 'ville', 'shop_name' => 'nom de la boutique']);

        $phone = Phone::normalize($data['phone']);
        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => 'Indiquez un numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.']);
        }
        if (User::where('login_phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => 'Ce numéro a déjà un compte. Chaque compte a son propre numéro de connexion.']);
        }
        $role = Role::from($data['role']);

        $user = DB::transaction(function () use ($data, $phone, $role) {
            $user = User::create([
                'role' => $role,
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'phone' => Phone::format($phone),
                'company_name' => ($data['company_name'] ?? null) ?: ($role === Role::Supplier ? $data['shop_name'] : null),
                'city' => $data['city'],
                // Mot de passe aléatoire, jamais communiqué : la personne choisit le sien par le lien.
                'password' => Str::password(40),
            ]);
            $user->forceFill([
                'email_verified_at' => now(),
                'is_super_admin' => $role === Role::Admin && ! empty($data['is_super_admin']),
            ])->save();

            if ($role === Role::Supplier) {
                $slug = Str::slug($data['shop_name']) ?: 'boutique';
                Shop::create([
                    'user_id' => $user->id,
                    'name' => $data['shop_name'],
                    'slug' => Shop::where('slug', $slug)->exists() ? $slug.'-'.$user->id : $slug,
                    'city' => $data['city'],
                    'phone' => $user->phone,
                    'ninea' => ($data['shop_ninea'] ?? null) ?: null,
                    // Ouverte par l'équipe elle-même : validée d'office.
                    'status' => ShopStatus::Approved,
                    'verified_at' => now(),
                    'is_official' => ! empty($data['shop_official']),
                ]);
            }

            return $user;
        });

        Activity::log('comptes', "Compte {$role->label()} créé pour {$user->name}".($user->is_super_admin ? ' (super administrateur)' : '').($user->shop?->is_official ? ' · boutique officielle' : ''));

        return $this->withActivationLink($user, "Compte de {$user->name} créé.");
    }

    /** Nouveau lien d'activation (ou de mot de passe oublié) à transmettre à la personne. */
    public function link(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422);
        Activity::log('comptes', "Lien de mot de passe créé pour {$user->name}");

        return $this->withActivationLink($user, "Nouveau lien créé pour {$user->name}.");
    }

    private function withActivationLink(User $user, string $message): RedirectResponse
    {
        $token = Password::broker()->createToken($user);

        return back()->with('success', $message)->with('activation', [
            'name' => $user->name,
            'url' => url("/mot-de-passe/nouveau/{$token}?email=".urlencode($user->email)),
            'login' => trim(($user->phone ? $user->phone.' ou ' : '').$user->email),
            'minutes' => (int) config('auth.passwords.users.expire'),
        ]);
    }
}
