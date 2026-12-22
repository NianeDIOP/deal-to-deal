<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PayoutPresenter;
use App\Models\Order;
use App\Models\Payout;
use App\Models\Shop;
use App\Support\Notify;
use App\Support\Payouts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Reversements : l'équipe envoie à chaque fournisseur l'argent de ses ventes reçues, moins la commission,
 * puis enregistre l'envoi ici. Rien ne part tout seul : le site calcule, l'équipe verse.
 */
class PayoutController extends Controller
{
    public function index(): Response
    {
        $ready = Order::readyForPayout()->with(['dispute', 'shop', 'items:id,order_id,line_total,commission_rate'])->orderBy('received_at')->get()->groupBy('shop_id');

        $balances = $ready->map(function ($orders) {
            $shop = $orders->first()->shop;

            return [
                'shop' => $shop->only(['id', 'name', 'city']),
                'account' => Payouts::account($shop),
                'totals' => Payouts::totals($orders),
                'orders' => $orders->map(fn (Order $o) => PayoutPresenter::line($o))->values(),
            ];
        })->sortByDesc(fn ($b) => $b['totals']['net'])->values();

        return Inertia::render('Admin/Payouts', [
            'balances' => $balances,
            'summary' => [
                'to_pay' => $balances->sum(fn ($b) => max(0, $b['totals']['net'])),
                'to_collect' => $balances->sum(fn ($b) => max(0, -$b['totals']['net'])),
                'commission_pending' => $balances->sum(fn ($b) => $b['totals']['commission']),
                'paid_this_month' => (int) Payout::where('paid_at', '>=', now()->startOfMonth())->where('amount', '>', 0)->sum('amount'),
                'commission_this_month' => (int) Payout::where('paid_at', '>=', now()->startOfMonth())->sum('commission_total'),
            ],
            'history' => Payout::with(['shop:id,name', 'recorder:id,name'])->latest('paid_at')->latest('id')->paginate(15)
                ->through(fn (Payout $p) => PayoutPresenter::payout($p)),
            'methods' => collect(Payouts::METHODS)->map(fn ($label, $value) => compact('value', 'label'))->values(),
        ]);
    }

    /**
     * Enregistre un versement fait à la main. L'écran envoie les commandes et le montant qu'il affichait :
     * si une commande a changé entre-temps (réclamation, autre versement), rien n'est enregistré.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shop_id' => ['required', 'integer', 'exists:shops,id'],
            'order_ids' => ['required', 'array', 'min:1', 'max:500'],
            'order_ids.*' => ['integer', 'distinct'],
            'amount' => ['required', 'integer'],
            'transaction_reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [], [
            'transaction_reference' => 'référence de la transaction', 'order_ids' => 'commandes', 'amount' => 'montant',
        ]);
        if ($data['amount'] !== 0 && blank($data['transaction_reference'] ?? null)) {
            throw ValidationException::withMessages(['transaction_reference' => 'Indiquez la référence de la transaction Wave, Orange Money ou Free Money.']);
        }

        $payout = DB::transaction(function () use ($request, $data) {
            $shop = Shop::lockForUpdate()->findOrFail($data['shop_id']);
            $orders = Order::readyForPayout()->where('shop_id', $shop->id)->whereIn('id', $data['order_ids'])
                ->with(['dispute', 'items:id,order_id,line_total,commission_rate'])->lockForUpdate()->get();
            $totals = Payouts::totals($orders);

            if ($orders->count() !== count($data['order_ids']) || $totals['net'] !== $data['amount']) {
                throw ValidationException::withMessages(['amount' => 'Les commandes de ce fournisseur ont changé depuis l\'ouverture de la page. Rechargez-la et vérifiez le montant avant de verser.']);
            }
            if ($totals['net'] > 0 && ! Payouts::hasAccount($shop)) {
                throw ValidationException::withMessages(['amount' => 'Ce fournisseur n\'a pas encore indiqué de compte Wave, Orange Money ou Free Money.']);
            }

            $payout = Payout::create([
                'reference' => Payout::newReference(),
                'shop_id' => $shop->id,
                'orders_count' => $totals['orders_count'],
                'sales_total' => $totals['sales'],
                'refunds_total' => $totals['refund'],
                'commission_total' => $totals['commission'],
                'collected_by_supplier' => $totals['collected'],
                'amount' => $totals['net'],
                'method' => $totals['net'] > 0 ? $shop->payout_method : null,
                'account_number' => $totals['net'] > 0 ? $shop->payout_number : null,
                'account_name' => $totals['net'] > 0 ? $shop->payout_name : null,
                'transaction_reference' => filled($data['transaction_reference'] ?? null) ? trim($data['transaction_reference']) : null,
                'note' => filled($data['note'] ?? null) ? trim($data['note']) : null,
                'recorded_by' => $request->user()->id,
                'paid_at' => now(),
            ]);
            foreach ($orders as $order) {
                $line = Payouts::line($order);
                $order->update(['payout_id' => $payout->id, 'commission_amount' => $line['commission'], 'payout_amount' => $line['net']]);
            }

            return $payout;
        });

        Notify::payoutRecorded($payout);

        return back()->with('success', "Reversement {$payout->reference} enregistré : le fournisseur est prévenu par e-mail.");
    }
}
