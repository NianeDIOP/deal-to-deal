<?php

namespace App\Http\Controllers;

use App\Enums\ProductStatus;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\Product;
use App\Models\QuoteRequest;
use App\Models\Shop;
use App\Models\User;
use App\Support\ContactFilter;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Messagerie interne entre acheteurs et fournisseurs.
 *
 * - L'acheteur écrit à tout fournisseur vérifié : /messages/{boutique}
 * - Le fournisseur ne peut écrire qu'à un acheteur qui l'a contacté, qui lui a
 *   commandé, ou à qui il a envoyé un devis : /fournisseur/messages/{acheteur}
 * - Le fournisseur ne voit qu'un code client ; les coordonnées écrites dans un
 *   message sont masquées avant l'enregistrement.
 */
class MessageController extends Controller
{
    private const PER_THREAD = 100;

    public function index(Request $request): Response
    {
        return $this->page($request->user());
    }

    public function showForBuyer(Request $request, Shop $shop): Response
    {
        $buyer = $request->user();
        $conversation = Conversation::where(['buyer_id' => $buyer->id, 'shop_id' => $shop->id])->first();
        abort_unless($conversation || $shop->isApproved(), 404);

        return $this->page($buyer, $buyer, $shop, $conversation, $this->subject($request, $buyer, $shop));
    }

    public function storeForBuyer(Request $request, Shop $shop): RedirectResponse
    {
        abort_unless($shop->isApproved(), 404);

        return $this->send($request, $request->user(), $shop);
    }

    public function showForSupplier(Request $request, User $buyer): Response
    {
        $shop = $this->shop($request);
        $conversation = $this->authorizedConversation($buyer, $shop);

        return $this->page($request->user(), $buyer, $shop, $conversation, $this->subject($request, $buyer, $shop));
    }

    public function storeForSupplier(Request $request, User $buyer): RedirectResponse
    {
        $shop = $this->shop($request);
        $this->authorizedConversation($buyer, $shop);
        abort_unless($shop->isApproved(), 403, 'Votre boutique doit être validée pour envoyer des messages.');

        return $this->send($request, $buyer, $shop);
    }

    private function send(Request $request, User $buyer, Shop $shop): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']], [], ['body' => 'message']);
        [$body, $masked] = ContactFilter::scan(trim($data['body']));
        $subject = $this->subject($request, $buyer, $shop);

        $message = DB::transaction(function () use ($request, $buyer, $shop, $body, $masked, $subject) {
            $conversation = Conversation::firstOrCreate(['buyer_id' => $buyer->id, 'shop_id' => $shop->id]);
            $message = $conversation->messages()->create([
                'sender_id' => $request->user()->id,
                'body' => $body,
                'was_masked' => $masked,
                ...($subject ? [$subject['column'] => $subject['id']] : []),
            ]);
            $conversation->update(['last_message_at' => now()]);

            return $message;
        });
        Notify::messageSent($message);

        $url = $request->user()->isSupplier() ? "/fournisseur/messages/{$buyer->id}" : "/messages/{$shop->slug}";

        return redirect($url)->with($masked ? ['error' => 'Vos coordonnées ont été masquées. Pour votre protection, les échanges et les paiements restent sur DEAL TO DEAL.'] : []);
    }

    /** Sujet de la conversation, seulement s'il concerne bien ces deux personnes. */
    private function subject(Request $request, User $buyer, Shop $shop): ?array
    {
        $viewerIsSupplier = $request->user()->isSupplier();

        if ($request->filled('commande')) {
            $order = Order::where(['id' => $request->integer('commande'), 'buyer_id' => $buyer->id, 'shop_id' => $shop->id])->first();

            return $order ? ['param' => 'commande', 'column' => 'order_id', 'id' => $order->id, ...$this->subjectView('order', $order, $viewerIsSupplier)] : null;
        }
        if ($request->filled('demande')) {
            $demand = QuoteRequest::where(['id' => $request->integer('demande'), 'buyer_id' => $buyer->id])
                ->whereHas('quotes', fn ($q) => $q->where('shop_id', $shop->id))->first();

            return $demand ? ['param' => 'demande', 'column' => 'quote_request_id', 'id' => $demand->id, ...$this->subjectView('quote', $demand, $viewerIsSupplier)] : null;
        }
        if ($request->filled('produit')) {
            $product = Product::where(['id' => $request->integer('produit'), 'status' => ProductStatus::Published])->with('category:id,icon')->first();

            return $product ? ['param' => 'produit', 'column' => 'product_id', 'id' => $product->id, ...$this->subjectView('product', $product, $viewerIsSupplier)] : null;
        }

        return null;
    }

    private function subjectView(string $type, Product|Order|QuoteRequest $model, bool $supplier): array
    {
        return match ($type) {
            'product' => ['label' => $model->name, 'href' => "/produits/{$model->slug}", 'image_url' => $model->image_url, 'icon' => $model->category?->icon],
            'order' => ['label' => "Commande {$model->reference}", 'href' => ($supplier ? '/fournisseur/commandes/' : '/mes-commandes/').$model->id],
            'quote' => ['label' => "Devis : {$model->title}", 'href' => ($supplier ? '/fournisseur' : '')."/demandes-de-devis/{$model->id}"],
        };
    }

    private function shop(Request $request): Shop
    {
        $shop = $request->user()->shop;
        abort_unless($shop, 403, 'Aucune boutique n\'est liée à ce compte.');

        return $shop;
    }

    /** Le fournisseur n'écrit qu'à un acheteur avec qui il a déjà un lien. */
    private function authorizedConversation(User $buyer, Shop $shop): ?Conversation
    {
        $conversation = Conversation::where(['buyer_id' => $buyer->id, 'shop_id' => $shop->id])->first();
        abort_unless($buyer->isBuyer() && ($conversation
            || $shop->orders()->where('buyer_id', $buyer->id)->exists()
            || $shop->quotes()->whereHas('request', fn ($q) => $q->where('buyer_id', $buyer->id))->exists()), 404);

        return $conversation;
    }

    private function page(User $viewer, ?User $buyer = null, ?Shop $shop = null, ?Conversation $conversation = null, ?array $subject = null): Response
    {
        $supplier = $viewer->isSupplier();

        // Ouvrir la conversation marque les messages reçus comme lus.
        $conversation?->messages()->whereNull('read_at')->where('sender_id', '!=', $viewer->id)->update(['read_at' => now()]);

        $thread = null;
        if ($buyer && $shop) {
            $orders = Order::where(['buyer_id' => $buyer->id, 'shop_id' => $shop->id])->latest('id')->take(4)->get();
            $thread = [
                'url' => $supplier ? "/fournisseur/messages/{$buyer->id}" : "/messages/{$shop->slug}",
                'party' => $this->party($supplier, $buyer, $shop),
                'can_write' => $shop->isApproved(),
                'subject' => $subject,
                'messages' => $conversation
                    ? $conversation->messages()->with(['product.category:id,icon', 'order', 'quoteRequest'])->latest('id')->take(self::PER_THREAD)->get()
                        ->reverse()->values()->map(fn (Message $m) => $this->message($m, $viewer))
                    : [],
                'orders' => $orders->map(fn (Order $o) => [
                    'id' => $o->id,
                    'reference' => $o->reference,
                    'status' => $o->status->value,
                    'status_label' => $o->status->label(),
                    'total' => $o->total,
                    'href' => ($supplier ? '/fournisseur/commandes/' : '/mes-commandes/').$o->id,
                ]),
            ];
        }

        return Inertia::render($supplier ? 'Supplier/Messages' : 'Messages/Index', [
            'conversations' => fn () => Conversation::for($viewer)->whereHas('messages')
                ->with(['lastMessage', 'shop', 'buyer:id,city'])
                ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('sender_id', '!=', $viewer->id)])
                ->orderByDesc('last_message_at')->take(50)->get()
                ->map(fn (Conversation $c) => [
                    'id' => $c->id,
                    'url' => $supplier ? "/fournisseur/messages/{$c->buyer_id}" : "/messages/{$c->shop->slug}",
                    'party' => $this->party($supplier, $c->buyer, $c->shop),
                    'excerpt' => str($c->lastMessage->body)->squish()->limit(70)->toString(),
                    'mine' => $c->lastMessage->sender_id === $viewer->id,
                    'unread' => $c->unread_count,
                    'at' => $c->last_message_at?->toIso8601String(),
                ]),
            'thread' => $thread,
        ]);
    }

    /** L'interlocuteur : la vitrine pour l'acheteur, un simple code client pour le fournisseur. */
    private function party(bool $viewerIsSupplier, User $buyer, Shop $shop): array
    {
        return $viewerIsSupplier
            ? ['name' => OrderPresenter::buyerCode($buyer->id), 'detail' => $buyer->city ? "Client à {$buyer->city}" : 'Client', 'verified' => false, 'href' => null]
            : ['name' => $shop->name, 'detail' => $shop->city, 'verified' => $shop->isApproved(), 'href' => "/catalogue?fournisseur={$shop->slug}"];
    }

    private function message(Message $message, User $viewer): array
    {
        $supplier = $viewer->isSupplier();
        $subject = match (true) {
            (bool) $message->order => $this->subjectView('order', $message->order, $supplier),
            (bool) $message->quoteRequest => $this->subjectView('quote', $message->quoteRequest, $supplier),
            (bool) $message->product => $this->subjectView('product', $message->product, $supplier),
            default => null,
        };

        return [
            'id' => $message->id,
            'body' => $message->body,
            'mine' => $message->sender_id === $viewer->id,
            'was_masked' => $message->was_masked,
            'read' => $message->read_at !== null,
            'at' => $message->created_at?->toIso8601String(),
            'subject' => $subject,
        ];
    }
}
