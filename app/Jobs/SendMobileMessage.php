<?php

namespace App\Jobs;

use App\Messaging\Messenger;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Message WhatsApp ou SMS envoyé en arrière-plan. Un seul essai : Messenger note
 * lui-même l'échec dans le journal et passe au SMS si besoin, sans doublon.
 */
class SendMobileMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(
        public int $userId,
        public string $template,
        public array $values,
        public bool $always = false,
    ) {}

    public function handle(): void
    {
        Messenger::toUser(User::find($this->userId), $this->template, $this->values, $this->always);
    }
}
