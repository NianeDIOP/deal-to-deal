<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PayoutPresenter;
use App\Models\Order;
use App\Models\Payout;
use App\Support\Notify;
use App\Support\Commissions;
use App\Support\Payouts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Mes gains : ce qui est prêt, ce qui est bloqué et pourquoi, ce qui a déjà été versé. */
class PayoutController extends Controller
{
    public function index(Request $request): Response
    {
        $shop = $request->user()->shop;
        $ready = $shop->orders()->readyForPayout()->with(['dispute', 'items:id,order_id,line_total,commission_rate'])->orderBy('received_at')->get();
        $waiting = $shop->orders()->awaitingPayout()->with(['dispute', 'items:id,order_id,line_total,commission_rate'])->latest()->take(100)->get();

        return Inertia::render('Supplier/Payouts', [
            'account' => Payouts::account($shop),
            'methods' => collect(Payouts::METHODS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
            'ready' => [
                'totals' => Payouts::totals($ready),
                'orders' => $ready->map(fn (Order $o) => PayoutPresenter::line($o))->values(),
            ],
            'waiting' => [
                'totals' => Payouts::totals($waiting),
                'orders' => $waiting->map(fn (Order $o) => PayoutPresenter::line($o, withReason: true))->values(),
            ],
            'received_total' => (int) $shop->payouts()->where('amount', '>', 0)->sum('amount'),
            'history' => $shop->payouts()->with(['orders' => fn ($q) => $q->with(['dispute', 'items:id,order_id,line_total,commission_rate'])->orderBy('received_at')])
                ->latest('paid_at')->latest('id')->paginate(10)
                ->through(fn (Payout $p) => PayoutPresenter::payout($p, withOrders: true)),
            'commission_rates' => Commissions::summary(),
            'dispute_window_hours' => (int) config('marketplace.dispute_window_hours'),
        ]);
    }

    /** Le compte qui reçoit l'argent : protégé par le mot de passe, et chaque changement est signalé par e-mail. */
    public function updateAccount(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'payout_method' => ['required', Rule::in(array_keys(Payouts::METHODS))],
            'payout_number' => ['required', 'string', 'max:20'],
            'payout_name' => ['required', 'string', 'min:3', 'max:120'],
        ], [], [
            'current_password' => 'mot de passe', 'payout_method' => 'moyen', 'payout_number' => 'numéro', 'payout_name' => 'nom du titulaire',
        ]);
        $number = Payouts::normalizeNumber($data['payout_number']);
        if ($number === null) {
            throw ValidationException::withMessages(['payout_number' => 'Indiquez un numéro sénégalais à 9 chiffres, par exemple 77 123 45 67.']);
        }

        $shop = $request->user()->shop;
        $shop->fill(['payout_method' => $data['payout_method'], 'payout_number' => $number, 'payout_name' => trim($data['payout_name'])]);
        if (! $shop->isDirty()) {
            return back()->with('success', 'Aucun changement.');
        }
        $first = $shop->getOriginal('payout_number') === null;
        $shop->payout_updated_at = now();
        $shop->save();

        Notify::payoutAccountChanged($shop, $first);

        return back()->with('success', 'Compte de reversement enregistré.');
    }
}
