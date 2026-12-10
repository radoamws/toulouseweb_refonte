<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ClassifiedCategory;
use App\Models\EventCategory;
use App\Models\NewsCategory;
use App\Models\PageView;
use App\Models\PublishAttempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Historique de fréquentation/soumission des 4 formulaires publics de dépôt
 * (demande client, 10/12/2026 : comprendre si les visiteurs reculent devant
 * le formulaire — tarif fiche payante, difficulté à le remplir...). Les
 * VISITES de la page "Publier" réutilisent App\Services\Stats\PageViewService
 * (déjà en place) ; les SOUMISSIONS (réussies/échouées) sont une nouvelle
 * table dédiée, voir App\Models\PublishAttempt.
 */
class PublishAttemptsTest extends TestCase
{
    use RefreshDatabase;

    public function test_visiting_each_publish_page_records_a_page_view_with_a_distinct_entity_type(): void
    {
        $this->get(route('annuaire.create'));
        $this->get(route('annonces.create'));
        $this->get(route('agenda.create'));
        $this->get(route('actualites.create'));

        $this->assertDatabaseHas('page_views', ['entity_type' => 'etablissement_create']);
        $this->assertDatabaseHas('page_views', ['entity_type' => 'annonce_create']);
        $this->assertDatabaseHas('page_views', ['entity_type' => 'evenement_create']);
        $this->assertDatabaseHas('page_views', ['entity_type' => 'actualite_create']);
        $this->assertSame(4, PageView::count());
    }

    public function test_a_successful_listing_submission_logs_a_succeeded_publish_attempt_with_its_tier(): void
    {
        $category = Category::create(['name' => 'Commerces', 'slug' => 'commerces-publish-attempt']);

        $this->post(route('annuaire.store'), [
            'category_id' => $category->id,
            'tier' => 'free',
            'title' => 'Commerce test',
            'email' => 'proprietaire@example.test',
            'url_verification' => '',
        ]);

        $this->assertDatabaseHas('publish_attempts', [
            'entity_type' => PublishAttempt::TYPE_LISTING,
            'status' => PublishAttempt::STATUS_SUCCEEDED,
            'email' => 'proprietaire@example.test',
            'note' => 'tier=free',
        ]);
    }

    public function test_a_listing_submission_rejected_by_the_honeypot_logs_a_failed_publish_attempt(): void
    {
        $category = Category::create(['name' => 'Loisirs', 'slug' => 'loisirs-publish-attempt']);

        $this->post(route('annuaire.store'), [
            'category_id' => $category->id,
            'tier' => 'free',
            'title' => 'Spam bot',
            'url_verification' => 'http://spam.example',
        ]);

        $this->assertDatabaseHas('publish_attempts', [
            'entity_type' => PublishAttempt::TYPE_LISTING,
            'status' => PublishAttempt::STATUS_FAILED,
        ]);
    }

    public function test_a_successful_classified_submission_logs_a_succeeded_publish_attempt(): void
    {
        $category = ClassifiedCategory::create(['name' => 'Véhicules', 'slug' => 'vehicules-publish-attempt']);

        $this->post(route('annonces.store'), [
            'category_id' => $category->id,
            'title' => 'Vélo à vendre',
            'description' => 'Bon état',
            'contact_email' => 'vendeur@example.test',
            'website' => '',
        ]);

        $this->assertDatabaseHas('publish_attempts', [
            'entity_type' => PublishAttempt::TYPE_CLASSIFIED,
            'status' => PublishAttempt::STATUS_SUCCEEDED,
            'email' => 'vendeur@example.test',
        ]);
    }

    public function test_a_failed_classified_submission_logs_a_failed_publish_attempt(): void
    {
        $this->post(route('annonces.store'), [
            // `category_id` manquant -> échec de validation.
            'title' => 'Annonce incomplète',
            'contact_email' => 'incomplet@example.test',
            'website' => '',
        ]);

        $this->assertDatabaseHas('publish_attempts', [
            'entity_type' => PublishAttempt::TYPE_CLASSIFIED,
            'status' => PublishAttempt::STATUS_FAILED,
            'email' => 'incomplet@example.test',
        ]);
    }

    public function test_a_successful_event_submission_logs_a_succeeded_publish_attempt(): void
    {
        $category = EventCategory::create(['name' => 'Concerts', 'order' => 1]);

        $this->post(route('agenda.store'), [
            'event_category_id' => $category->id,
            'title' => 'Concert test',
            'venue_name' => 'Le Bikini',
            'submitter_email' => 'organisateur@example.test',
            'start_date' => now()->addMonth()->toDateString(),
            'website' => '',
        ]);

        $this->assertDatabaseHas('publish_attempts', [
            'entity_type' => PublishAttempt::TYPE_EVENT,
            'status' => PublishAttempt::STATUS_SUCCEEDED,
            'email' => 'organisateur@example.test',
        ]);
    }

    public function test_a_successful_news_submission_logs_a_succeeded_publish_attempt(): void
    {
        $category = NewsCategory::create(['name' => 'Local', 'slug' => 'local-publish-attempt']);

        $this->post(route('actualites.store'), [
            'category_id' => $category->id,
            'title' => 'Actualité test',
            'body' => 'Contenu de test',
            'submitter_email' => 'redacteur@example.test',
            'start_date' => now()->toDateString(),
            'end_date' => now()->addWeek()->toDateString(),
            'url_verification' => '',
        ]);

        $this->assertDatabaseHas('publish_attempts', [
            'entity_type' => PublishAttempt::TYPE_NEWS,
            'status' => PublishAttempt::STATUS_SUCCEEDED,
            'email' => 'redacteur@example.test',
        ]);
    }
}
