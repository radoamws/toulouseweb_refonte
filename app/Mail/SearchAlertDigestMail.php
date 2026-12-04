<?php

namespace App\Mail;

use App\Models\SearchAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/**
 * Email d'alerte recherche — voir App\Console\Commands\SendSearchAlerts.
 * Même raisonnement que App\Mail\NewsletterMail (ShouldQueue + mailer
 * 'brevo' choisi à l'APPEL, jamais ici, voir son docblock pour le bug déjà
 * trouvé sur ce point précis).
 */
class SearchAlertDigestMail extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public SearchAlert $alert,
        public Collection $items,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "ToulouseWeb — nouveautés pour « {$this->alert->query} »");
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.search-alert-digest',
            with: [
                'alert' => $this->alert,
                'items' => $this->items,
                'unsubscribeUrl' => route('recherche.alerte.unsubscribe', $this->alert->unsubscribe_token),
            ],
        );
    }
}
