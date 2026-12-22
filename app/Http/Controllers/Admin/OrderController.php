<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\OrderPresenter;
use App\Http\Controllers\PayoutPresenter;
use App\Models\Order;
use App\Models\OrderNote;
use App\Payments\Payments;
use App\Support\Commissions;
use App\Support\Notify;
use App\Support\Payouts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * L'équipe DEAL TO DEAL supervise toutes les commandes : le fournisseur les reçoit directement,
 * mais l'équipe peut ouvrir chacune, changer son statut, l'annuler, enregistrer l'argent payé
 * à la livraison et garder des notes internes. Chaque intervention est tracée et motivée.
 */
class OrderController extends Controller
{
    /** Filtre spécial de la liste : paiements à la livraison dont l'argent n'est pas encore remis. */
    private const TO_COLLECT = 'a_encaisser';

    public function index(Request $request): Response
    {
        $status = $request->input('statut');

        $orders = Order::with(['buyer:id,name,company_name,phone', 'shop:id,name,city', 'items'])
            ->when($status === self::TO_COLLECT, fn ($q) => $q->where('payment_method', PaymentMethod::CashOnDelivery)
                ->whereNull('cash_collected_at')->where('payment_status', PaymentStatus::Pending)
                ->whereIn('status', [OrderStatus::Shipped, OrderStatus::Delivered]))
            ->when($status && $status !== self::TO_COLLECT, fn ($q) => $q->where('status', $status))
            ->when($request->input('q'), fn ($q, $term) => $q->where('reference', 'like', "%{$term}%"))
            ->latest()
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Order $o) => OrderPresenter::summary($o));

        return Inertia::render('Admin/Orders', [
            'orders' => $orders,
            'filters' => ['statut' => $status, 'q' => $request->input('q')],
            'statuses' => collect(OrderStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
            'toCollect' => [
                'value' => self::TO_COLLECT,
                'count' => Order::where('payment_method', PaymentMethod::CashOnDelivery)->whereNull('cash_collected_at')
                    ->where('payment_status', PaymentStatus::Pending)->whereIn('status', [OrderStatus::Shipped, OrderStatus::Delivered])->count(),
            ],
        ]);
    }

    public function show(Order $order): Response
    {
        $order->load(['items.product.category', 'items.review', 'shop.owner:id,name,email,phone', 'buyer', 'dispute', 'payment', 'payout', 'cashCollector:id,name', 'notes.author:id,name']);

        return Inertia::render('Admin/Orders/Show', [
            'order' => [
                ...OrderPresenter::detail($order, OrderPresenter::FOR_ADMIN),
                'buyer' => [
                    ...$order->buyer->only(['id', 'name', 'company_name', 'phone', 'email', 'city']),
                    'code' => OrderPresenter::buyerCode($order->buyer_id),
                ],
                'supplier' => [
                    ...$order->shop->only(['id', 'name', 'city']),
                    'owner' => $order->shop->owner?->only(['name', 'email', 'phone']),
                ],
            ],
            'money' => [
                'line' => Payouts::line($order),
                'commission_percent' => round(Commissions::effectiveRate($order) * 100, 2),
                'online_reference' => $order->payment?->reference,
                'cash' => $order->payment_method === PaymentMethod::CashOnDelivery ? [
                    'collected_at' => $order->cash_collected_at?->toIso8601String(),
                    'collected_by' => $order->cashCollector?->name,
                    'reference' => $order->cash_reference,
                    'can_record' => $order->canRecordCash(),
                    'awaiting' => $order->awaitsCashCollection(),
                ] : null,
                'payout' => $order->payout ? PayoutPresenter::payout($order->payout->loadMissing(['shop:id,name', 'recorder:id,name'])) : null,
                'waiting_reason' => $order->payout_id === null && $order->status !== OrderStatus::Cancelled
                    && ! Order::readyForPayout()->whereKey($order->id)->exists() ? Payouts::waitingReason($order) : null,
            ],
            'nextStatuses' => collect($order->dispute?->isOpen() ? [] : $order->status->nextForAdmin())
                ->filter(fn ($s) => $s === OrderStatus::Cancelled || ! Payments::awaitsPayment($order))
                ->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])->values(),
            'blockedByDispute' => (bool) $order->dispute?->isOpen(),
            'notes' => $order->notes->map(fn (OrderNote $n) => [
                'id' => $n->id,
                'kind' => $n->kind,
                'body' => $n->body,
                'author' => $n->author?->name,
                'created_at' => $n->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    /** Change le statut d'une commande, avec un motif gardé dans l'historique et envoyé aux deux parties. */
    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [], ['reason' => 'motif']);
        $newStatus = OrderStatus::from($data['status']);
        $reason = trim($data['reason']);
        $toRefund = 0;

        DB::transaction(function () use ($request, &$order, $newStatus, $reason, &$toRefund) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if ($order->dispute()->open()->exists()) {
                throw ValidationException::withMessages(['status' => 'Une réclamation est en cours : tranchez-la depuis son dossier.']);
            }
            if (! in_array($newStatus, $order->status->nextForAdmin(), true)) {
                throw ValidationException::withMessages(['status' => "Impossible de passer une commande « {$order->status->label()} » à « {$newStatus->label()} »."]);
            }
            if ($newStatus !== OrderStatus::Cancelled && Payments::awaitsPayment($order)) {
                throw ValidationException::withMessages(['status' => 'Le client n\'a pas encore payé cette commande en ligne.']);
            }

            if ($newStatus === OrderStatus::Cancelled) {
                $order->releaseStock();
                // Payée en ligne puis annulée : DEAL TO DEAL a l'argent et doit le rendre.
                if ($order->payment_status === PaymentStatus::Paid) {
                    $toRefund = $order->total;
                }
            }
            $order->moveTo($newStatus);

            $body = "Statut changé en « {$newStatus->label()} ». Motif : {$reason}";
            if ($toRefund) {
                $body .= "\nPaiement de ".number_format($toRefund, 0, ',', "\u{202F}")." FCFA à rembourser au client.";
            }
            $order->notes()->create(['user_id' => $request->user()->id, 'kind' => OrderNote::ACTION, 'body' => $body]);
        });

        Notify::orderMoved($order, $reason);

        $message = "Commande {$order->reference} : {$newStatus->label()}. Le client et le fournisseur sont prévenus.";

        return back()->with($toRefund ? 'error' : 'success', $toRefund
            ? $message.' Elle était payée en ligne : remboursez le client, puis notez-le dans l\'historique.'
            : $message);
    }

    /** L'argent payé à la livraison est remis à DEAL TO DEAL : la vente pourra être reversée au fournisseur. */
    public function collectCash(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'integer'],
            'reference' => ['nullable', 'string', 'max:100'],
        ], [], ['amount' => 'montant reçu', 'reference' => 'référence']);

        DB::transaction(function () use ($request, &$order, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);

            if (! $order->canRecordCash()) {
                throw ValidationException::withMessages(['amount' => 'Cet encaissement ne peut pas être enregistré : la commande n\'est pas en route ou livrée, ou il est déjà noté.']);
            }
            if ($data['amount'] !== $order->total) {
                throw ValidationException::withMessages(['amount' => 'Le montant reçu doit être le total de la commande ('.number_format($order->total, 0, ',', "\u{202F}").' FCFA). S\'il manque de l\'argent, notez-le dans l\'historique et contactez le fournisseur.']);
            }

            $reference = filled($data['reference'] ?? null) ? trim($data['reference']) : null;
            $order->update([
                'cash_collected_at' => now(),
                'cash_collected_by' => $request->user()->id,
                'cash_reference' => $reference,
                'payment_status' => PaymentStatus::Paid,
            ]);
            $order->notes()->create([
                'user_id' => $request->user()->id,
                'kind' => OrderNote::ACTION,
                'body' => 'Paiement à la livraison reçu par DEAL TO DEAL : '.number_format($order->total, 0, ',', "\u{202F}").' FCFA'.($reference ? " (réf. {$reference})" : '').'.',
            ]);
        });

        Notify::cashCollected($order);

        return back()->with('success', "Encaissement de la commande {$order->reference} enregistré. Le fournisseur est prévenu.");
    }

    /** Note interne de l'équipe : jamais visible par le client ni par le fournisseur. */
    public function note(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:1000']], [], ['body' => 'note']);

        $order->notes()->create(['user_id' => $request->user()->id, 'kind' => OrderNote::NOTE, 'body' => trim($data['body'])]);

        return back()->with('success', 'Note ajoutée.');
    }
}
