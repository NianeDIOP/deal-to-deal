<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Échange entre un acheteur et un fournisseur, sans coordonnées.
 */
class Conversation extends Model
{
    protected $fillable = ['buyer_id', 'shop_id', 'last_message_at'];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function lastMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /** Conversations d'un utilisateur, selon son rôle. */
    public function scopeFor(Builder $query, User $user): Builder
    {
        return $user->isSupplier()
            ? $query->where('shop_id', $user->shop?->id)
            : $query->where('buyer_id', $user->id);
    }

    /** Nombre de messages reçus et pas encore lus. */
    public static function unreadFor(User $user): int
    {
        return Message::whereNull('read_at')->where('sender_id', '!=', $user->id)
            ->whereHas('conversation', fn (Builder $q) => $q->for($user))->count();
    }
}
