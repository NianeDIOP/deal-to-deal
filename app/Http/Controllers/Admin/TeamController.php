<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\SettingChange;
use App\Models\User;
use App\Support\Notify;
use App\Support\Phone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Équipe d'administration, gérée par le super administrateur : ajouter un membre,
 * lui donner ou retirer les droits de super administrateur, suspendre son accès.
 * Il reste toujours au moins un super administrateur actif.
 */
class TeamController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_super_admin' => ['boolean'],
        ], ['email.unique' => 'Cette adresse a déjà un compte sur le site.'], ['current_password' => 'mot de passe', 'name' => 'nom']);

        $phone = null;
        if (filled($data['phone'] ?? null)) {
            $phone = Phone::normalize($data['phone']);
            if ($phone === null) {
                throw ValidationException::withMessages(['phone' => 'Indiquez un numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.']);
            }
            if (User::where('login_phone', $phone)->exists()) {
                throw ValidationException::withMessages(['phone' => 'Ce numéro a déjà un compte sur le site.']);
            }
        }

        $member = DB::transaction(function () use ($request, $data, $phone) {
            // Mot de passe aléatoire jamais communiqué : le membre choisit le sien par le lien reçu.
            $member = User::create([
                'role' => Role::Admin,
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'phone' => $phone ? Phone::format($phone) : null,
                'city' => 'Dakar',
                'password' => Str::password(40),
            ]);
            $member->forceFill(['is_super_admin' => ! empty($data['is_super_admin']), 'email_verified_at' => now()])->save();
            $this->log($request, "Équipe · {$member->name} ajouté".($member->is_super_admin ? ' (super administrateur)' : ''));

            return $member;
        });

        Notify::adminInvited($member, $request->user(), Password::broker()->createToken($member));
        Notify::siteSettingsChanged($request->user(), 'Équipe d\'administration modifiée', ["{$member->name} ({$member->email}) a été ajouté à l'équipe."], '/admin/parametres/site');

        return back()->with('success', "{$member->name} a reçu un e-mail pour choisir son mot de passe.");
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        abort_unless($member->role === Role::Admin, 404);
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'is_super_admin' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ], [], ['current_password' => 'mot de passe']);

        if ($member->is($request->user())) {
            throw ValidationException::withMessages(['member' => 'Vous ne pouvez pas changer vos propres droits. Demandez à un autre super administrateur.']);
        }

        $super = array_key_exists('is_super_admin', $data) ? (bool) $data['is_super_admin'] : (bool) $member->is_super_admin;
        $active = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : (bool) $member->is_active;
        if ($member->isSuperAdmin() && (! $super || ! $active)
            && User::where('role', Role::Admin)->where('is_super_admin', true)->where('is_active', true)->count() <= 1) {
            throw ValidationException::withMessages(['member' => 'Il doit rester au moins un super administrateur actif.']);
        }

        $changes = [];
        if ($super !== (bool) $member->is_super_admin) {
            $changes[] = "Équipe · {$member->name} : ".($super ? 'devient super administrateur' : 'n\'est plus super administrateur');
        }
        if ($active !== (bool) $member->is_active) {
            $changes[] = "Équipe · {$member->name} : ".($active ? 'accès rétabli' : 'accès suspendu');
        }
        if (! $changes) {
            return back()->with('success', 'Aucun changement.');
        }

        DB::transaction(function () use ($request, $member, $super, $active, $changes) {
            $member->forceFill(['is_super_admin' => $super, 'is_active' => $active])->save();
            foreach ($changes as $summary) {
                $this->log($request, $summary);
            }
        });
        if (! $active) {
            // Accès suspendu : ses sessions ouvertes sont fermées.
            DB::table('sessions')->where('user_id', $member->id)->delete();
        }
        Notify::siteSettingsChanged($request->user(), 'Équipe d\'administration modifiée', $changes, '/admin/parametres/site');

        return back()->with('success', 'Équipe mise à jour.');
    }

    private function log(Request $request, string $summary): void
    {
        SettingChange::create(['user_id' => $request->user()->id, 'summary' => $summary, 'ip' => $request->ip()]);
    }
}
