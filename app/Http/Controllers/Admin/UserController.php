<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $role = $request->input('role');

        $flagged = $request->boolean('signales');

        $users = User::query()
            ->withCount('maskedMessages')
            ->when($flagged, fn ($q) => $q->has('maskedMessages')->orderByDesc('masked_messages_count'))
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($request->input('q'), fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('company_name', 'like', "%{$term}%")))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (User $u) => [
                ...$u->only(['id', 'name', 'email', 'phone', 'company_name', 'city', 'is_active', 'masked_messages_count']),
                'role' => $u->role->value,
                'role_label' => $u->role->label(),
                'created_at' => $u->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'filters' => ['role' => $role, 'q' => $request->input('q'), 'signales' => $flagged],
            'flaggedCount' => User::has('maskedMessages')->count(),
            'roles' => collect(Role::cases())->map(fn ($r) => ['value' => $r->value, 'label' => $r->label()]),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Vous ne pouvez pas désactiver votre propre compte.');
        $data = $request->validate(['is_active' => ['required', 'boolean']]);
        $user->update($data);

        return back()->with('success', $data['is_active'] ? 'Compte réactivé.' : 'Compte désactivé.');
    }
}
