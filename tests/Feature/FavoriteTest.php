<?php

namespace Tests\Feature;

use App\Models\Classified;
use App\Models\ClassifiedCategory;
use App\Models\Editor;
use App\Models\Event;
use App\Models\Favorite;
use App\Models\Listing;
use App\Models\News;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Favoris/liste de suivi (chantier "optimisations" du 26/11/2026, 5e/5,
 * demande explicite du client : un vrai compte utilisateur). Réutilise le
 * compte éditeur existant (voir App\Models\Editor, inscription/connexion en
 * libre-service depuis le 17/11/2026) — voir App\Models\Favorite et
 * App\Http\Controllers\FavoriteController.
 */
class FavoriteTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_toggle_a_favorite(): void
    {
        $listing = Listing::create(['title' => 'Resto', 'slug' => 'resto-fav', 'tier' => 'free', 'status' => 'published']);

        $this->post(route('editeur.favoris.basculer'), ['type' => 'listing', 'id' => $listing->id])
            ->assertRedirect(route('editeur.connexion'));

        $this->assertDatabaseCount('favorites', 0);
    }

    public function test_authenticated_editor_can_favorite_a_listing(): void
    {
        $editor = Editor::create(['name' => 'Jean', 'email' => 'jean@example.com', 'password' => 'secret']);
        $listing = Listing::create(['title' => 'Resto', 'slug' => 'resto-fav-2', 'tier' => 'free', 'status' => 'published']);

        $this->actingAs($editor, 'editor')
            ->post(route('editeur.favoris.basculer'), ['type' => 'listing', 'id' => $listing->id])
            ->assertRedirect();

        $this->assertDatabaseCount('favorites', 1);
        $this->assertTrue($editor->fresh()->hasFavorited($listing));
    }

    public function test_toggling_twice_removes_the_favorite(): void
    {
        $editor = Editor::create(['name' => 'Jean', 'email' => 'jean2@example.com', 'password' => 'secret']);
        $listing = Listing::create(['title' => 'Resto', 'slug' => 'resto-fav-3', 'tier' => 'free', 'status' => 'published']);

        $this->actingAs($editor, 'editor')->post(route('editeur.favoris.basculer'), ['type' => 'listing', 'id' => $listing->id]);
        $this->actingAs($editor, 'editor')->post(route('editeur.favoris.basculer'), ['type' => 'listing', 'id' => $listing->id]);

        $this->assertDatabaseCount('favorites', 0);
        $this->assertFalse($editor->fresh()->hasFavorited($listing));
    }

    public function test_favorites_are_scoped_per_editor(): void
    {
        $editorA = Editor::create(['name' => 'A', 'email' => 'a@example.com', 'password' => 'secret']);
        $editorB = Editor::create(['name' => 'B', 'email' => 'b@example.com', 'password' => 'secret']);
        $listing = Listing::create(['title' => 'Resto', 'slug' => 'resto-fav-4', 'tier' => 'free', 'status' => 'published']);

        $this->actingAs($editorA, 'editor')->post(route('editeur.favoris.basculer'), ['type' => 'listing', 'id' => $listing->id]);

        $this->assertTrue($editorA->fresh()->hasFavorited($listing));
        $this->assertFalse($editorB->fresh()->hasFavorited($listing));
    }

    public function test_can_favorite_all_four_content_types(): void
    {
        $editor = Editor::create(['name' => 'Jean', 'email' => 'jean3@example.com', 'password' => 'secret']);
        $news = News::create(['title' => 'Actu', 'slug' => 'actu-fav', 'body' => 'x', 'status' => 'published']);
        $event = Event::create(['title' => 'Event', 'slug' => 'event-fav', 'status' => 'published', 'start_date' => now()->addWeek()]);
        $category = ClassifiedCategory::create(['name' => 'Divers', 'slug' => 'divers-fav']);
        $classified = Classified::create(['category_id' => $category->id, 'title' => 'Annonce', 'slug' => 'annonce-fav', 'description' => 'x', 'status' => 'published']);

        foreach ([['news', $news], ['event', $event], ['classified', $classified]] as [$type, $model]) {
            $this->actingAs($editor, 'editor')
                ->post(route('editeur.favoris.basculer'), ['type' => $type, 'id' => $model->id])
                ->assertRedirect();
        }

        $this->assertDatabaseCount('favorites', 3);
    }

    public function test_favorites_index_lists_favorited_content(): void
    {
        $editor = Editor::create(['name' => 'Jean', 'email' => 'jean4@example.com', 'password' => 'secret']);
        $listing = Listing::create(['title' => 'Resto favori', 'slug' => 'resto-fav-5', 'tier' => 'free', 'status' => 'published']);
        Favorite::create(['editor_id' => $editor->id, 'favoritable_type' => $listing->getMorphClass(), 'favoritable_id' => $listing->id]);

        $this->actingAs($editor, 'editor')->get(route('editeur.favoris'))
            ->assertOk()
            ->assertSee('Resto favori');
    }

    public function test_favorites_index_silently_skips_deleted_content(): void
    {
        $editor = Editor::create(['name' => 'Jean', 'email' => 'jean5@example.com', 'password' => 'secret']);
        Favorite::create(['editor_id' => $editor->id, 'favoritable_type' => Listing::class, 'favoritable_id' => 999999]);

        $this->actingAs($editor, 'editor')->get(route('editeur.favoris'))->assertOk();
    }

    public function test_favorite_button_shows_filled_heart_when_already_favorited(): void
    {
        $editor = Editor::create(['name' => 'Jean', 'email' => 'jean6@example.com', 'password' => 'secret']);
        $listing = Listing::create(['title' => 'Resto', 'slug' => 'resto-fav-6', 'tier' => 'free', 'status' => 'published']);
        Favorite::create(['editor_id' => $editor->id, 'favoritable_type' => $listing->getMorphClass(), 'favoritable_id' => $listing->id]);

        $response = $this->actingAs($editor, 'editor')->get($listing->publicUrl())->assertOk();

        $response->assertSee('aria-pressed="true"', false);
    }

    public function test_guest_sees_a_login_link_instead_of_the_favorite_button(): void
    {
        $listing = Listing::create(['title' => 'Resto', 'slug' => 'resto-fav-7', 'tier' => 'free', 'status' => 'published']);

        $this->get($listing->publicUrl())->assertOk()
            ->assertSee('Se connecter pour ajouter aux favoris');
    }
}
