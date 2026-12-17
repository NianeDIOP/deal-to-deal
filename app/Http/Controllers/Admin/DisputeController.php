<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DisputeDecision;
use App\Enums\DisputeReason;
use App\Enums\DisputeStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DisputePresenter;
use App\Models\Dispute;
use App\Models\Order;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Médiation : l'équipe DEAL TO DEAL échange avec les deux parties puis tranche (maquette AD05). */
class DisputeController extends Controller
{
    public function index(Request $request): Response
    {
        $filter = $request->validate(['filtre' => ['nullable', 'in:retard,mediation,clos']])['filtre'] ?? null;
        $user = $request->user();

        $recent = Dispute::where('created_at', '>=', now()->subDays(30))->get(['reason', 'status', 'decision', 'created_at', 'resolved_at']);
        $resolved = $recent->where('status', DisputeStatus::Resolved);
        $shipped = Order::whereIn('status', [OrderStatus::Shipped, OrderStatus::Delivered])->where('created_at', '>=', now()->subDays(30))->count();

        return Inertia::render('Admin/Disputes/Index', [
            'disputes' => Dispute::with(['order.items', 'shop:id,name', 'buyer'])
                ->when($filter === 'retard', fn ($q) => $q->open()->where('deadline_at', '<', now()))
                ->when($filter === 'mediation', fn ($q) => $q->where('status', DisputeStatus::Mediation))
                ->when($filter === 'clos', fn ($q) => $q->whereNotIn('status', DisputeStatus::open())->latest('resolved_at'))
                ->when($filter === null, fn ($q) => $q->open())
                ->orderBy('deadline_at')->paginate(20)->withQueryString()
                ->through(fn (Dispute $d) => DisputePresenter::summary($d, $user)),
            'filter' => $filter,
            'stats' => [
                'open' => Dispute::open()->count(),
                'late' => Dispute::open()->where('deadline_at', '<', now())->count(),
                'mediation' => Dispute::where('status', DisputeStatus::Mediation)->count(),
                'rate' => $shipped ? round($recent->count() / $shipped * 100, 1) : null,
                'hours' => $resolved->isNotEmpty() ? (int) round($resolved->avg(fn ($d) => $d->created_at->diffInHours($d->resolved_at))) : null,
                'buyer_share' => $resolved->isNotEmpty() ? (int) round($resolved->where('decision', '!=', DisputeDecision::Rejected)->count() / $resolved->count() * 100) : null,
                'resolved' => $resolved->count(),
            ],
            'reasons' => collect(DisputeReason::cases())
                ->map(fn (DisputeReason $r) => ['label' => $r->label(), 'count' => $recent->where('reason', $r)->count()])
                ->where('count', '>', 0)->sortByDesc('count')->values(),
        ]);
    }

    public function show(Request $request, Dispute $dispute): Response
    {
        return Inertia::render('Admin/Disputes/Show', [
            'dispute' => DisputePresenter::detail($dispute, $request->user()),
            'decisions' => collect(DisputeDecision::cases())->map(fn (DisputeDecision $d) => ['value' => $d->value, 'label' => $d->label()]),
        ]);
    }

    public function decide(Request $request, Dispute $dispute): RedirectResponse
    {
        $total = $dispute->order->total;
        $data = $request->validate([
            'decision' => ['required', Rule::enum(DisputeDecision::class)],
            'refund_amount' => ['nullable', 'required_if:decision,'.DisputeDecision::PartialRefund->value, 'integer', 'min:1', 'max:'.max(1, $total - 1)],
            'explanation' => ['required', 'string', 'min:10', 'max:2000'],
        ], [
            'refund_amount.required_if' => 'Indiquez le montant à rembourser.',
            'refund_amount.max' => 'Un remboursement partiel doit rester inférieur au total de la commande.',
        ], ['decision' => 'décision', 'refund_amount' => 'montant', 'explanation' => 'explication']);
        $decision = DisputeDecision::from($data['decision']);

        DB::transaction(function () use ($request, $dispute, $decision, $data, $total) {
            $dispute = Dispute::lockForUpdate()->findOrFail($dispute->id);
            abort_unless($dispute->isOpen(), 422, 'Ce dossier est déjà clos.');

            $dispute->update([
                'status' => DisputeStatus::Resolved,
                'decision' => $decision,
                'refund_amount' => match ($decision) {
                    DisputeDecision::FullRefund, DisputeDecision::ReturnAndRefund => $total,
                    DisputeDecision::PartialRefund => $data['refund_amount'],
                    DisputeDecision::Rejected => 0,
                },
                'decided_by' => $request->user()->id,
                'resolved_at' => now(),
            ]);
            $dispute->messages()->create([
                'user_id' => $request->user()->id,
                'author_role' => $request->user()->role->value,
                'body' => "Décision : {$decision->label()}.\n".trim($data['explanation']),
            ]);

            // Jamais arrivée et remboursée : la vente n'a pas eu lieu. Sinon, la commande est close normalement.
            if ($dispute->order->status === OrderStatus::Shipped && $decision === DisputeDecision::FullRefund) {
                $dispute->order->moveTo(OrderStatus::Cancelled);
            } else {
                $dispute->order->confirmReception();
            }
        });

        Notify::disputeDecided($dispute->fresh());

        return back()->with('success', 'Décision enregistrée et visible par les deux parties.');
    }

    /** Le remboursement a été fait à la main (Wave, Orange Money…). */
    public function refunded(Dispute $dispute): RedirectResponse
    {
        abort_unless($dispute->refund_amount > 0 && $dispute->refunded_at === null, 422, 'Aucun remboursement en attente sur ce dossier.');

        DB::transaction(function () use ($dispute) {
            $dispute->update(['refunded_at' => now()]);
            if ($dispute->refund_amount >= $dispute->order->total) {
                $dispute->order->update(['payment_status' => PaymentStatus::Refunded]);
            }
        });

        Notify::disputeRefunded($dispute);

        return back()->with('success', 'Remboursement noté comme effectué.');
    }
}
