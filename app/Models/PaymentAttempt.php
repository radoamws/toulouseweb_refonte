<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Historique de chaque évènement du parcours de paiement Stripe des fiches
 * annuaire (demande client, 08/12/2026 : "je voudrais un log si le paiement
 * avait été bloqué ou pas") — une ligne par évènement (pas une ligne mise à
 * jour), pour garder une trace même d'un paiement jamais arrivé à son terme.
 * `listing_title`/`email` sont des instantanés au moment de l'évènement
 * (pas une relation vivante) : une fiche peut être renommée/supprimée après
 * coup sans que l'historique n'en soit affecté. Consommé par
 * App\Console\Commands\SendPaymentAttemptsDigest, voir
 * TECHNICAL_DOCUMENTATION.md.
 */
class PaymentAttempt extends Model
{
    public const ORIGIN_SUBMISSION = 'depot_fiche';

    public const ORIGIN_EDIT_SPACE = 'espace_client';

    public const STATUS_INITIATED = 'initiated';

    public const STATUS_BLOCKED = 'blocked';

    public const STATUS_SUCCEEDED = 'succeeded';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_WEBHOOK_REJECTED = 'webhook_rejected';

    protected $fillable = [
        'listing_id', 'origin', 'status', 'listing_title', 'email',
        'stripe_checkout_session_id', 'amount_cents', 'note',
    ];

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** Fabrique centralisée : évite de répéter l'instantané titre/email à chaque point d'appel (ListingController, ListingPaymentController, StripePaymentService, StripeWebhookController). */
    public static function logFor(?Listing $listing, ?string $origin, string $status, ?string $sessionId = null, ?string $note = null): self
    {
        return self::create([
            'listing_id' => $listing?->id,
            'origin' => $origin,
            'status' => $status,
            'listing_title' => $listing?->title,
            'email' => $listing ? ($listing->submitter_email ?: $listing->email) : null,
            'stripe_checkout_session_id' => $sessionId,
            'amount_cents' => config('services.stripe.listing_price_cents'),
            'note' => $note,
        ]);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_INITIATED => 'Lancé vers Stripe',
            self::STATUS_BLOCKED => 'Bloqué (erreur)',
            self::STATUS_SUCCEEDED => 'Payé',
            self::STATUS_CANCELLED => 'Annulé par le client',
            self::STATUS_WEBHOOK_REJECTED => 'Rejeté (webhook)',
            default => $this->status,
        };
    }

    public function originLabel(): string
    {
        return match ($this->origin) {
            self::ORIGIN_SUBMISSION => 'Dépôt de fiche',
            self::ORIGIN_EDIT_SPACE => 'Espace client',
            default => '—',
        };
    }
}
