<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * E-mail aux couleurs de DEAL TO DEAL. Le contenu est déjà rédigé (et masqué
 * si besoin) par App\Support\Notify : ici, on ne fait que la mise en page.
 */
class Notice extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [60, 600];

    /**
     * @param  string[]  $lines
     * @param  array<string, string>  $rows  petit tableau récapitulatif
     */
    public function __construct(
        public string $subject,
        public array $lines,
        public array $rows = [],
        public ?string $actionLabel = null,
        public ?string $actionUrl = null,
        public ?string $note = null,
        public ?string $optOutUrl = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        // Vues maison plutôt que le gabarit Markdown : un nom de produit ou de
        // boutique ne peut pas y glisser un lien.
        return (new MailMessage)->subject($this->subject)->view(
            ['emails.notice', 'emails.notice-text'],
            [
                'name' => $notifiable->name,
                'title' => $this->subject,
                'lines' => $this->lines,
                'rows' => $this->rows,
                'actionLabel' => $this->actionLabel,
                'actionUrl' => $this->actionUrl,
                'note' => $this->note,
                'optOutUrl' => $this->optOutUrl,
                'siteUrl' => rtrim(config('app.url'), '/'),
            ],
        );
    }
}
