<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Un message WhatsApp ou SMS parti (ou simulé, ou échoué). */
class OutboundMessage extends Model
{
    public const SIMULATED = 'simule';
    public const SENT = 'envoye';
    public const FAILED = 'echec';

    protected $fillable = ['user_id', 'channel', 'to', 'template', 'body', 'status', 'segments', 'provider_id', 'error'];

    protected function casts(): array
    {
        return ['segments' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Coût estimé en FCFA : rien pour un essai simulé ou un échec. */
    public function cost(): float
    {
        if ($this->status !== self::SENT) {
            return 0;
        }

        return $this->channel === 'sms' ? $this->segments * config('messaging.cost.sms') : config('messaging.cost.whatsapp');
    }
}
