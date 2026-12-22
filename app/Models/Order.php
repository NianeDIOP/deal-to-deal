<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Support\PaymentSettings;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'reference', 'checkout_reference', 'buyer_id', 'shop_id', 'status',
        'payment_method', 'payment_status', 'subtotal', 'delivery_fee', 'total',
        'delivery_name', 'delivery_phone', 'delivery_city', 'delivery_address', 'note',
        'confirmed_at', 'shipped_at', 'delivered_at', 'cancelled_at',
        'received_at', 'received_automatically', 'payment_id',
        'commission_rate', 'payout_id', 'commission_amount', 'payout_amount',
        'cash_collected_at', 'cash_collected_by', 'cash_reference',
    ];

    protected static function booted(): void
    {
        // Le taux est figé à la commande : un changement plus tard ne touche pas les ventes passées.
        static::creating(function (Order $order) {
            $order->commission_rate ??= PaymentSettings::commissionRate();
        });
    }

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'integer',
            'delivery_fee' => 'integer',
            'total' => 'integer',
            'confirmed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'received_at' => 'datetime',
            'received_automatically' => 'boolean',
            'cancelled_at' => 'datetime',
            'cash_collected_at' => 'datetime',
            'commission_rate' => 'float',
            'commission_amount' => 'integer',
            'payout_amount' => 'integer',
        ];
    }

    public static function newReference(string $prefix = 'CMD'): string
    {
        do {
            $reference = $prefix.'-'.now()->format('ymd').'-'.Str::upper(Str::random(5));
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(Dispute::class);
    }

    /**
     * L'acheteur peut signaler un problème tant que la commande est en route,
     * puis pendant 48 h après la livraison. Une seule réclamation par commande.
     */
    public function canBeDisputed(): bool
    {
        if ($this->dispute()->exists()) {
            return false;
        }

        return $this->status === OrderStatus::Shipped
            || ($this->status === OrderStatus::Delivered && $this->delivered_at?->gt(now()->subHours((int) config('marketplace.dispute_window_hours'))));
    }

    /** Commandes livrées dont la réception peut être confirmée d'office : délai passé, aucun litige ouvert. */
    public function scopeAwaitingAutomaticReception(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Delivered)->whereNull('received_at')
            ->where('delivered_at', '<=', now()->subHours((int) config('marketplace.dispute_window_hours')))
            ->whereDoesntHave('dispute', fn (Builder $q) => $q->open());
    }

    public function confirmReception(bool $automatic = false): void
    {
        if ($this->status === OrderStatus::Shipped) {
            $this->moveTo(OrderStatus::Delivered);
        }
        if ($this->received_at === null) {
            $this->update(['received_at' => now(), 'received_automatically' => $automatic]);
        }
    }

    /** Notes internes et interventions de l'équipe, les plus récentes d'abord. */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest()->latest('id');
    }

    public function cashCollector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cash_collected_by');
    }

    /** Paiement à la livraison dont l'argent n'a pas encore été remis à DEAL TO DEAL. */
    public function awaitsCashCollection(): bool
    {
        return $this->payment_method === PaymentMethod::CashOnDelivery
            && $this->cash_collected_at === null
            && $this->payment_status === PaymentStatus::Pending
            && $this->status !== OrderStatus::Cancelled;
    }

    /** L'argent payé à la livraison peut être enregistré dès que la commande est en route. */
    public function canRecordCash(): bool
    {
        return $this->awaitsCashCollection()
            && in_array($this->status, [OrderStatus::Shipped, OrderStatus::Delivered], true);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(Payout::class);
    }

    /**
     * Ventes que l'équipe peut solder avec le fournisseur : réception confirmée, délai de
     * réclamation passé, aucun litige ouvert, et l'argent reçu par DEAL TO DEAL : paiement en ligne,
     * ou argent de la livraison remis à l'équipe (la commande passe alors « payée »).
     */
    public function scopeReadyForPayout(Builder $query): Builder
    {
        return $query->whereNull('payout_id')
            ->where('status', OrderStatus::Delivered)->whereNotNull('received_at')
            ->where('delivered_at', '<=', now()->subHours((int) config('marketplace.dispute_window_hours')))
            ->whereDoesntHave('dispute', fn (Builder $q) => $q->open())
            ->whereIn('payment_status', [PaymentStatus::Paid, PaymentStatus::Refunded]);
    }

    /** Ventes encore en cours dont l'argent reviendra au fournisseur plus tard. */
    public function scopeAwaitingPayout(Builder $query): Builder
    {
        return $query->whereNull('payout_id')
            ->whereIn('status', [OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered])
            ->where(fn (Builder $q) => $q->where('payment_method', PaymentMethod::CashOnDelivery)
                ->orWhereIn('payment_status', [PaymentStatus::Paid, PaymentStatus::Refunded]))
            ->whereNotIn('orders.id', static::query()->readyForPayout()->select('orders.id'));
    }

    /** Remet en vente le stock réservé par une commande annulée. */
    public function releaseStock(): void
    {
        foreach ($this->items()->with('offer')->get() as $item) {
            $item->offer?->increment('stock', $item->quantity);
            $item->offer?->decrement('sold_count', min($item->quantity, $item->offer->sold_count));
        }
    }

    /** Applique un nouveau statut et date l'étape correspondante. */
    public function moveTo(OrderStatus $status): void
    {
        $this->status = $status;
        $column = match ($status) {
            OrderStatus::Confirmed => 'confirmed_at',
            OrderStatus::Shipped => 'shipped_at',
            OrderStatus::Delivered => 'delivered_at',
            OrderStatus::Cancelled => 'cancelled_at',
            default => null,
        };
        if ($column) {
            $this->{$column} = now();
        }
        $this->save();
    }
}
