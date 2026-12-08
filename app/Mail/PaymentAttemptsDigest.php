<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Récapitulatif quotidien des tentatives de paiement Stripe (demande
 * client, 08/12/2026) — envoyé au développeur uniquement (voir
 * config('services.payment_attempts_digest.email') et
 * App\Console\Commands\SendPaymentAttemptsDigest), jamais à l'équipe
 * commerciale. Volontairement PAS `ShouldQueue` : déjà envoyé de façon
 * synchrone depuis une commande console (webcron), pas depuis une requête
 * HTTP à garder rapide.
 */
class PaymentAttemptsDigest extends Mailable
{
    use Queueable;

    /** @param Collection<int, \App\Models\PaymentAttempt> $attempts */
    public function __construct(public Collection $attempts) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.config('app.name').'] Tentatives de paiement Stripe — '.now()->translatedFormat('d F Y'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'emails.payment-attempts-digest',
            with: ['attempts' => $this->attempts],
        );
    }
}
