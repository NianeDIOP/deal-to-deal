<?php

namespace App\Support;

use App\Enums\DisputeDecision;
use App\Enums\OrderStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Enums\ShopStatus;
use App\Http\Controllers\OrderPresenter;
use App\Jobs\SendMobileMessage;
use App\Models\Category;
use App\Models\Dispute;
use App\Models\Message;
use App\Models\Offer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Product;
use App\Models\Quote;
use App\Models\QuoteRequest;
use App\Models\Shop;
use App\Models\User;
use App\Notifications\Notice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Tous les e-mails du site, un par événement, et les messages WhatsApp ou SMS qui les accompagnent
 * (App\Messaging\Messenger : seulement pour les étapes qui comptent).
 *
 * - À appeler après la transaction : un e-mail ne part que si l'action est enregistrée.
 * - Un e-mail qui échoue est noté dans le journal et ne bloque jamais l'action.
 * - Confidentialité : le fournisseur ne reçoit qu'un code client, jamais de nom,
 *   de téléphone ni d'adresse, comme à l'écran.
 */
class Notify
{
    public static function welcome(User $user): void
    {
        if ($user->isSupplier()) {
            self::send($user, fn () => new Notice(
                'Votre boutique est en cours de vérification',
                ["Merci d'avoir inscrit {$user->company_name} sur DEAL TO DEAL.", 'Notre équipe contrôle votre dossier. Vous recevrez un e-mail dès la validation. En attendant, vous pouvez déjà préparer vos produits.'],
                actionLabel: 'Préparer mes produits', actionUrl: self::url('/fournisseur/produits'),
            ));
            self::sendToAdmins(fn () => new Notice(
                'Nouveau fournisseur à valider',
                ['Une boutique vient de s\'inscrire et attend votre validation.'],
                ['Boutique' => $user->company_name, 'Responsable' => $user->name, 'Ville' => $user->city],
                'Voir la demande', self::url('/admin/fournisseurs?statut='.ShopStatus::Pending->value),
            ));

            return;
        }
        self::send($user, fn () => new Notice(
            'Bienvenue sur DEAL TO DEAL',
            ['Votre compte est prêt. Comparez les prix des fournisseurs vérifiés, commandez en gros et suivez vos livraisons.', 'Vous ne trouvez pas un produit ? Publiez une demande de devis, c\'est gratuit.'],
            actionLabel: 'Voir le catalogue', actionUrl: self::url('/catalogue'),
        ));
    }

    /** Lien pour confirmer l'adresse e-mail (envoi direct : la personne l'attend). */
    public static function verifyEmail(User $user): void
    {
        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute('verification.verify', now()->addDays(3),
            ['user' => $user->id, 'hash' => sha1($user->email)], absolute: false);
        self::send($user, fn () => new Notice(
            'Confirmez votre adresse e-mail',
            ["Bonjour {$user->name},", 'Pour sécuriser votre compte DEAL TO DEAL, confirmez que cette adresse e-mail est bien la vôtre.'],
            actionLabel: 'Confirmer mon adresse',
            actionUrl: self::url($url),
            note: 'Ce lien est valable 3 jours. Si vous n\'avez pas créé de compte, ignorez cet e-mail.',
        ));
    }

    public static function passwordReset(User $user, string $token): void
    {
        self::send($user, fn () => new Notice(
            'Choisir un nouveau mot de passe',
            ['Vous avez demandé à changer votre mot de passe. Cliquez sur le bouton pour en choisir un nouveau.'],
            actionLabel: 'Choisir mon mot de passe',
            actionUrl: self::url("/mot-de-passe/nouveau/{$token}?email=".urlencode($user->email)),
            note: 'Ce lien est valable '.config('auth.passwords.users.expire').' minutes. Si vous n\'avez rien demandé, ignorez cet e-mail : votre mot de passe ne change pas.',
        ));
        // Aussi sur le téléphone : un commerçant y lit ses messages plus que ses e-mails.
        self::mobile($user, 'mot_de_passe', [
            self::url("/mot-de-passe/nouveau/{$token}?email=".urlencode($user->email)),
            (string) config('auth.passwords.users.expire'),
        ], always: true);
    }

    /** @param Collection<int, Order> $orders une commande par fournisseur */
    public static function ordersPlaced(Collection $orders, bool $paid = false): void
    {
        $orders->each(fn (Order $o) => $o->loadMissing(['items', 'shop.owner', 'buyer']));
        if ($orders->isEmpty()) {
            return;
        }
        $single = $orders->count() === 1 ? $orders->first() : null;

        self::send($orders->first()->buyer, fn () => new Notice(
            $paid ? 'Paiement reçu : '.($single ? "commande {$single->reference}" : "{$orders->count()} commandes")
                : ($single ? "Commande {$single->reference} enregistrée" : "Vos {$orders->count()} commandes sont enregistrées"),
            [
                ...($paid ? ['Nous avons bien reçu votre paiement.'] : []),
                $single ? "Votre commande est transmise à {$single->shop->name}." : 'Votre panier contenait plusieurs fournisseurs : chacun prépare sa commande.',
                'Nous vous écrirons à chaque étape.',
            ],
            [
                ...$orders->mapWithKeys(fn (Order $o) => ["{$o->reference} · {$o->shop->name}" => self::money($o->total)])->all(),
                ...($single ? [] : ['Total' => self::money($orders->sum('total'))]),
            ],
            'Suivre ma commande', self::url($single ? "/mes-commandes/{$single->id}" : '/mes-commandes'),
        ));
        self::mobile($orders->first()->buyer, 'commande_suivi', [
            $orders->pluck('reference')->join(', '),
            $paid ? 'payée et transmise au fournisseur' : 'enregistrée et transmise au fournisseur',
            self::url($single ? "/mes-commandes/{$single->id}" : '/mes-commandes'),
        ]);

        foreach ($orders as $order) {
            self::send($order->shop->owner, fn () => new Notice(
                "Nouvelle commande {$order->reference}",
                [$paid ? 'Vous avez reçu une commande, déjà payée en ligne par le client. Confirmez-la rapidement.' : 'Vous avez reçu une commande. Confirmez-la rapidement pour rassurer votre client.'],
                ['Client' => OrderPresenter::buyerCode($order->buyer_id), 'Articles' => self::items($order), 'Ville' => $order->delivery_city, 'Total' => self::money($order->total)],
                'Confirmer la commande', self::url("/fournisseur/commandes/{$order->id}"),
            ));
            self::mobile($order->shop->owner, 'commande_recue', [$order->reference, self::money($order->total), self::url("/fournisseur/commandes/{$order->id}")]);
        }
    }

    /** Le fournisseur a fait avancer ou annulé la commande : l'acheteur est prévenu. */
    /** Nouveau statut d'une commande. $byTeam : changé par l'équipe DEAL TO DEAL, avec son motif. */
    public static function orderMoved(Order $order, ?string $byTeam = null): void
    {
        $order->loadMissing(['items', 'shop.owner', 'buyer']);
        $hours = (int) config('marketplace.dispute_window_hours');
        [$subject, $line, $action] = match ($order->status) {
            OrderStatus::Confirmed => ["Commande {$order->reference} confirmée", "{$order->shop->name} a confirmé votre commande et la prépare.", 'Suivre ma commande'],
            OrderStatus::Shipped => ["Commande {$order->reference} expédiée", "{$order->shop->name} a expédié votre commande. Elle est en route.", 'Suivre ma commande'],
            OrderStatus::Delivered => ["Commande {$order->reference} livrée", "Vérifiez les articles, puis confirmez la réception. Un problème ? Signalez-le dans les {$hours} h : passé ce délai, la réception est confirmée automatiquement.", 'Vérifier et confirmer'],
            OrderStatus::Cancelled => ["Commande {$order->reference} annulée", $byTeam !== null
                ? "L'équipe DEAL TO DEAL a annulé votre commande. Motif : {$byTeam}"
                : "{$order->shop->name} n'a pas pu honorer votre commande. D'autres fournisseurs proposent peut-être les mêmes produits.", 'Voir la commande'],
            default => [null, null, null],
        };
        if ($subject) {
            self::send($order->buyer, fn () => new Notice($subject, [$line],
                ['Articles' => self::items($order), 'Total' => self::money($order->total)],
                $action, self::url("/mes-commandes/{$order->id}")));
            $step = match ($order->status) {
                OrderStatus::Confirmed => 'confirmée par le fournisseur',
                OrderStatus::Shipped => 'expédiée et en route',
                OrderStatus::Delivered => "livrée : vérifiez-la et confirmez la réception sous {$hours} h",
                default => 'annulée',
            };
            self::mobile($order->buyer, 'commande_suivi', [$order->reference, $step, self::url("/mes-commandes/{$order->id}")]);
        }

        // Le fournisseur apprend que l'équipe est intervenue sur sa commande. Le client reste anonyme.
        if ($byTeam !== null) {
            self::send($order->shop->owner, fn () => new Notice(
                "Commande {$order->reference} : {$order->status->label()} par l'équipe DEAL TO DEAL",
                ["L'équipe DEAL TO DEAL a passé votre commande au statut « {$order->status->label()} ».", "Motif : {$byTeam}"],
                ['Client' => OrderPresenter::buyerCode($order->buyer_id), 'Articles' => self::items($order), 'Total' => self::money($order->total)],
                'Voir la commande', self::url("/fournisseur/commandes/{$order->id}"),
            ));
        }
    }

    /** L'argent payé à la livraison est arrivé chez DEAL TO DEAL : il sera reversé au fournisseur avec ses ventes. */
    public static function cashCollected(Order $order): void
    {
        $order->loadMissing(['items', 'shop.owner']);
        self::send($order->shop->owner, fn () => new Notice(
            "Commande {$order->reference} : paiement à la livraison reçu",
            ["DEAL TO DEAL a bien reçu les ".self::money($order->total)." payés à la livraison.", 'Ce montant, moins la commission, vous sera reversé avec vos autres ventes une fois le délai de réclamation passé.'],
            ['Articles' => self::items($order), 'Total' => self::money($order->total)],
            'Mes reversements', self::url('/fournisseur/reversements'),
        ));
    }

    /** Fournisseurs qui vendent déjà dans ce rayon. Alerte facultative. */
    public static function quoteRequested(QuoteRequest $request): void
    {
        $category = $request->category_id ? Category::find($request->category_id) : null;
        if (! $category) {
            return; // sans rayon, la demande reste visible dans l'espace fournisseur
        }
        // Demande dans un rayon : ses vendeurs. Demande dans une grande catégorie : tous ses rayons.
        $ids = Category::where('parent_id', $category->id)->pluck('id')->push($category->id);
        $shops = Shop::approved()->with('owner')
            ->whereHas('offers.product', fn ($q) => $q->whereIn('category_id', $ids))->get();

        foreach ($shops as $shop) {
            self::sendAlert($shop->owner, fn (string $optOut) => new Notice(
                "Demande de devis : {$request->title}",
                ['Un commerçant cherche un produit de votre rayon. Les premiers devis reçus ont plus de chances d\'être choisis.'],
                array_filter([
                    'Quantité' => self::number($request->quantity)." {$request->unit}",
                    'Livraison' => $request->delivery_city,
                    'Budget par unité' => $request->target_price ? self::money($request->target_price) : null,
                    'Réponse avant le' => $request->expires_at->format('d/m/Y'),
                ]),
                'Envoyer un devis', self::url("/fournisseur/demandes-de-devis/{$request->id}"), optOutUrl: $optOut,
            ));
        }
    }

    public static function quoteReceived(Quote $quote): void
    {
        $quote->loadMissing(['request.buyer', 'shop']);
        self::send($quote->request->buyer, fn () => new Notice(
            "Nouveau devis de {$quote->shop->name}",
            ["Un fournisseur vérifié a répondu à votre demande « {$quote->request->title} »."],
            ['Prix unitaire' => self::money($quote->unit_price), 'Quantité' => self::number($quote->quantity), 'Total' => self::money($quote->total()), 'Valable jusqu\'au' => $quote->valid_until->format('d/m/Y')],
            'Comparer les devis', self::url("/demandes-de-devis/{$quote->request->id}"),
        ));
        self::mobile($quote->request->buyer, 'devis_recu', [$quote->shop->name, str($quote->request->title)->limit(40)->toString(), self::url("/demandes-de-devis/{$quote->request->id}")]);
    }

    public static function disputeOpened(Dispute $dispute): void
    {
        $dispute->loadMissing(['order', 'shop.owner', 'buyer']);
        $rows = ['Commande' => $dispute->order->reference, 'Problème' => $dispute->reason->label(), 'Montant' => self::money($dispute->order->total)];

        self::send($dispute->buyer, fn () => new Notice(
            "Réclamation {$dispute->reference} enregistrée",
            ['Le fournisseur est prévenu. Notre équipe tranche au plus tard le '.$dispute->deadline_at->format('d/m/Y à H:i').'.'],
            $rows, 'Suivre mon dossier', self::url("/reclamations/{$dispute->id}"),
        ));
        self::send($dispute->shop->owner, fn () => new Notice(
            "Réclamation sur la commande {$dispute->order->reference}",
            ['Un client signale un problème. Répondez vite, avec des photos si possible : sans réponse, notre équipe décidera avec les seuls éléments du client.'],
            $rows, 'Répondre', self::url("/fournisseur/reclamations/{$dispute->id}"),
        ));
        self::mobile($dispute->shop->owner, 'reclamation', [$dispute->reference, "un client signale un problème sur la commande {$dispute->order->reference}, répondez vite", self::url("/fournisseur/reclamations/{$dispute->id}")]);
        self::sendToAdmins(fn () => new Notice(
            "Nouvelle réclamation {$dispute->reference}",
            ['À trancher avant le '.$dispute->deadline_at->format('d/m/Y à H:i').'.'],
            [...$rows, 'Fournisseur' => $dispute->shop->name], 'Ouvrir le dossier', self::url("/admin/reclamations/{$dispute->id}"),
        ));
    }

    /** Nouveau message dans le dossier : les autres parties sont prévenues. */
    public static function disputeMessage(Dispute $dispute, User $author, bool $nowInMediation = false): void
    {
        $dispute->loadMissing(['order', 'shop.owner', 'buyer']);
        $from = match ($author->role) {
            Role::Admin => 'L\'équipe DEAL TO DEAL',
            Role::Supplier => 'Le fournisseur',
            default => 'L\'acheteur',
        };
        $notice = fn (string $path) => fn () => new Notice(
            "Nouveau message, réclamation {$dispute->reference}",
            ["{$from} a ajouté un message au dossier de la commande {$dispute->order->reference}."],
            actionLabel: 'Lire et répondre', actionUrl: self::url("{$path}/{$dispute->id}"),
        );
        if (! $author->isBuyer()) {
            self::send($dispute->buyer, $notice('/reclamations'));
        }
        if (! $author->isSupplier()) {
            self::send($dispute->shop->owner, $notice('/fournisseur/reclamations'));
        }
        if ($nowInMediation) {
            self::sendToAdmins(fn () => new Notice(
                "Réclamation {$dispute->reference} prête à trancher",
                ["{$dispute->shop->name} a répondu. Vous pouvez décider."],
                ['Commande' => $dispute->order->reference, 'Avant le' => $dispute->deadline_at->format('d/m/Y à H:i')],
                'Ouvrir le dossier', self::url("/admin/reclamations/{$dispute->id}"),
            ));
        }
    }

    public static function disputeWithdrawn(Dispute $dispute): void
    {
        $dispute->loadMissing(['order', 'shop.owner']);
        self::send($dispute->shop->owner, fn () => new Notice(
            "Réclamation {$dispute->reference} retirée",
            ["Le client a retiré sa réclamation. La commande {$dispute->order->reference} est marquée comme reçue."],
            actionLabel: 'Voir le dossier', actionUrl: self::url("/fournisseur/reclamations/{$dispute->id}"),
        ));
    }

    public static function disputeDecided(Dispute $dispute): void
    {
        $dispute->loadMissing(['order', 'shop.owner', 'buyer']);
        $rows = ['Commande' => $dispute->order->reference, 'Décision' => $dispute->decision->label()];
        if ($dispute->refund_amount > 0) {
            $rows['Montant remboursé'] = self::money($dispute->refund_amount);
        }
        $next = match ($dispute->decision) {
            DisputeDecision::Rejected => null,
            DisputeDecision::ReturnAndRefund => 'Le remboursement est fait après le retour de la marchandise.',
            default => 'Vous recevrez un e-mail quand le remboursement sera fait.',
        };
        self::send($dispute->buyer, fn () => new Notice(
            "Décision sur votre réclamation {$dispute->reference}",
            array_values(array_filter(['Notre équipe a étudié les éléments des deux parties.', $next])),
            $rows, 'Lire l\'explication', self::url("/reclamations/{$dispute->id}"),
        ));
        self::send($dispute->shop->owner, fn () => new Notice(
            "Décision sur la réclamation {$dispute->reference}",
            ['Notre équipe a étudié les éléments des deux parties.'],
            $rows, 'Lire l\'explication', self::url("/fournisseur/reclamations/{$dispute->id}"),
        ));
        $decision = 'décision rendue ('.mb_strtolower($dispute->decision->label()).')';
        self::mobile($dispute->buyer, 'reclamation', [$dispute->reference, $decision, self::url("/reclamations/{$dispute->id}")]);
        self::mobile($dispute->shop->owner, 'reclamation', [$dispute->reference, $decision, self::url("/fournisseur/reclamations/{$dispute->id}")]);
    }

    public static function disputeRefunded(Dispute $dispute): void
    {
        $dispute->loadMissing(['order', 'buyer']);
        self::send($dispute->buyer, fn () => new Notice(
            'Votre remboursement est fait',
            ["Le remboursement de la réclamation {$dispute->reference} a été envoyé."],
            ['Commande' => $dispute->order->reference, 'Montant' => self::money($dispute->refund_amount)],
            'Voir le dossier', self::url("/reclamations/{$dispute->id}"),
        ));
    }

    public static function shopReviewed(Shop $shop): void
    {
        $shop->loadMissing('owner');
        if ($shop->status === ShopStatus::Approved) {
            self::mobile($shop->owner, 'boutique_validee', [$shop->name, self::url('/fournisseur')]);
        }
        match ($shop->status) {
            ShopStatus::Approved => self::send($shop->owner, fn () => new Notice(
                'Votre boutique est validée',
                ["{$shop->name} porte maintenant le badge « Vérifié ». Vos produits publiés sont visibles et vous pouvez répondre aux demandes de devis."],
                actionLabel: 'Ouvrir mon espace', actionUrl: self::url('/fournisseur'),
            )),
            ShopStatus::Suspended => self::send($shop->owner, fn () => new Notice(
                'Votre boutique est suspendue',
                ["{$shop->name} n'est plus visible sur DEAL TO DEAL. Répondez à cet e-mail pour en connaître la raison et régler la situation."],
            )),
            default => null,
        };
    }

    public static function productReviewed(Product $product): void
    {
        $owner = $product->loadMissing('creatorShop.owner')->creatorShop?->owner;
        match ($product->status) {
            ProductStatus::Published => self::send($owner, fn () => new Notice(
                'Votre produit est en ligne',
                ["« {$product->name} » est publié dans le catalogue."],
                actionLabel: 'Voir la fiche', actionUrl: self::url("/produits/{$product->slug}"),
            )),
            ProductStatus::Rejected => self::send($owner, fn () => new Notice(
                'Votre produit n\'a pas été accepté',
                ["« {$product->name} » n'a pas été publié. Vérifiez la photo, le nom et la description, puis enregistrez à nouveau la fiche."],
                actionLabel: 'Corriger mes produits', actionUrl: self::url('/fournisseur/produits'),
            )),
            default => null,
        };
    }

    /** L'équipe a modifié l'offre d'un fournisseur : il est toujours prévenu, c'est son prix. */
    public static function offerChangedByAdmin(Offer $offer): void
    {
        $offer->loadMissing('shop.owner', 'product');
        self::send($offer->shop?->owner, fn () => new Notice(
            'DEAL TO DEAL a modifié votre offre',
            [
                "L'équipe DEAL TO DEAL a mis à jour votre offre sur « {$offer->product->name} ».",
                'Prix de base : '.number_format($offer->price, 0, ',', ' ').' FCFA · stock : '.$offer->stock.'.',
            ],
            actionLabel: 'Voir mon offre', actionUrl: self::url("/fournisseur/produits/{$offer->id}/edit"),
        ));
    }

    /**
     * Un seul e-mail par série de messages : si le destinataire en a déjà un
     * non lu dans cette conversation, il est déjà prévenu. Alerte facultative.
     */
    public static function messageSent(Message $message): void
    {
        $conversation = $message->conversation()->with(['shop.owner', 'buyer'])->first();
        $alreadyWarned = $conversation->messages()->whereKeyNot($message->id)
            ->where('sender_id', $message->sender_id)->whereNull('read_at')->exists();
        if ($alreadyWarned) {
            return;
        }
        $toSupplier = $message->sender_id === $conversation->buyer_id;
        $from = $toSupplier ? 'Client '.OrderPresenter::buyerCode($conversation->buyer_id) : $conversation->shop->name;

        $url = self::url($toSupplier ? "/fournisseur/messages/{$conversation->buyer_id}" : "/messages/{$conversation->shop->slug}");
        self::mobile($toSupplier ? $conversation->shop->owner : $conversation->buyer, 'nouveau_message', [$from, $url]);
        self::sendAlert($toSupplier ? $conversation->shop->owner : $conversation->buyer, fn (string $optOut) => new Notice(
            "Nouveau message de {$from}",
            ['« '.str($message->body)->squish()->limit(160).' »'],
            actionLabel: 'Répondre',
            actionUrl: self::url($toSupplier ? "/fournisseur/messages/{$conversation->buyer_id}" : "/messages/{$conversation->shop->slug}"),
            note: 'Répondez sur le site : une réponse à cet e-mail n\'arrive pas à votre interlocuteur.', optOutUrl: $optOut,
        ));
    }

    /** Sécurité : tout changement des paiements est signalé à chaque super administrateur. */
    public static function paymentSettingsChanged(User $author, array $changes): void
    {
        User::where('role', Role::Admin)->where('is_super_admin', true)->where('is_active', true)->get()
            ->each(fn (User $admin) => self::send($admin, fn () => new Notice(
                'Paramètres de paiement modifiés',
                ["{$author->name} vient de modifier les paramètres de paiement :", ...$changes],
                actionLabel: 'Voir les paramètres', actionUrl: self::url('/admin/parametres/paiement'),
                note: 'Ce changement ne vient ni de vous ni d\'un collègue ? Changez votre mot de passe tout de suite et vérifiez les clés de paiement.',
            )));
    }

    /** Sécurité : les clés WhatsApp et SMS permettent d'écrire aux clients au nom de DEAL TO DEAL. */
    public static function messagingSettingsChanged(User $author, array $changes): void
    {
        User::where('role', Role::Admin)->where('is_super_admin', true)->where('is_active', true)->get()
            ->each(fn (User $admin) => self::send($admin, fn () => new Notice(
                'Paramètres des messages WhatsApp et SMS modifiés',
                ["{$author->name} vient de modifier les paramètres des messages :", ...$changes],
                actionLabel: 'Voir les paramètres', actionUrl: self::url('/admin/parametres/messages'),
                note: 'Ce changement ne vient ni de vous ni d\'un collègue ? Changez votre mot de passe tout de suite et vérifiez les clés.',
            )));
    }

    /** Paramètres du site, des e-mails ou de l'équipe modifiés : tous les super administrateurs sont prévenus. */
    public static function siteSettingsChanged(User $author, string $title, array $changes, string $path): void
    {
        User::where('role', Role::Admin)->where('is_super_admin', true)->where('is_active', true)->get()
            ->each(fn (User $admin) => self::send($admin, fn () => new Notice(
                $title,
                ["{$author->name} vient de faire ces changements :", ...$changes],
                actionLabel: 'Voir les paramètres', actionUrl: self::url($path),
                note: 'Ce changement ne vient ni de vous ni d\'un collègue ? Changez votre mot de passe tout de suite.',
            )));
    }

    /** Nouveau membre de l'équipe d'administration : il choisit lui-même son mot de passe. */
    public static function adminInvited(User $user, User $by, string $token): void
    {
        self::send($user, fn () => new Notice(
            'Votre accès à l\'administration de '.config('app.name'),
            [
                "{$by->name} vous a ouvert un compte dans l'équipe d'administration.",
                'Cliquez sur le bouton pour choisir votre mot de passe. Vous vous connecterez ensuite avec cette adresse e-mail'.($user->login_phone ? ' ou votre numéro de téléphone.' : '.'),
            ],
            actionLabel: 'Choisir mon mot de passe',
            actionUrl: self::url("/mot-de-passe/nouveau/{$token}?email=".urlencode($user->email)),
            note: 'Ce lien est valable '.config('auth.passwords.users.expire').' minutes. Passé ce délai, utilisez « Mot de passe oublié » sur la page de connexion.',
        ));
    }

    /** Argent reçu qui ne règle pas normalement une commande : l'équipe doit vérifier, et rembourser si besoin. */
    public static function paymentProblem(Payment $payment, string $problem): void
    {
        $payment->loadMissing('buyer', 'orders');
        self::sendToAdmins(fn () => new Notice(
            "Paiement {$payment->reference} à vérifier",
            [$problem, 'Vérifiez ce paiement dans l\'espace de l\'agrégateur, puis remboursez le client ou réglez la commande à la main.'],
            [
                'Client' => trim("{$payment->buyer?->name} · ".OrderPresenter::buyerCode($payment->buyer_id)),
                'Commandes' => $payment->orders->pluck('reference')->join(', ') ?: '—',
                'Montant attendu' => self::money($payment->amount),
                'Agrégateur' => "{$payment->provider} ({$payment->mode})",
            ],
            'Voir les commandes', self::url('/admin/commandes'),
        ));
    }

    /** Commande annulée faute de paiement : le stock est remis en vente. */
    public static function unpaidOrderCancelled(Order $order): void
    {
        $order->loadMissing('buyer');
        self::send($order->buyer, fn () => new Notice(
            "Commande {$order->reference} annulée",
            ['Le paiement n\'a pas été reçu à temps : la commande est annulée et les articles sont remis en vente.', 'Vous pouvez commander à nouveau quand vous le souhaitez.'],
            ['Total' => self::money($order->total)],
            'Voir le catalogue', self::url('/catalogue'),
        ));
    }

    /** Reversement enregistré par l'équipe : le fournisseur voit le détail et peut vérifier son compte. */
    public static function payoutRecorded(Payout $payout): void
    {
        $payout->loadMissing('shop.owner');
        $rows = [
            'Référence' => $payout->reference,
            'Commandes' => (string) $payout->orders_count,
            'Ventes' => self::money($payout->sales_total),
        ];
        if ($payout->refunds_total > 0) {
            $rows['Remboursé aux clients'] = '− '.self::money($payout->refunds_total);
        }
        $rows['Commission DEAL TO DEAL'] = '− '.self::money($payout->commission_total);
        if ($payout->collected_by_supplier > 0) {
            $rows['Déjà encaissé à la livraison'] = '− '.self::money($payout->collected_by_supplier);
        }

        [$subject, $line] = match (true) {
            $payout->amount > 0 => [
                'Reversement de '.self::money($payout->amount).' envoyé',
                'Nous avons envoyé '.self::money($payout->amount).' sur votre compte '.(Payouts::METHODS[$payout->method] ?? '')." {$payout->account_number}.",
            ],
            $payout->amount < 0 => [
                'Commissions réglées : '.self::money(-$payout->amount),
                'Nous avons bien reçu '.self::money(-$payout->amount).' pour les commissions de vos ventes payées à la livraison. Merci.',
            ],
            default => ['Ventes soldées', 'Ces ventes sont soldées : rien à verser ni à recevoir.'],
        };
        if ($payout->transaction_reference) {
            $rows['Transaction'] = $payout->transaction_reference;
        }

        if ($payout->amount > 0) {
            self::mobile($payout->shop->owner, 'reversement_envoye', [
                self::money($payout->amount),
                trim((Payouts::METHODS[$payout->method] ?? '').' •• '.substr((string) $payout->account_number, -4)),
                $payout->reference,
            ]);
        }
        self::send($payout->shop->owner, fn () => new Notice(
            $subject, [$line], $rows, 'Voir le détail', self::url('/fournisseur/reversements'),
            note: 'Une somme ne correspond pas ? Répondez à cet e-mail en indiquant la référence du reversement.',
        ));
    }

    /** Sécurité : un compte de reversement changé à l'insu du fournisseur détournerait ses ventes. */
    public static function payoutAccountChanged(Shop $shop, bool $first): void
    {
        $shop->loadMissing('owner');
        self::send($shop->owner, fn () => new Notice(
            $first ? 'Compte de reversement enregistré' : 'Votre compte de reversement a changé',
            [$first ? 'Vos ventes vous seront versées sur ce compte.' : 'Vos prochains reversements partiront sur ce nouveau compte.'],
            [
                'Moyen' => Payouts::METHODS[$shop->payout_method] ?? $shop->payout_method,
                'Numéro' => '•• •• '.substr($shop->payout_number, -4),
                'Titulaire' => (string) $shop->payout_name,
            ],
            'Vérifier mon compte', self::url('/fournisseur/reversements'),
            note: 'Ce changement ne vient pas de vous ? Changez votre mot de passe tout de suite et répondez à cet e-mail : nous bloquerons les reversements.',
        ));
    }

    /** Lien signé pour couper les alertes facultatives sans se connecter. */
    public static function preferencesUrl(User $user): string
    {
        return self::url(URL::signedRoute('emails.preferences', ['user' => $user->id], absolute: false));
    }

    /** Message WhatsApp ou SMS, en plus de l'e-mail. Ne bloque jamais l'action. */
    private static function mobile(?User $user, string $template, array $values, bool $always = false): void
    {
        if (! $user) {
            return;
        }
        try {
            // En ligne, le message part en arrière-plan : la personne n'attend pas Meta ou Orange.
            SendMobileMessage::dispatch($user->id, $template, $values, $always)->afterCommit();
        } catch (Throwable $e) {
            report($e);
        }
    }

    private static function sendAlert(?User $user, callable $notice): void
    {
        if ($user?->email_alerts) {
            self::send($user, fn () => $notice(self::preferencesUrl($user)));
        }
    }

    private static function sendToAdmins(callable $notice): void
    {
        User::where('role', Role::Admin)->where('is_active', true)->get()->each(fn (User $admin) => self::send($admin, $notice));
    }

    private static function send(?User $user, callable $notice): void
    {
        if (! $user?->is_active) {
            return;
        }
        try {
            $user->notify($notice());
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Toujours à partir de APP_URL, jamais de l'adresse envoyée par le navigateur. */
    private static function url(string $path): string
    {
        return rtrim(config('app.url'), '/').$path;
    }

    private static function items(Order $order): string
    {
        $first = $order->items->first()?->product_name ?? '';
        $others = $order->items->count() - 1;

        return $others > 0 ? "{$first} et {$others} autre".($others > 1 ? 's' : '') : $first;
    }

    private static function number(int $value): string
    {
        return number_format($value, 0, ',', "\u{00A0}");
    }

    private static function money(int $value): string
    {
        return self::number($value)."\u{00A0}FCFA";
    }
}
