<?php

namespace App\Http\Controllers;

use App\Enums\DisputeReason;
use App\Enums\DisputeStatus;
use App\Enums\Role;
use App\Models\Dispute;
use App\Models\DisputeMessage;
use App\Models\Order;
use App\Models\User;
use App\Support\ContactFilter;
use App\Support\Notify;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Réclamations, vues par les trois parties. L'acheteur signale un problème, le
 * fournisseur répond, l'équipe DEAL TO DEAL tranche (Admin\DisputeController).
 * Le fournisseur ne voit qu'un code client, et les coordonnées sont masquées.
 */
class DisputeController extends Controller
{
    private const RULES_MESSAGE = [
        'body' => ['required', 'string', 'min:3', 'max:2000'],
        'photos' => ['nullable', 'array', 'max:4'],
        'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
    ];

    private const ATTRIBUTES = ['body' => 'explication', 'photos' => 'photos', 'photos.*' => 'photo', 'reason' => 'problème'];

    public function index(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render($user->isSupplier() ? 'Supplier/Disputes/Index' : 'Disputes/Index', [
            'disputes' => $this->visibleTo($user)->with(['order.items', 'shop:id,name', 'buyer'])
                ->orderByRaw("CASE WHEN status = 'attente_fournisseur' THEN 0 WHEN status = 'mediation' THEN 1 ELSE 2 END")
                ->latest()->paginate(15)
                ->through(fn (Dispute $d) => DisputePresenter::summary($d, $user)),
        ]);
    }

    public function create(Request $request, Order $order): Response|RedirectResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
        if ($order->dispute) {
            return redirect()->route('disputes.show', $order->dispute);
        }
        abort_unless($order->canBeDisputed(), 403, 'Le délai de 48 heures pour signaler un problème est passé.');

        return Inertia::render('Disputes/Create', [
            'order' => OrderPresenter::summary($order->load(['items.product', 'shop']), OrderPresenter::FOR_BUYER),
            // Avant la livraison, le seul problème possible est une commande qui n'arrive pas.
            'reasons' => collect(DisputeReason::cases())->map(fn (DisputeReason $r) => ['value' => $r->value, 'label' => $r->label(), 'icon' => $r->icon()]),
            'deadlineHours' => (int) config('marketplace.dispute_deadline_hours'),
        ]);
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
        $data = $request->validate(['reason' => ['required', Rule::enum(DisputeReason::class)], ...self::RULES_MESSAGE],
            ['reason.required' => 'Choisissez le problème rencontré.'], self::ATTRIBUTES);

        $dispute = DB::transaction(function () use ($request, $order, $data) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            abort_unless($order->canBeDisputed(), 422, 'Cette commande ne peut plus faire l\'objet d\'une réclamation.');

            $dispute = Dispute::create([
                'reference' => Dispute::newReference(),
                'order_id' => $order->id,
                'buyer_id' => $order->buyer_id,
                'shop_id' => $order->shop_id,
                'reason' => $data['reason'],
                'status' => DisputeStatus::AwaitingSupplier,
                'deadline_at' => now()->addHours((int) config('marketplace.dispute_deadline_hours')),
            ]);
            $this->addMessage($request, $dispute, $data['body']);

            return $dispute;
        });

        Notify::disputeOpened($dispute);

        return redirect()->route('disputes.show', $dispute)->with('success', 'Réclamation envoyée. Nous suivons votre dossier jusqu\'à la décision.');
    }

    public function show(Request $request, Dispute $dispute): Response
    {
        $user = $request->user();
        $this->authorizeDispute($user, $dispute);

        return Inertia::render($user->isSupplier() ? 'Supplier/Disputes/Show' : 'Disputes/Show', [
            'dispute' => DisputePresenter::detail($dispute, $user),
        ]);
    }

    public function message(Request $request, Dispute $dispute): RedirectResponse
    {
        $user = $request->user();
        $this->authorizeDispute($user, $dispute);
        abort_unless($dispute->isOpen(), 422, 'Ce dossier est clos.');
        $data = $request->validate(self::RULES_MESSAGE, [], self::ATTRIBUTES);

        $wasWaiting = $dispute->status === DisputeStatus::AwaitingSupplier;
        DB::transaction(function () use ($request, $dispute, $data, $user) {
            $this->addMessage($request, $dispute, $data['body']);
            // Dès que le fournisseur a répondu, le dossier passe à l'équipe.
            if ($user->isSupplier() && $dispute->status === DisputeStatus::AwaitingSupplier) {
                $dispute->update(['status' => DisputeStatus::Mediation]);
            }
        });
        Notify::disputeMessage($dispute, $user, nowInMediation: $wasWaiting && $dispute->status === DisputeStatus::Mediation);

        return back();
    }

    /** L'acheteur retire sa réclamation : le problème est réglé. */
    public function withdraw(Request $request, Dispute $dispute): RedirectResponse
    {
        abort_unless($dispute->buyer_id === $request->user()->id, 404);
        abort_unless($dispute->isOpen(), 422, 'Ce dossier est clos.');

        DB::transaction(function () use ($dispute) {
            $dispute->update(['status' => DisputeStatus::Withdrawn, 'resolved_at' => now()]);
            $dispute->order->confirmReception();
        });

        Notify::disputeWithdrawn($dispute);

        return back()->with('success', 'Réclamation retirée : votre commande est marquée comme reçue.');
    }

    /** Photos du dossier : sur le disque privé, lisibles par les trois parties seulement. */
    public function photo(Request $request, DisputeMessage $message, int $index): StreamedResponse
    {
        $this->authorizeDispute($request->user(), $message->dispute);
        $path = $message->photos[$index] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    private function addMessage(Request $request, Dispute $dispute, string $body): void
    {
        $dispute->messages()->create([
            'user_id' => $request->user()->id,
            'author_role' => $request->user()->role->value,
            'body' => $request->user()->role === Role::Admin ? trim($body) : ContactFilter::clean(trim($body)),
            'photos' => array_map(fn ($file) => $file->store("litiges/{$dispute->id}", 'local'), $request->file('photos', [])) ?: null,
        ]);
    }

    private function visibleTo(User $user): Builder
    {
        return match (true) {
            $user->isAdmin() => Dispute::query(),
            $user->isSupplier() => Dispute::where('shop_id', $user->shop?->id),
            default => Dispute::where('buyer_id', $user->id),
        };
    }

    private function authorizeDispute(User $user, Dispute $dispute): void
    {
        abort_unless($this->visibleTo($user)->whereKey($dispute->id)->exists(), 404);
    }
}
