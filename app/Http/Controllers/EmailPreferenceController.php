<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Page ouverte par le lien signé au bas des alertes, sans connexion. Ouvrir le
 * lien ne change rien (les antivirus ouvrent les liens) : il faut cliquer.
 */
class EmailPreferenceController extends Controller
{
    public function edit(Request $request, User $user): Response
    {
        return Inertia::render('EmailPreferences', [
            'enabled' => $user->email_alerts, 'mobile' => $user->mobile_alerts, 'hasPhone' => $user->login_phone !== null,
            'supplier' => $user->isSupplier(), 'url' => $request->getRequestUri(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $user->update($request->validate([
            'email_alerts' => ['sometimes', 'boolean'],
            'mobile_alerts' => ['sometimes', 'boolean'],
        ]));

        return back();
    }
}
