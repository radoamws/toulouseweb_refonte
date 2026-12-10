<?php

namespace Tests\Feature;

use App\Mail\PublishAttemptsDigest;
use App\Models\PageView;
use App\Models\PublishAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Récapitulatif quotidien des 4 formulaires publics de dépôt (demande
 * client, 10/12/2026), voir App\Console\Commands\SendPublishAttemptsDigest.
 * Réservé au développeur — VOLONTAIREMENT un destinataire séparé d'
 * ADMIN_NOTIFICATION_EMAILS (même raisonnement que le digest Stripe).
 */
class PublishAttemptsDigestTest extends TestCase
{
    use RefreshDatabase;

    public function test_sends_the_digest_to_the_configured_developer_email_with_the_funnel_per_entity(): void
    {
        Mail::fake();
        config([
            'services.publish_attempts_digest.email' => 'rado.rakotoarivelo@amws.space',
            'services.admin_notifications.emails' => ['erick@example.test'],
        ]);

        PageView::create(['entity_type' => 'etablissement_create', 'path' => '/annuaire/deposer']);
        PageView::create(['entity_type' => 'etablissement_create', 'path' => '/annuaire/deposer']);
        PublishAttempt::logFor(PublishAttempt::TYPE_LISTING, PublishAttempt::STATUS_SUCCEEDED, 'a@example.test');
        PublishAttempt::logFor(PublishAttempt::TYPE_LISTING, PublishAttempt::STATUS_FAILED, 'b@example.test', 'Le champ titre est obligatoire.');

        $this->artisan('publish:send-attempts-digest')->assertExitCode(0);

        Mail::assertSent(PublishAttemptsDigest::class, function (PublishAttemptsDigest $mail) {
            $listingRow = collect($mail->funnel)->firstWhere('label', 'Fiche annuaire');

            return $mail->hasTo('rado.rakotoarivelo@amws.space')
                && ! $mail->hasTo('erick@example.test')
                && $listingRow['visits'] === 2
                && $listingRow['succeeded'] === 1
                && $listingRow['failed'] === 1
                && $mail->failedAttempts->count() === 1;
        });
    }

    public function test_sends_nothing_when_no_developer_email_is_configured(): void
    {
        Mail::fake();
        config(['services.publish_attempts_digest.email' => null]);

        PublishAttempt::logFor(PublishAttempt::TYPE_CLASSIFIED, PublishAttempt::STATUS_SUCCEEDED);

        $this->artisan('publish:send-attempts-digest')->assertExitCode(0);

        Mail::assertNothingSent();
    }

    public function test_sends_a_digest_with_zeroes_when_nothing_happened(): void
    {
        Mail::fake();
        config(['services.publish_attempts_digest.email' => 'rado.rakotoarivelo@amws.space']);

        $this->artisan('publish:send-attempts-digest')->assertExitCode(0);

        Mail::assertSent(PublishAttemptsDigest::class, fn (PublishAttemptsDigest $mail) => $mail->failedAttempts->isEmpty()
            && collect($mail->funnel)->every(fn ($row) => $row['visits'] === 0 && $row['succeeded'] === 0 && $row['failed'] === 0));
    }

    public function test_only_includes_the_last_24_hours(): void
    {
        Mail::fake();
        config(['services.publish_attempts_digest.email' => 'rado.rakotoarivelo@amws.space']);

        tap(PublishAttempt::logFor(PublishAttempt::TYPE_NEWS, PublishAttempt::STATUS_FAILED))
            ->forceFill(['created_at' => now()->subDays(2)])->save();
        PublishAttempt::logFor(PublishAttempt::TYPE_NEWS, PublishAttempt::STATUS_FAILED);

        $this->artisan('publish:send-attempts-digest');

        Mail::assertSent(PublishAttemptsDigest::class, fn (PublishAttemptsDigest $mail) => $mail->failedAttempts->count() === 1);
    }
}
