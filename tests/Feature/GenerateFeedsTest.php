<?php

namespace Tests\Feature;

use App\Jobs\RegenerateFeeds;
use App\Models\Classified;
use App\Models\ClassifiedCategory;
use App\Models\Event;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * `php artisan feed:generate` (voir App\Console\Commands\GenerateFeeds) —
 * mêmes conventions de test que GenerateSitemapTest (même architecture de
 * fichier statique régénéré périodiquement).
 */
class GenerateFeedsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        @unlink(public_path('actualites.xml'));
        @unlink(public_path('agenda.xml'));
        @unlink(public_path('annonces.xml'));
        parent::tearDown();
    }

    public function test_generates_the_three_feed_files(): void
    {
        $this->artisan('feed:generate')->assertSuccessful();

        $this->assertFileExists(public_path('actualites.xml'));
        $this->assertFileExists(public_path('agenda.xml'));
        $this->assertFileExists(public_path('annonces.xml'));
    }

    public function test_actualites_feed_includes_published_news(): void
    {
        News::create(['title' => 'Une actu', 'slug' => 'une-actu-rss', 'body' => 'x', 'excerpt' => 'Un résumé', 'status' => 'published', 'published_at' => now()]);
        News::create(['title' => 'Brouillon', 'slug' => 'brouillon-rss', 'body' => 'x', 'status' => 'draft']);

        $this->artisan('feed:generate')->assertSuccessful();

        $xml = file_get_contents(public_path('actualites.xml'));
        $this->assertStringContainsString(url('/actualites/une-actu-rss'), $xml);
        $this->assertStringContainsString('Un résumé', $xml);
        $this->assertStringNotContainsString('brouillon-rss', $xml);
    }

    public function test_agenda_feed_includes_only_upcoming_published_events(): void
    {
        Event::create(['title' => 'Événement à venir', 'slug' => 'evenement-a-venir-rss', 'status' => 'published', 'start_date' => now()->addWeek()]);
        Event::create(['title' => 'Événement passé', 'slug' => 'evenement-passe-rss', 'status' => 'published', 'start_date' => now()->subMonth(), 'end_date' => now()->subWeek()]);

        $this->artisan('feed:generate')->assertSuccessful();

        $xml = file_get_contents(public_path('agenda.xml'));
        $this->assertStringContainsString(url('/agenda/evenement-a-venir-rss'), $xml);
        $this->assertStringNotContainsString('evenement-passe-rss', $xml);
    }

    public function test_annonces_feed_includes_only_published_non_expired_classifieds(): void
    {
        $category = ClassifiedCategory::create(['name' => 'Voitures', 'slug' => 'voitures-rss']);
        Classified::create(['category_id' => $category->id, 'title' => 'Annonce active', 'slug' => 'annonce-active-rss', 'description' => 'Une description', 'status' => 'published']);
        Classified::create(['category_id' => $category->id, 'title' => 'Annonce expirée', 'slug' => 'annonce-expiree-rss', 'description' => 'x', 'status' => 'published', 'expires_at' => now()->subDay()]);

        $this->artisan('feed:generate')->assertSuccessful();

        $xml = file_get_contents(public_path('annonces.xml'));
        $this->assertStringContainsString(url('/annonces/annonce-active-rss'), $xml);
        $this->assertStringNotContainsString('annonce-expiree-rss', $xml);
    }

    public function test_news_with_an_image_gets_an_enclosure_tag(): void
    {
        News::create(['title' => 'Actu avec image', 'slug' => 'actu-image-rss', 'body' => 'x', 'image' => 'news/photo.jpg', 'status' => 'published']);

        $this->artisan('feed:generate')->assertSuccessful();

        $xml = file_get_contents(public_path('actualites.xml'));
        $this->assertStringContainsString('<enclosure', $xml);
        $this->assertStringContainsString('news/photo.jpg', $xml);
    }

    /** Même raisonnement que GenerateSitemapTest::test_saving_a_sitemap_model_dispatches_the_regeneration_job(). */
    public function test_saving_a_feed_model_dispatches_the_regeneration_job(): void
    {
        Queue::fake();

        News::create(['title' => 'Actu', 'slug' => 'actu-feed-job', 'body' => 'x', 'status' => 'published']);

        Queue::assertPushed(RegenerateFeeds::class);
    }

    public function test_deleting_a_feed_model_dispatches_the_regeneration_job(): void
    {
        $news = News::create(['title' => 'Actu à supprimer', 'slug' => 'actu-a-supprimer-feed', 'body' => 'x', 'status' => 'published']);

        Queue::fake();
        $news->delete();

        Queue::assertPushed(RegenerateFeeds::class);
    }
}
