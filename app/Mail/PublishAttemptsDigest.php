<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Récapitulatif quotidien des 4 formulaires publics de dépôt (demande
 * client, 10/12/2026 : comprendre si les visiteurs reculent devant le
 * formulaire — tarif fiche payante, difficulté à le remplir...). Réservé
 * au développeur (voir config('services.publish_attempts_digest.email') et
 * App\Console\Commands\SendPublishAttemptsDigest), pas à l'équipe
 * commerciale — données encore brutes (pas d'interprétation produite ici).
 *
 * @param array<int, array{label: string, visits: int, succeeded: int, failed: int}> $funnel
 * @param Collection<int, \App\Models\PublishAttempt> $failedAttempts
 */
class PublishAttemptsDigest extends Mailable
{
    use Queueable;

    public function __construct(public array $funnel, public Collection $failedAttempts) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.config('app.name').'] Formulaires de dépôt — '.now()->translatedFormat('d F Y'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.publish-attempts-digest',
            with: ['funnel' => $this->funnel, 'failedAttempts' => $this->failedAttempts],
        );
    }
}
