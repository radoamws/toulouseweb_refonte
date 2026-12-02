<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Classified;
use App\Models\ClassifiedCategory;
use App\Models\Event;
use App\Models\Listing;
use App\Models\News;
use App\Models\NewsCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Deux quick wins "attractivité" de l'audit du 26/11/2026 (voir
 * TECHNICAL_DOCUMENTATION.md) :
 * 1. Boutons de partage social (sans JS) sur chaque fiche de contenu.
 * 2. Carte OpenStreetMap sur les fiches annuaire ayant des coordonnées GPS.
 */
class EngagementQuickWinsTest extends TestCase
{
    use RefreshDatabase;

    public function test_share_buttons_appear_on_a_listing_show_page(): void
    {
        $category = Category::create(['name' => 'Restaurants', 'slug' => 'restaurants-share']);
        $listing = Listing::create([
            'title' => 'Fiche à partager', 'slug' => 'fiche-a-partager', 'tier' => 'free', 'status' => 'published',
        ]);
        $listing->categories()->attach($category);

        $response = $this->get('/annuaire/fiche/fiche-a-partager')->assertOk();
        $response->assertSee('https://wa.me/?text=', false);
        $response->assertSee('https://www.facebook.com/sharer/sharer.php?u=', false);
        $response->assertSee('mailto:?subject=', false);
    }

    public function test_share_buttons_appear_on_a_classified_show_page(): void
    {
        $category = ClassifiedCategory::create(['name' => 'Véhicules', 'slug' => 'vehicules-share']);
        Classified::create([
            'category_id' => $category->id, 'title' => 'Annonce à partager',
            'slug' => 'annonce-a-partager', 'description' => 'Bon état',
            'contact_email' => 'a@example.test', 'status' => 'published',
        ]);

        $this->get('/annonces/annonce-a-partager')->assertOk()->assertSee('https://wa.me/?text=', false);
    }

    public function test_share_buttons_appear_on_an_event_show_page(): void
    {
        Event::create([
            'title' => 'Événement à partager', 'slug' => 'evenement-a-partager',
            'status' => 'published', 'start_date' => now()->addDay(),
        ]);

        $this->get('/agenda/evenement-a-partager')->assertOk()->assertSee('https://wa.me/?text=', false);
    }

    public function test_share_buttons_appear_on_a_news_show_page(): void
    {
        $category = NewsCategory::create(['name' => 'Vie locale', 'slug' => 'vie-locale-share']);
        News::create([
            'category_id' => $category->id, 'title' => 'Actu à partager', 'slug' => 'actu-a-partager',
            'body' => 'x', 'status' => 'published', 'published_at' => now(),
        ]);

        $this->get('/actualites/actu-a-partager')->assertOk()->assertSee('https://wa.me/?text=', false);
    }

    public function test_annuaire_show_renders_a_map_when_coordinates_are_present(): void
    {
        $category = Category::create(['name' => 'Loisirs', 'slug' => 'loisirs-map']);
        $listing = Listing::create([
            'title' => 'Fiche géolocalisée', 'slug' => 'fiche-geolocalisee', 'tier' => 'free', 'status' => 'published',
            'lat' => 43.6045, 'lng' => 1.4442,
        ]);
        $listing->categories()->attach($category);

        $response = $this->get('/annuaire/fiche/fiche-geolocalisee')->assertOk();
        $response->assertSee('data-listing-map', false);
        $response->assertSee('data-lat="43.6045"', false);
        $response->assertSee('data-lng="1.4442"', false);
    }

    public function test_annuaire_show_does_not_render_a_map_without_coordinates(): void
    {
        $category = Category::create(['name' => 'Loisirs', 'slug' => 'loisirs-no-map']);
        $listing = Listing::create([
            'title' => 'Fiche sans coordonnées', 'slug' => 'fiche-sans-coordonnees', 'tier' => 'free', 'status' => 'published',
        ]);
        $listing->categories()->attach($category);

        $this->get('/annuaire/fiche/fiche-sans-coordonnees')->assertOk()->assertDontSee('data-listing-map', false);
    }
}
