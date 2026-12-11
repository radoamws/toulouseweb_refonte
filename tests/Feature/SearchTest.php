<?php

namespace Tests\Feature;

use App\Mail\SearchAlertDigestMail;
use App\Models\Classified;
use App\Models\ClassifiedCategory;
use App\Models\Event;
use App\Models\Listing;
use App\Models\News;
use App\Models\SearchAlert;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Recherche unifiée + alertes email (chantier "optimisations" du
 * 26/11/2026, voir App\Services\Search\UnifiedSearchService,
 * App\Http\Controllers\SearchController, App\Console\Commands\SendSearchAlerts).
 * Même garde-fou "n'envoie à personne sans mon GO" que la newsletter (voir
 * NewsletterTest) : SEARCH_ALERTS_SENDING_ENABLED=false par défaut dans
 * phpunit.xml... en fait absent, donc config() par défaut (false) s'applique.
 */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_matching_content_across_all_four_types(): void
    {
        News::create(['title' => 'Brocante du quartier', 'slug' => 'brocante-news', 'body' => 'x', 'status' => 'published']);
        Event::create(['title' => 'Grande brocante', 'slug' => 'brocante-event', 'status' => 'published', 'start_date' => now()->addWeek()]);
        Listing::create(['title' => 'Brocante Dupont', 'slug' => 'brocante-listing', 'tier' => 'free', 'status' => 'published']);
        $category = ClassifiedCategory::create(['name' => 'Divers', 'slug' => 'divers-search']);
        Classified::create(['category_id' => $category->id, 'title' => 'Objets brocante', 'slug' => 'brocante-classified', 'description' => 'x', 'status' => 'published']);
        News::create(['title' => 'Sans rapport', 'slug' => 'sans-rapport', 'body' => 'x', 'status' => 'published']);

        $response = $this->get('/recherche?q=brocante')->assertOk();

        $response->assertSee('Brocante du quartier')
            ->assertSee('Grande brocante')
            ->assertSee('Brocante Dupont')
            ->assertSee('Objets brocante')
            ->assertDontSee('Sans rapport');
    }

    public function test_search_excludes_unpublished_and_past_content(): void
    {
        News::create(['title' => 'Brocante brouillon', 'slug' => 'brocante-brouillon', 'body' => 'x', 'status' => 'draft']);
        Event::create(['title' => 'Brocante passée', 'slug' => 'brocante-passee', 'status' => 'published', 'start_date' => now()->subMonth(), 'end_date' => now()->subWeek()]);
        $category = ClassifiedCategory::create(['name' => 'Divers', 'slug' => 'divers-search-2']);
        Classified::create(['category_id' => $category->id, 'title' => 'Brocante expirée', 'slug' => 'brocante-expiree', 'description' => 'x', 'status' => 'published', 'expires_at' => now()->subDay()]);

        $response = $this->get('/recherche?q=brocante')->assertOk();

        $response->assertDontSee('Brocante brouillon')
            ->assertDontSee('Brocante passée')
            ->assertDontSee('Brocante expirée');
    }

    /** Filtre par type (audit UX, 11/12/2026) — voir UnifiedSearchService::search(). */
    public function test_search_can_be_filtered_to_a_single_type(): void
    {
        News::create(['title' => 'Brocante actu', 'slug' => 'brocante-actu-filtre', 'body' => 'x', 'status' => 'published']);
        Listing::create(['title' => 'Brocante fiche', 'slug' => 'brocante-fiche-filtre', 'tier' => 'free', 'status' => 'published']);

        $response = $this->get('/recherche?q=brocante&type=listing')->assertOk();

        $response->assertSee('Brocante fiche')->assertDontSee('Brocante actu');
    }

    public function test_search_ignores_an_invalid_type_filter(): void
    {
        News::create(['title' => 'Brocante actu invalide', 'slug' => 'brocante-actu-invalide', 'body' => 'x', 'status' => 'published']);

        $response = $this->get('/recherche?q=brocante&type=inexistant')->assertOk();

        $response->assertSee('Brocante actu invalide');
    }

    public function test_empty_query_shows_no_results_and_no_alert_form(): void
    {
        $response = $this->get('/recherche')->assertOk();

        $response->assertDontSee('Soyez alerté');
    }

    public function test_subscribing_to_an_alert_creates_it(): void
    {
        $this->post('/recherche/alerte', [
            'email' => 'alerte@example.com',
            'query' => 'brocante',
            'website' => '',
        ])->assertRedirect();

        $alert = SearchAlert::where('email', 'alerte@example.com')->firstOrFail();
        $this->assertSame('brocante', $alert->query);
        $this->assertSame('active', $alert->status);
        $this->assertNotEmpty($alert->unsubscribe_token);
    }

    public function test_subscribing_twice_to_the_same_query_does_not_duplicate(): void
    {
        $this->post('/recherche/alerte', ['email' => 'deux-fois@example.com', 'query' => 'brocante', 'website' => '']);
        $this->post('/recherche/alerte', ['email' => 'deux-fois@example.com', 'query' => 'brocante', 'website' => '']);

        $this->assertDatabaseCount('search_alerts', 1);
    }

    public function test_resubscribing_reactivates_an_unsubscribed_alert(): void
    {
        $alert = SearchAlert::create(['email' => 'revient@example.com', 'query' => 'brocante', 'status' => 'unsubscribed']);

        $this->post('/recherche/alerte', ['email' => 'revient@example.com', 'query' => 'brocante', 'website' => '']);

        $this->assertSame('active', $alert->fresh()->status);
    }

    public function test_alert_form_rejected_when_honeypot_filled(): void
    {
        $this->post('/recherche/alerte', [
            'email' => 'bot@example.com', 'query' => 'brocante', 'website' => 'http://spam.example',
        ])->assertSessionHasErrors('website');

        $this->assertDatabaseCount('search_alerts', 0);
    }

    public function test_unsubscribe_link_deactivates_the_alert(): void
    {
        $alert = SearchAlert::create(['email' => 'depart@example.com', 'query' => 'brocante']);

        $this->get('/recherche/alerte/desinscription/'.$alert->unsubscribe_token)->assertOk();

        $this->assertSame('unsubscribed', $alert->fresh()->status);
    }

    public function test_unsubscribe_with_an_unknown_token_is_a_404(): void
    {
        $this->get('/recherche/alerte/desinscription/jeton-invalide')->assertNotFound();
    }

    public function test_send_search_alerts_command_sends_only_new_matching_content_since_last_check(): void
    {
        config(['services.search_alerts.sending_enabled' => true]);
        Mail::fake();

        \Carbon\Carbon::setTestNow(now()->subDay());
        $alert = SearchAlert::create(['email' => 'abonne-alerte@example.com', 'query' => 'brocante']);
        News::create(['title' => 'Vieille brocante', 'slug' => 'vieille-brocante', 'body' => 'x', 'status' => 'published', 'published_at' => now()]);
        \Carbon\Carbon::setTestNow();

        News::create(['title' => 'Nouvelle brocante', 'slug' => 'nouvelle-brocante', 'body' => 'x', 'status' => 'published', 'published_at' => now()]);

        Artisan::call('search-alerts:send');

        Mail::assertQueued(SearchAlertDigestMail::class, function (SearchAlertDigestMail $mail) {
            $titles = $mail->items->pluck('title');

            return $titles->contains('Nouvelle brocante') && ! $titles->contains('Vieille brocante');
        });
        $this->assertNotNull($alert->fresh()->last_checked_at);
    }

    public function test_send_search_alerts_command_does_nothing_when_sending_disabled(): void
    {
        Mail::fake();
        SearchAlert::create(['email' => 'sans-go@example.com', 'query' => 'brocante']);
        News::create(['title' => 'Brocante sans go', 'slug' => 'brocante-sans-go', 'body' => 'x', 'status' => 'published']);

        Artisan::call('search-alerts:send');

        Mail::assertNothingQueued();
    }

    public function test_send_search_alerts_command_skips_unsubscribed_alerts(): void
    {
        config(['services.search_alerts.sending_enabled' => true]);
        Mail::fake();
        SearchAlert::create(['email' => 'parti@example.com', 'query' => 'brocante', 'status' => 'unsubscribed']);
        News::create(['title' => 'Brocante pour personne', 'slug' => 'brocante-personne', 'body' => 'x', 'status' => 'published']);

        Artisan::call('search-alerts:send');

        Mail::assertNothingQueued();
    }
}
