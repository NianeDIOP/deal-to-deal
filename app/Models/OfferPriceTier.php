<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfferPriceTier extends Model
{
    protected $fillable = ['offer_id', 'min_quantity', 'unit_price'];

    protected function casts(): array
    {
        return ['min_quantity' => 'integer', 'unit_price' => 'integer'];
    }

    public function offer(): BelongsTo
    {
        return $this->belongsTo(Offer::class);
    }
}
