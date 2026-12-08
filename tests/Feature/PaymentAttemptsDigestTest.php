<?php

namespace Tests\Feature;

use App\Mail\PaymentAttemptsDigest;
use App\Models\PaymentAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Récapitulatif quotidien des tentatives de paiement Stripe (demande
 * client, 08/12/2026), voir App\Console\Commands\SendPaymentAttemptsDigest.
 * Réservé au développeur — VOLONTAIREMENT un destinataire séparé de
 * `ADMIN_NOTIFICATION_EMAILS` (jamais Erick, contenu technique).
 */
class PaymentAttemptsDigestTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_the_digest_to_the_configured_developer_email_only(): void
    {
        Mail::fake();
        config([
            'services.payment_attempts_digest.email' => 'rado.rakotoarivelo@amws.space',
            'services.admin_notifications.emails' => ['erick@example.test'],
        ]);

        PaymentAttempt::create([
            'status' => PaymentAttempt::STATUS_INITIATED,
            'origin' => PaymentAttempt::ORIGIN_SUBMISSION,
            'listing_title' => 'Boulangerie du quartier',
            'email' => 'proprietaire@example.test',
        ]);

        $this->artisan('payments:send-attempts-digest')->assertExitCode(0);

        Mail::assertSent(PaymentAttemptsDigest::class, function (PaymentAttemptsDigest $mail) {
            return $mail->hasTo('rado.rakotoarivelo@amws.space')
                && ! $mail->hasTo('erick@example.test')
                && $mail->attempts->count() === 1;
        });
    }

    public function test_sends_nothing_when_no_developer_email_is_configured(): void
    {
        Mail::fake();
        config(['services.payment_attempts_digest.email' => null]);

        PaymentAttempt::create(['status' => PaymentAttempt::STATUS_INITIATED]);

        $this->artisan('payments:send-attempts-digest')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    /** Un email quotidien même "RAS" confirme que la surveillance tourne toujours. */
    public function test_sends_an_empty_digest_when_there_were_no_attempts(): void
    {
        Mail::fake();
        config(['services.payment_attempts_digest.email' => 'rado.rakotoarivelo@amws.space']);

        $this->artisan('payments:send-attempts-digest')->assertExitCode(0);

        Mail::assertSent(PaymentAttemptsDigest::class, fn (PaymentAttemptsDigest $mail) => $mail->attempts->isEmpty());
    }

    public function test_only_includes_attempts_from_the_last_24_hours(): void
    {
        Mail::fake();
        config(['services.payment_attempts_digest.email' => 'rado.rakotoarivelo@amws.space']);

        // `created_at` n'est pas mass-assignable (hors `$fillable`) — forcé après coup pour simuler une entrée d'il y a 2 jours.
        tap(PaymentAttempt::create(['status' => PaymentAttempt::STATUS_INITIATED]))
            ->forceFill(['created_at' => now()->subDays(2)])->save();
        PaymentAttempt::create(['status' => PaymentAttempt::STATUS_SUCCEEDED]);

        $this->artisan('payments:send-attempts-digest');

        Mail::assertSent(PaymentAttemptsDigest::class, fn (PaymentAttemptsDigest $mail) => $mail->attempts->count() === 1
            && $mail->attempts->first()->status === PaymentAttempt::STATUS_SUCCEEDED);
    }
}
