<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Note interne ou trace d'intervention de l'équipe sur une commande. Jamais montrée à l'acheteur ni au fournisseur. */
class OrderNote extends Model
{
    public const NOTE = 'note';
    public const ACTION = 'action';

    protected $fillable = ['order_id', 'user_id', 'kind', 'body'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
