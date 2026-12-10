<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Classified;
use App\Models\ClassifiedCategory;
use App\Models\Listing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/**
 * Redimensionnement systématique des images uploadées (audit perf/
 * attractivité, 02/12/2026, voir App\Models\Concerns\HasOptimizedMediaConversions
 * et TECHNICAL_DOCUMENTATION.md) : avant ce chantier, chaque photo (annuaire,
 * annonces) était servie telle quelle, à sa taille/son poids d'upload
 * d'origine, qu'elle soit affichée en vignette de liste ou en grand sur la
 * fiche détaillée.
 *
 * `QUEUE_CONNECTION=sync` en test (phpunit.xml) : les conversions, bien que
 * mises en file par défaut (`queue_conversions_by_default`), sont donc
 * générées immédiatement ici, sans worker à lancer.
 */
class OptimizedMediaConversionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_listing_logo_gets_card_and_display_webp_conversions(): void
    {
        $category = Category::create(['name' => 'Commerces', 'slug' => 'commerces-conversions']);
        $listing = Listing::create([
            'title' => 'Commerce avec photo', 'slug' => 'commerce-avec-photo', 'tier' => 'paid',
            'status' => 'published', 'premium_until' => now()->addYear(),
        ]);
        $listing->categories()->attach($category);
        $listing->addMedia(UploadedFile::fake()->image('logo.jpg', 2000, 1500))->toMediaCollection('logo');

        $media = $listing->getFirstMedia('logo');

        $this->assertTrue($media->hasGeneratedConversion('card'));
        $this->assertTrue($media->hasGeneratedConversion('display'));
        $this->assertStringEndsWith('.webp', $listing->getFirstMediaUrl('logo', 'card'));
        $this->assertStringEndsWith('.webp', $listing->getFirstMediaUrl('logo', 'display'));
        $this->assertNotSame($listing->getFirstMediaUrl('logo'), $listing->getFirstMediaUrl('logo', 'card'));
    }

    public function test_a_listing_gallery_photo_gets_card_and_display_webp_conversions(): void
    {
        $category = Category::create(['name' => 'Loisirs', 'slug' => 'loisirs-conversions']);
        $listing = Listing::create([
            'title' => 'Commerce avec galerie', 'slug' => 'commerce-avec-galerie', 'tier' => 'paid',
            'status' => 'published', 'premium_until' => now()->addYear(),
        ]);
        $listing->categories()->attach($category);
        $listing->addMedia(UploadedFile::fake()->image('photo.jpg', 2000, 1500))->toMediaCollection('gallery');

        $photo = $listing->getMedia('gallery')->first();

        $this->assertTrue($photo->hasGeneratedConversion('card'));
        $this->assertTrue($photo->hasGeneratedConversion('display'));
        $this->assertStringEndsWith('.webp', $photo->getUrl('card'));
        $this->assertStringEndsWith('.webp', $photo->getUrl('display'));
    }

    public function test_a_classified_photo_gets_card_and_display_webp_conversions(): void
    {
        $category = ClassifiedCategory::create(['name' => 'Véhicules', 'slug' => 'vehicules-conversions']);
        $classified = Classified::create([
            'category_id' => $category->id, 'title' => 'Annonce avec photo', 'slug' => 'annonce-avec-photo',
            'description' => 'Bon état', 'contact_email' => 'a@example.test', 'status' => 'published',
        ]);
        $classified->addMedia(UploadedFile::fake()->image('photo.jpg', 2000, 1500))->toMediaCollection('photos');

        $photo = $classified->getFirstMedia('photos');

        $this->assertTrue($photo->hasGeneratedConversion('card'));
        $this->assertTrue($photo->hasGeneratedConversion('display'));
        $this->assertStringEndsWith('.webp', $classified->getFirstMediaUrl('photos', 'card'));
        $this->assertStringEndsWith('.webp', $classified->getFirstMediaUrl('photos', 'display'));
    }

    /**
     * Demande client (10/12/2026) : "l'image n'est pas parlante avec 2
     * personnes avec les têtes coupées" — `card` ne recadre plus (`Fit::Crop`)
     * mais incruste l'image entière, centrée, sur un canevas 640×480 fixe
     * (`Fit::FillMax`), le reste comblé en `#CC0000` (même principe
     * qu'aeromorning.com). Vérifié ici sur une photo portrait (plus haute que
     * large) : le canevas reste PLEIN FORMAT 640×480 (pas juste la largeur
     * réduite de l'image insérée) et un pixel du bord (toujours dans la bande
     * ajoutée pour une image portrait, jamais recouvert par la photo
     * elle-même) est bien rouge.
     */
    public function test_a_portrait_logo_keeps_its_full_card_canvas_letterboxed_in_brand_red(): void
    {
        $category = Category::create(['name' => 'Spectacles', 'slug' => 'spectacles-conversions']);
        $listing = Listing::create([
            'title' => 'Salle avec photo portrait', 'slug' => 'salle-photo-portrait', 'tier' => 'paid',
            'status' => 'published', 'premium_until' => now()->addYear(),
        ]);
        $listing->categories()->attach($category);
        $listing->addMedia(UploadedFile::fake()->image('portrait.jpg', 400, 800))->toMediaCollection('logo');

        $media = $listing->getFirstMedia('logo');
        [$width, $height] = getimagesize($media->getPath('card'));

        $this->assertSame(640, $width);
        $this->assertSame(480, $height);

        // Tolérance de quelques niveaux : compression webp avec perte
        // (quality 80), le rouge #CC0000 d'origine n'est jamais restitué au
        // pixel près.
        $image = imagecreatefromwebp($media->getPath('card'));
        $cornerColor = imagecolorat($image, 0, 0);
        $rgb = imagecolorsforindex($image, $cornerColor);
        $this->assertEqualsWithDelta(0xCC, $rgb['red'], 5);
        $this->assertEqualsWithDelta(0x00, $rgb['green'], 5);
        $this->assertEqualsWithDelta(0x00, $rgb['blue'], 5);
    }

    public function test_the_listing_show_page_renders_the_card_conversion_for_its_gallery_thumbnails(): void
    {
        $category = Category::create(['name' => 'Restaurants', 'slug' => 'restaurants-conversions']);
        $listing = Listing::create([
            'title' => 'Restaurant avec galerie', 'slug' => 'restaurant-avec-galerie', 'tier' => 'paid',
            'status' => 'published', 'premium_until' => now()->addYear(),
        ]);
        $listing->categories()->attach($category);
        $listing->addMedia(UploadedFile::fake()->image('photo.jpg', 2000, 1500))->toMediaCollection('gallery');
        $photo = $listing->getMedia('gallery')->first();

        $response = $this->get('/annuaire/fiche/restaurant-avec-galerie')->assertOk();

        $response->assertSee($photo->getUrl('card'), false);
        // `display` n'apparaît que dans le JSON `@js()` de la lightbox
        // Alpine.js (`JSON.parse('...')`, `/` échappés) — jamais en clair
        // dans un attribut HTML comme `card` ; on vérifie donc juste le nom
        // de fichier, seule partie qui survie intacte à cet échappement.
        $response->assertSee(basename($photo->getUrl('display')), false);
        $response->assertDontSee(basename($photo->getUrl()), false);
    }
}
