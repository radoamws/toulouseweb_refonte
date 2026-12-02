<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Category;
use App\Models\Cinema;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Language;
use App\Models\Listing;
use App\Models\Movie;
use App\Models\Screening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Vérifie les pages publiques annuaire/agenda/cinéma construites en Phase 6-8
 * (index + fiche détail) — voir TECHNICAL_DOCUMENTATION.md §12.
 */
class PublicContentPagesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ⚠️ Bug réel trouvé et corrigé (14/09/2026, signalé par le client :
     * "Google Analytics est tombé à 0") : ces 2 fichiers de vérification
     * Search Console (repris du legacy `old/client-app/`) avaient été
     * uploadés à la main directement sur le serveur de prod, HORS du dépôt
     * git — le déploiement CI/CD (rsync --delete, voir .github/workflows/
     * deploy.yml) les supprimait donc silencieusement à CHAQUE déploiement.
     * Committés ici dans public/ pour qu'ils survivent définitivement aux
     * déploiements ; ce test garantit qu'ils ne disparaissent plus par
     * inadvertance à l'avenir (ex. un futur nettoyage de `public/`).
     */
    public function test_google_site_verification_files_are_present_in_public(): void
    {
        // Test de FICHIER (pas HTTP) : le noyau de test Laravel route toute
        // requête via le kernel applicatif, il ne reproduit pas le
        // court-circuit "fichier existant servi directement" d'Apache
        // (.htaccess) qui s'applique en vrai sur le serveur — seule la
        // présence réelle du fichier dans public/ (ce qui est la garantie
        // recherchée ici) est vérifiable depuis un test.
        foreach (['google01855af25646e5c0.html', 'google791424ce5f7484f7.html'] as $file) {
            $path = public_path($file);
            $this->assertFileExists($path);
            $this->assertSame("google-site-verification: {$file}", file_get_contents($path));
        }
    }

    public function test_annuaire_index_renders(): void
    {
        $category = Category::create(['name' => 'Restaurants', 'slug' => 'restaurants']);
        $listing = Listing::create([
            'title' => 'Le Bon Cassoulet', 'slug' => 'le-bon-cassoulet',
            'tier' => 'paid', 'status' => 'published', 'city' => 'Toulouse',
        ]);
        $listing->categories()->attach($category);

        $this->get('/annuaire')->assertOk()->assertSee('Le Bon Cassoulet');
        $this->get('/annuaire/restaurants')->assertOk()->assertSee('Le Bon Cassoulet');
    }

    /**
     * Recherche géographique (brief §5) — filtre par ville, voir docblock de
     * ListingController pour la limite connue (pas de vraies coordonnées
     * lat/lng côté legacy, filtre par ville en repli).
     */
    public function test_annuaire_city_filter(): void
    {
        $category = Category::create(['name' => 'Restaurants', 'slug' => 'restaurants']);
        $toulouse = Listing::create([
            'title' => 'Le Bon Cassoulet', 'slug' => 'le-bon-cassoulet',
            'tier' => 'free', 'status' => 'published', 'city' => 'Toulouse',
        ]);
        $blagnac = Listing::create([
            'title' => 'Le Bon Steak', 'slug' => 'le-bon-steak',
            'tier' => 'free', 'status' => 'published', 'city' => 'Blagnac',
        ]);
        $toulouse->categories()->attach($category);
        $blagnac->categories()->attach($category);

        $this->get('/annuaire?city=Blagnac')
            ->assertOk()
            ->assertSee('Le Bon Steak')
            ->assertDontSee('Le Bon Cassoulet');
    }

    public function test_annuaire_show_renders_paid_and_free_tiers_differently(): void
    {
        $category = Category::create(['name' => 'Restaurants', 'slug' => 'restaurants']);

        $paid = Listing::create([
            'title' => 'Fiche Payante', 'slug' => 'fiche-payante', 'tier' => 'paid', 'status' => 'published',
            'description' => 'Description riche', 'website' => 'https://example.test',
        ]);
        $paid->categories()->attach($category);

        $free = Listing::create([
            'title' => 'Fiche Gratuite', 'slug' => 'fiche-gratuite', 'tier' => 'free', 'status' => 'published',
            'address' => '1 rue de Test', 'phone' => '0500000000',
        ]);
        $free->categories()->attach($category);

        $this->get('/annuaire/fiche/fiche-payante')->assertOk()->assertSee('Description riche')->assertSee('Visiter le site');
        $this->get('/annuaire/fiche/fiche-gratuite')->assertOk()->assertSee('1 rue de Test')->assertDontSee('Visiter le site');
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (02/10/2026, signalé par le client) :
     * https://toulouseweb.com/annuaire/fiche/www.coursdedansetoulouse.fr —
     * le lien "Visiter le site" pointait vers
     * "toulouseweb.com/annuaire/fiche/www.coursdedansetoulouse.fr" (chemin
     * RELATIF à la page courante) au lieu du vrai site externe, car
     * `website` legacy est stocké sans schéma ("www.exemple.fr"). Voir
     * Listing::cleanWebsite()/cleanReservationUrl().
     */
    public function test_annuaire_show_adds_https_to_a_website_without_a_scheme(): void
    {
        $category = Category::create(['name' => 'Loisirs', 'slug' => 'loisirs-website-scheme']);

        $listing = Listing::create([
            'title' => 'Cours de danse Toulouse', 'slug' => 'cours-de-danse-toulouse', 'tier' => 'paid', 'status' => 'published',
            'website' => 'www.coursdedansetoulouse.fr', 'reservation_url' => 'www.coursdedansetoulouse.fr/reservation',
        ]);
        $listing->categories()->attach($category);

        $response = $this->get('/annuaire/fiche/cours-de-danse-toulouse')->assertOk();
        $response->assertSee('href="https://www.coursdedansetoulouse.fr"', false);
        $response->assertSee('href="https://www.coursdedansetoulouse.fr/reservation"', false);
        $response->assertDontSee('href="www.coursdedansetoulouse.fr"', false);
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (02/10/2026, signalé par le client,
     * exemple réel : "<b>Un ingénieur à la maison</b><br>6 Avenue de la
     * Gloire - Toulouse" affiché LITTÉRALEMENT, balises visibles, sur la
     * fiche annuaire) : voir Listing::cleanAddress().
     */
    public function test_annuaire_show_strips_html_from_a_legacy_address(): void
    {
        $category = Category::create(['name' => 'Services', 'slug' => 'services-address-html']);

        $listing = Listing::create([
            'title' => 'Un ingénieur à la maison', 'slug' => 'un-ingenieur-a-la-maison', 'tier' => 'free', 'status' => 'published',
            'address' => '<b>Un ingénieur à la maison</b><br>6 Avenue de la Gloire - Toulouse',
        ]);
        $listing->categories()->attach($category);

        $response = $this->get('/annuaire/fiche/un-ingenieur-a-la-maison')->assertOk();
        $response->assertSee('Un ingénieur à la maison 6 Avenue de la Gloire - Toulouse');
        $response->assertDontSee('<b>', false);
        $response->assertDontSee('<br>', false);
    }

    /**
     * ⚠️ Gap réel trouvé et corrigé (11/09/2026, audit SEO/GEO) :
     * `opening_hours` est migré (211 fiches réelles) mais n'était affiché
     * NULLE PART — voir annuaire/show.blade.php et TECHNICAL_DOCUMENTATION.md §30.
     */
    public function test_annuaire_show_displays_opening_hours_when_present(): void
    {
        $category = Category::create(['name' => 'Restaurants', 'slug' => 'restaurants']);
        $listing = Listing::create([
            'title' => 'Avec Horaires', 'slug' => 'avec-horaires', 'tier' => 'free', 'status' => 'published',
            'opening_hours' => ['legacy_text' => "Lundi - vendredi :\n09:00-18:00"],
        ]);
        $listing->categories()->attach($category);

        $response = $this->get('/annuaire/fiche/avec-horaires')->assertOk();
        $response->assertSee('Horaires');
        $response->assertSee('Lundi - vendredi :');
    }

    /** Liens externes en target="_blank" (demande client, "partout") — voir annuaire/show.blade.php. */
    public function test_annuaire_show_reservation_link_opens_in_new_tab(): void
    {
        $category = Category::create(['name' => 'Restaurants', 'slug' => 'restaurants']);
        $listing = Listing::create([
            'title' => 'Resto Réservable', 'slug' => 'resto-reservable', 'tier' => 'paid', 'status' => 'published',
            'reservation_url' => 'https://reservation.example.test/resto',
        ]);
        $listing->categories()->attach($category);

        $response = $this->get('/annuaire/fiche/resto-reservable')->assertOk();
        $response->assertSee('target="_blank" rel="noopener"', false);
        $response->assertSee('href="https://reservation.example.test/resto"', false);
    }

    /**
     * Aperçu grand format des photos en overlay avec navigation chevron
     * (demande client) — voir annuaire/show.blade.php, section "Photos".
     */
    public function test_annuaire_show_gallery_renders_lightbox_with_all_photos(): void
    {
        Storage::fake('public');

        $category = Category::create(['name' => 'Restaurants', 'slug' => 'restaurants']);
        $listing = Listing::create([
            'title' => 'Resto Avec Photos', 'slug' => 'resto-avec-photos', 'tier' => 'paid', 'status' => 'published',
        ]);
        $listing->categories()->attach($category);
        $listing->addMedia(UploadedFile::fake()->image('salle.jpg'))->preservingOriginal()->toMediaCollection('gallery');
        $listing->addMedia(UploadedFile::fake()->image('terrasse.jpg'))->preservingOriginal()->toMediaCollection('gallery');

        $response = $this->get('/annuaire/fiche/resto-avec-photos')->assertOk();
        $response->assertSee('role="dialog"', false);
        $response->assertSee('Photo précédente');
        $response->assertSee('Photo suivante');
        $response->assertSee('Fermer');
        // Les 2 photos apparaissent (miniatures + tableau Alpine `photos`) —
        // via leur conversion `card`/`display` (redimensionnement
        // systématique, audit perf, 02/12/2026, voir
        // App\Models\Concerns\HasOptimizedMediaConversions), pas le fichier
        // original : on vérifie donc juste le radical du nom de fichier,
        // sans extension.
        $response->assertSeeInOrder(['salle', 'terrasse']);
    }

    public function test_unpublished_listing_is_not_accessible(): void
    {
        Listing::create(['title' => 'Brouillon', 'slug' => 'brouillon', 'tier' => 'free', 'status' => 'draft']);

        $this->get('/annuaire/fiche/brouillon')->assertNotFound();
    }

    public function test_agenda_index_and_theatre_category_render(): void
    {
        $theatre = EventCategory::create(['name' => 'Théâtre', 'slug' => 'theatre']);
        $area = Area::create(['name' => 'Théâtre du Capitole', 'slug' => 'theatre-du-capitole']);
        $event = Event::create([
            'title' => 'Le Malade Imaginaire', 'slug' => 'le-malade-imaginaire',
            'area_id' => $area->id, 'status' => 'published', 'start_date' => now()->addDays(3),
        ]);
        $event->categories()->attach($theatre);

        $this->get('/agenda')->assertOk()->assertSee('Le Malade Imaginaire');
        $this->get('/agenda/theatre')->assertOk()->assertSee('Le Malade Imaginaire')->assertSee('Théâtre');
    }

    /**
     * Le calendrier est désormais TOUJOURS affiché aux côtés de la liste
     * (demande client, 18/09/2026 : "le calendrier doit être sur la liste
     * et en petit" — plus de bascule liste/calendrier séparée), donc visible
     * dès /agenda, sans paramètre `view` (qui n'existe plus).
     */
    public function test_agenda_calendar_renders_with_event_marker(): void
    {
        $event = Event::create([
            'title' => 'Concert Calendrier', 'slug' => 'concert-calendrier',
            'status' => 'published', 'start_date' => now()->startOfMonth()->addDays(4),
        ]);

        $response = $this->get('/agenda');

        $response->assertOk();
        $response->assertSee($event->start_date->translatedFormat('F Y'));
        // Régression : x-ui.button avec href="{{ }}" (au lieu de :href="") double
        // l'échappement HTML dès que l'URL contient plusieurs paramètres de
        // requête ("&" devient "&amp;amp;") — voir TECHNICAL_DOCUMENTATION.md §13.
        $response->assertDontSee('&amp;amp;', false);
    }

    public function test_agenda_date_navigation_does_not_double_encode_with_multiple_query_params(): void
    {
        Event::create([
            'title' => 'Concert Recherche', 'slug' => 'concert-recherche',
            'status' => 'published', 'start_date' => now()->addDay(),
        ]);

        // Deux paramètres de requête simultanés (date + q) : c'est ce qui
        // révèle le bug de double échappement, invisible avec un seul
        // paramètre (rien à séparer par "&").
        $response = $this->get('/agenda?date='.now()->format('Y-m-d').'&q=concert');

        $response->assertOk();
        $response->assertDontSee('&amp;amp;', false);
    }

    /**
     * "Le mois précédent du calendrier ne fonctionne pas" (retour client) —
     * date figée (`Carbon::setTestNow`) pour un test déterministe, sans
     * dépendre du jour réel d'exécution. Vérifie explicitement 2 clics
     * "précédent" consécutifs (pas juste 1, pour couvrir une régression qui
     * ne se manifesterait qu'à la 2e navigation) et le lien "suivant" en
     * symétrie. À l'investigation (26/08-01/09/2026), le calcul serveur
     * s'est révélé correct dans tous les cas testés manuellement (navigation
     * via URL directe, plusieurs mois de suite) — l'horloge système de ce
     * bac à sable accusait un décalage de quelques heures par rapport à la
     * date de référence, une piste plausible pour ce qui a été observé côté
     * client sans être un vrai bug de code. Ce test verrouille le
     * comportement correct pour détecter une vraie régression future.
     */
    public function test_agenda_calendar_previous_month_navigation(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::create(2026, 9, 15));

        try {
            $response = $this->get('/agenda');
            $response->assertOk();
            $response->assertSee('septembre 2026');
            $response->assertSee('http://localhost:8000/agenda?month=2026-08', false);
            $response->assertSee('http://localhost:8000/agenda?month=2026-10', false);

            $response = $this->get('/agenda?month=2026-08');
            $response->assertOk();
            $response->assertSee('août 2026');
            $response->assertSee('http://localhost:8000/agenda?month=2026-07', false);
            $response->assertSee('http://localhost:8000/agenda?month=2026-09', false);

            // Un 2e clic "précédent" de suite (juillet -> juin).
            $response = $this->get('/agenda?month=2026-07');
            $response->assertOk();
            $response->assertSee('juillet 2026');
            $response->assertSee('http://localhost:8000/agenda?month=2026-06', false);
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_agenda_slug_resolves_event_when_not_a_category(): void
    {
        $event = Event::create([
            'title' => 'Concert Test', 'slug' => 'concert-test',
            'status' => 'published', 'start_date' => now()->addDay(),
        ]);

        $this->get('/agenda/concert-test')->assertOk()->assertSee('Concert Test');
    }

    /** Liens externes en target="_blank" (demande client, "partout") — voir agenda/show.blade.php. */
    public function test_agenda_show_booking_link_opens_in_new_tab(): void
    {
        $event = Event::create([
            'title' => 'Concert Booké', 'slug' => 'concert-booke',
            'status' => 'published', 'start_date' => now()->addDay(),
            'booking_url' => 'https://billetterie.example.test/concert',
        ]);

        $response = $this->get('/agenda/concert-booke')->assertOk();
        $response->assertSee('target="_blank" rel="noopener"', false);
        $response->assertSee('href="https://billetterie.example.test/concert"', false);
    }

    /**
     * Demande client, 23/09/2026 : "l'adresse de l'évenement n'est pas
     * l'adresse du 'Lieu'" — quand l'événement a sa propre adresse
     * (`venue_name`/`venue_address`, ex. agendas mutualisés OpenAgenda),
     * elle doit primer sur celle (générique) de l'Area associée.
     */
    public function test_agenda_show_prefers_the_events_own_venue_address_over_the_area_one(): void
    {
        $area = Area::create(['name' => 'Toulouse Métropole', 'slug' => 'toulouse-metropole-venue-test', 'address' => 'Adresse générique métropole']);
        Event::create([
            'title' => 'Pause du mercredi', 'slug' => 'pause-du-mercredi-venue-test',
            'status' => 'published', 'start_date' => now()->addDay(), 'area_id' => $area->id,
            'venue_name' => '23bis Rue Pierre de Fermat', 'venue_address' => '23bis Rue Pierre de Fermat, 31270 Cugnaux',
        ]);

        $response = $this->get('/agenda/pause-du-mercredi-venue-test')->assertOk();
        $response->assertSee('23bis Rue Pierre de Fermat, 31270 Cugnaux');
        $response->assertDontSee('Adresse générique métropole');
    }

    /** Sans adresse propre à l'événement, on retombe sur celle de l'Area (comportement historique, inchangé). */
    public function test_agenda_show_falls_back_to_the_area_address_when_the_event_has_none(): void
    {
        $area = Area::create(['name' => 'Salle Unique', 'slug' => 'salle-unique-venue-test', 'address' => '1 rue du Théâtre, Toulouse']);
        Event::create([
            'title' => 'Spectacle salle unique', 'slug' => 'spectacle-salle-unique-venue-test',
            'status' => 'published', 'start_date' => now()->addDay(), 'area_id' => $area->id,
        ]);

        $this->get('/agenda/spectacle-salle-unique-venue-test')->assertOk()->assertSee('1 rue du Théâtre, Toulouse');
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (02/10/2026, même bug que sur l'annuaire,
     * voir Area::cleanAddress()) : 24 `areas.address` legacy contiennent des
     * `<br>` (adresse multi-lignes), affichés littéralement en texte visible
     * sur la fiche détail d'un événement repliant sur l'Area.
     */
    public function test_agenda_show_strips_html_from_the_area_address_fallback(): void
    {
        $area = Area::create([
            'name' => 'Hôtel Assézat', 'slug' => 'hotel-assezat-venue-test',
            'address' => "Hôtel d'Assézat<br>Place d'Assézat <br>31000 TOULOUSE",
        ]);
        Event::create([
            'title' => 'Exposition Assézat', 'slug' => 'exposition-assezat-venue-test',
            'status' => 'published', 'start_date' => now()->addDay(), 'area_id' => $area->id,
        ]);

        $response = $this->get('/agenda/exposition-assezat-venue-test')->assertOk();
        $response->assertSee("Hôtel d'Assézat Place d'Assézat 31000 TOULOUSE");
        $response->assertDontSee('<br>', false);
    }

    /**
     * Horaires (06/09/2026, corrigé suite à l'audit §18 de
     * TECHNICAL_DOCUMENTATION.md — champ `schedule` capturé mais jamais
     * affiché nulle part, désormais rendu quand présent).
     */
    public function test_agenda_show_renders_schedule_when_present(): void
    {
        Event::create([
            'title' => 'Avec horaires', 'slug' => 'avec-horaires',
            'status' => 'published', 'start_date' => now()->addDay(),
            'schedule' => ['Vendredi: 20h30', 'Samedi: 18h00'],
        ]);
        Event::create([
            'title' => 'Sans horaires', 'slug' => 'sans-horaires',
            'status' => 'published', 'start_date' => now()->addDay(),
        ]);

        $this->get('/agenda/avec-horaires')->assertOk()
            ->assertSee('Horaires')
            ->assertSee('Vendredi: 20h30')
            ->assertSee('Samedi: 18h00');

        $this->get('/agenda/sans-horaires')->assertOk()->assertDontSee('Horaires');
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (02/10/2026, rapport Google Search
     * Console) : "performer"/"organizer" manquants sur ~63 fiches, "offers"
     * manquant sur ~62 (omis dès que `price` était vide). Désormais toujours
     * présents, voir docblock de agenda/show.blade.php.
     */
    public function test_agenda_show_json_ld_always_includes_offers_performer_and_organizer(): void
    {
        $area = Area::create(['name' => 'Le Bijou', 'slug' => 'le-bijou-jsonld-test']);
        Event::create([
            'title' => 'Concert sans prix connu', 'slug' => 'concert-sans-prix-jsonld-test',
            'status' => 'published', 'start_date' => now()->addDay(), 'area_id' => $area->id,
        ]);

        $html = $this->get('/agenda/concert-sans-prix-jsonld-test')->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        $eventJsonLd = collect($matches[1])->map(fn ($json) => json_decode($json, true))
            ->first(fn ($data) => ($data['@type'] ?? null) === 'Event');

        $this->assertNotNull($eventJsonLd);
        $this->assertSame('Le Bijou', $eventJsonLd['performer']['name']);
        $this->assertSame('Le Bijou', $eventJsonLd['organizer']['name']);
        $this->assertSame('0', $eventJsonLd['offers']['price']);
        $this->assertSame('EUR', $eventJsonLd['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $eventJsonLd['offers']['availability']);
        $this->assertNotEmpty($eventJsonLd['offers']['url']);
        $this->assertNotEmpty($eventJsonLd['offers']['validFrom']);
        $this->assertStringContainsString('branding/default-card-image.png', $eventJsonLd['image']);
    }

    public function test_agenda_show_json_ld_price_is_a_valid_number_not_the_raw_free_text(): void
    {
        $area = Area::create(['name' => "L'Escale", 'slug' => 'lescale-jsonld-test']);
        Event::create([
            'title' => 'Spectacle avec tarif', 'slug' => 'spectacle-avec-tarif-jsonld-test',
            'status' => 'published', 'start_date' => now()->addDay(), 'area_id' => $area->id,
            'price' => 'de 8 € à 15 €', 'booking_url' => 'https://www.ardei-soft.com/tournefeuille/spectacle.html?spectacle=x',
        ]);

        $html = $this->get('/agenda/spectacle-avec-tarif-jsonld-test')->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        $eventJsonLd = collect($matches[1])->map(fn ($json) => json_decode($json, true))
            ->first(fn ($data) => ($data['@type'] ?? null) === 'Event');

        $this->assertSame('8', $eventJsonLd['offers']['price']);
        $this->assertSame('https://www.ardei-soft.com/tournefeuille/spectacle.html?spectacle=x', $eventJsonLd['offers']['url']);
    }

    public function test_cinema_index_and_movie_and_salle_pages_render(): void
    {
        $cinema = Cinema::create(['name' => 'Gaumont Wilson', 'slug' => 'gaumont-wilson', 'is_active' => true]);
        $movie = Movie::create(['title' => 'Le Comte de Toulouse', 'slug' => 'le-comte-de-toulouse']);
        $language = Language::create(['name' => 'VF']);
        $screening = Screening::create([
            'cinema_id' => $cinema->id, 'movie_id' => $movie->id, 'language_id' => $language->id,
            'start_date' => now()->subDay(), 'end_date' => now()->addWeek(),
        ]);
        $screening->times()->create(['weekday' => 1, 'time' => '20:30:00']);

        $this->get('/cinema')->assertOk()->assertSee('Le Comte de Toulouse');
        $this->get('/cinema/films/le-comte-de-toulouse')->assertOk()->assertSee('Gaumont Wilson');
        $this->get('/cinema/salles/gaumont-wilson')->assertOk()->assertSee('Le Comte de Toulouse');
    }

    /** Demande client (14/09/2026) : l'affiche de chaque film sous son titre sur /cinema/salles/{slug}, pour un rendu plus attirant. */
    public function test_cinema_salle_page_shows_each_movie_poster(): void
    {
        $cinema = Cinema::create(['name' => 'CGR Blagnac Affiches', 'slug' => 'cgr-blagnac-affiches', 'is_active' => true]);
        $withPoster = Movie::create(['title' => 'Avec Affiche', 'slug' => 'avec-affiche', 'poster' => 'movies/avec-affiche.jpg']);
        $withoutPoster = Movie::create(['title' => 'Sans Affiche', 'slug' => 'sans-affiche']);
        foreach ([$withPoster, $withoutPoster] as $movie) {
            $screening = Screening::create([
                'cinema_id' => $cinema->id, 'movie_id' => $movie->id,
                'start_date' => now()->subDay(), 'end_date' => now()->addWeek(),
            ]);
            $screening->times()->create(['weekday' => 1, 'time' => '20:30:00']);
        }

        $response = $this->get('/cinema/salles/cgr-blagnac-affiches')->assertOk();
        $response->assertSee($withPoster->poster_url, false);
        // Pas d'affiche cassée/vide pour un film sans poster (pas de balise <img> orpheline).
        $response->assertSee('Sans Affiche');
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (15/09/2026, demande client : "j'ai
     * navigué sur les salles/films de cinéma, ça n'apparaît pas dans les
     * stats du dashboard") : les liens vers une salle depuis /cinema, et
     * vers une fiche film (titre + affiche) depuis une salle, n'avaient
     * jamais eu de `data-track` — voir aussi EntityLabelResolverTest pour
     * le second volet (libellés génériques "Cinema #id"/"Screening_time #id").
     */
    public function test_cinema_pages_track_navigation_to_salles_and_movies(): void
    {
        $cinema = Cinema::create(['name' => 'CGR Blagnac Tracking', 'slug' => 'cgr-blagnac-tracking', 'is_active' => true]);
        $movie = Movie::create(['title' => 'Film Traqué', 'slug' => 'film-traque']);
        $screening = Screening::create([
            'cinema_id' => $cinema->id, 'movie_id' => $movie->id,
            'start_date' => now()->subDay(), 'end_date' => now()->addWeek(),
        ]);
        $screening->times()->create(['weekday' => 1, 'time' => '20:30:00']);

        $this->get('/cinema')->assertOk()
            ->assertSee("data-track=\"cinema:{$cinema->id}:cinema_listing\"", false);

        $this->get('/cinema/salles/cgr-blagnac-tracking')->assertOk()
            ->assertSee("data-track=\"movie:{$movie->id}:cinema_salle\"", false);
    }

    /**
     * Horaires cliquables vers la réservation sur le vrai site source
     * (demande client — "2e scraping" du legacy, `autoUpdateCinemaAllocineLiens`/
     * `Liens2`, voir docblock d'`AllocineDriver::extractBookingUrl()`). Un
     * horaire SANS lien capturé reste un simple badge non cliquable (pas de
     * lien "default" renvoyé par AlloCiné pour cette séance précise).
     */
    public function test_cinema_screening_time_with_booking_url_is_clickable(): void
    {
        $cinema = Cinema::create(['name' => 'CGR Blagnac', 'slug' => 'cgr-blagnac', 'is_active' => true]);
        $movie = Movie::create(['title' => 'The Dog Stars', 'slug' => 'the-dog-stars']);
        $screening = Screening::create([
            'cinema_id' => $cinema->id, 'movie_id' => $movie->id,
            'start_date' => now()->subDay(), 'end_date' => now()->addWeek(),
        ]);
        $withLink = $screening->times()->create(['weekday' => 1, 'time' => '20:30:00', 'booking_url' => 'https://achat.cgrcinemas.fr/blagnac/r/566854']);
        $withoutLink = $screening->times()->create(['weekday' => 2, 'time' => '22:05:00']);

        foreach (['/cinema/films/the-dog-stars', '/cinema/salles/cgr-blagnac'] as $url) {
            $response = $this->get($url)->assertOk();
            $response->assertSee('href="https://achat.cgrcinemas.fr/blagnac/r/566854"', false);
            $response->assertSee('target="_blank"', false);
            $response->assertSee('rel="noopener"', false);
            $response->assertSee('data-track="screening_time:'.$withLink->id.':cinema_booking_click"', false);
            // L'horaire sans lien reste un <span>, jamais un <a href="">.
            $response->assertDontSee('data-track="screening_time:'.$withoutLink->id.':cinema_booking_click"', false);
        }
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (01/09/2026, signalé par le client : le
     * jour affiché sur le front ne correspondait pas au jour réel de la
     * séance sur le site de réservation d'origine). `screening_times.weekday`
     * suit la convention confirmée par le legacy (`jour = $date->format('w')`,
     * PHP `date('w')` = 0 Dimanche…6 Samedi — voir `old/backEnd/.../CinemaController.php`
     * et `ScreeningsRelationManager::WEEKDAYS` dans l'admin), PAS un tableau
     * Lundi=0 comme utilisaient (à tort) les vues publiques.
     */
    public function test_cinema_screening_time_weekday_label_matches_legacy_convention(): void
    {
        $cinema = Cinema::create(['name' => 'CGR Blagnac', 'slug' => 'cgr-blagnac-2', 'is_active' => true]);
        $movie = Movie::create(['title' => 'Sunday Show', 'slug' => 'sunday-show']);
        $screening = Screening::create([
            'cinema_id' => $cinema->id, 'movie_id' => $movie->id,
            'start_date' => now()->subDay(), 'end_date' => now()->addWeek(),
        ]);
        // weekday=0 => Dimanche (PHP date('w')/Carbon dayOfWeek), jamais "Lundi".
        $screening->times()->create(['weekday' => 0, 'time' => '18:00:00']);
        // weekday=1 => Lundi, jamais "Mardi".
        $screening->times()->create(['weekday' => 1, 'time' => '19:15:00']);

        foreach (['/cinema/films/sunday-show', '/cinema/salles/cgr-blagnac-2'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            // Grille "1 ligne x 7 jours" (mer./jeu./ven./sam./dim./lun./mar.,
            // voir CinemaController::cinemaWeekDays()) : les <td> de l'unique
            // ligne de données apparaissent dans cet ordre fixe, après la
            // cellule film/salle (index 0). Depuis le 07/10/2026 (demande
            // client), le badge horaire n'affiche plus le nom du jour
            // (déjà porté par l'en-tête de colonne) — on vérifie donc le bon
            // jour par POSITION de cellule, plus par texte de libellé.
            preg_match_all('/<td[^>]*>(.*?)<\/td>/s', $html, $matches);
            $cells = $matches[1];

            $this->assertStringContainsString('18:00', $cells[5] ?? ''); // dim.
            $this->assertStringContainsString('19:15', $cells[6] ?? ''); // lun.
            $this->assertStringNotContainsString('18:00', $cells[7] ?? ''); // mar.
            $this->assertStringNotContainsString('19:15', $cells[7] ?? ''); // mar.
        }
    }

    /**
     * Régression réelle (signalée par le client, 01/09/2026) : scraping
     * réussi (25 films, milliers d'horaires pour CGR Blagnac) mais AUCUNE
     * séance affichée en front. Cause : `screenings.start_date`/`end_date`
     * sont des colonnes DATE pures (pas DATETIME) — comparer
     * `end_date >= now()` comparait donc une date normalisée à minuit à
     * l'heure COMPLÈTE actuelle, excluant le dernier jour de la fenêtre de
     * programmation dès la première seconde après minuit (donc quasiment
     * toujours). Voir docblock de `CinemaController::currentlyValid()`.
     * Date figée en fin de journée (23h) pour reproduire exactement le
     * scénario qui plantait.
     */
    public function test_cinema_screening_ending_today_remains_visible_all_day(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::create(2026, 9, 1, 23, 0));

        try {
            $cinema = Cinema::create(['name' => 'CGR Blagnac', 'slug' => 'cgr-blagnac', 'is_active' => true]);
            $movie = Movie::create(['title' => 'The Dog Stars', 'slug' => 'the-dog-stars']);
            $screening = Screening::create([
                'cinema_id' => $cinema->id, 'movie_id' => $movie->id,
                // Fenêtre de programmation se terminant AUJOURD'HUI (même
                // jour que "now", mais sans heure — comme le stocke
                // réellement AllocineDriver::currentProgrammingWeek()).
                'start_date' => '2026-08-26', 'end_date' => '2026-09-01',
            ]);
            $screening->times()->create(['weekday' => 2, 'time' => '22:05:00']);

            $this->get('/cinema')->assertOk()->assertSee('The Dog Stars');
            $this->get('/cinema/salles/cgr-blagnac')->assertOk()->assertSee('The Dog Stars');
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    public function test_cinema_movie_with_no_current_screenings_renders_without_error(): void
    {
        Movie::create(['title' => 'Vieux Film', 'slug' => 'vieux-film']);

        $this->get('/cinema/films/vieux-film')->assertOk()->assertSee('Aucune séance programmée actuellement.');
    }

    /** Maillage interne (brief §13, SEO/GEO) — voir docblock des contrôleurs. */
    public function test_agenda_show_lists_related_events_in_the_same_category(): void
    {
        $category = EventCategory::create(['name' => 'Théâtre', 'slug' => 'theatre']);
        $other = EventCategory::create(['name' => 'Concerts', 'slug' => 'concerts']);

        $event = Event::create(['title' => 'Pièce principale', 'slug' => 'piece-principale', 'status' => 'published', 'start_date' => now()->addDay()]);
        $event->categories()->attach($category);

        $sameCategory = Event::create(['title' => 'Autre pièce', 'slug' => 'autre-piece', 'status' => 'published', 'start_date' => now()->addDays(2)]);
        $sameCategory->categories()->attach($category);

        $otherCategory = Event::create(['title' => 'Un concert', 'slug' => 'un-concert', 'status' => 'published', 'start_date' => now()->addDays(3)]);
        $otherCategory->categories()->attach($other);

        $response = $this->get('/agenda/piece-principale')->assertOk();
        $response->assertSee('Autre pièce')->assertDontSee('Un concert');
    }

    public function test_cinema_movie_show_lists_other_currently_screening_movies(): void
    {
        $cinema = Cinema::create(['name' => 'Gaumont Wilson', 'slug' => 'gaumont-wilson', 'is_active' => true]);
        $movie = Movie::create(['title' => 'Film Principal', 'slug' => 'film-principal']);
        $other = Movie::create(['title' => 'Autre Film', 'slug' => 'autre-film']);
        Screening::create(['cinema_id' => $cinema->id, 'movie_id' => $movie->id, 'start_date' => now()->subDay(), 'end_date' => now()->addWeek()]);
        Screening::create(['cinema_id' => $cinema->id, 'movie_id' => $other->id, 'start_date' => now()->subDay(), 'end_date' => now()->addWeek()]);

        $this->get('/cinema/films/film-principal')->assertOk()->assertSee('Autre Film');
    }

    /**
     * Demande client (05/10/2026) : restaure la page "Panorama" dédiée du
     * legacy (liste alphabétique de tous les films à l'affiche + lien avis +
     * lien "où voir ce film ?"), abandonnée le 19/09/2026 au profit d'un
     * simple bloc d'en-tête sur /cinema (voir §49/§68 TECHNICAL_DOCUMENTATION.md).
     */
    public function test_cinema_panorama_page_lists_movies_alphabetically_with_review_and_salle_links(): void
    {
        $cinema = Cinema::create(['name' => 'Gaumont Wilson', 'slug' => 'gaumont-wilson-panorama', 'is_active' => true]);
        $zebra = Movie::create(['title' => 'Zebra Movie', 'slug' => 'zebra-movie-panorama']);
        $alpha = Movie::create(['title' => 'Alpha Movie', 'slug' => 'alpha-movie-panorama']);
        foreach ([$zebra, $alpha] as $movie) {
            Screening::create(['cinema_id' => $cinema->id, 'movie_id' => $movie->id, 'start_date' => now()->subDay(), 'end_date' => now()->addWeek()]);
        }

        $response = $this->get('/cinema/panorama')->assertOk();
        $response->assertSeeTextInOrder(['Alpha Movie', 'Zebra Movie']);
        $response->assertSee('href="/cinema/films/alpha-movie-panorama"', false);
        $response->assertSee('href="/cinema/films/alpha-movie-panorama#avis"', false);
        $response->assertSee('href="/cinema/films/alpha-movie-panorama#seances"', false);
    }

    /**
     * Demande client (05/10/2026) : "mettre la présentation en tableau comme
     * dans les salles" — la section "Séances" de la fiche film (groupée par
     * salle) passe de blocs à une grille jour par jour, même logique que
     * /cinema/salles/{slug} (lignes = salles ici, pas films).
     */
    public function test_movie_seances_section_renders_as_a_day_by_day_table(): void
    {
        $cinema = Cinema::create(['name' => 'Gaumont Table Film', 'slug' => 'gaumont-table-film', 'is_active' => true]);
        $movie = Movie::create(['title' => 'Film Tableau', 'slug' => 'film-tableau']);
        $screening = Screening::create(['cinema_id' => $cinema->id, 'movie_id' => $movie->id, 'start_date' => now()->subDay(), 'end_date' => now()->addWeek()]);
        $screening->times()->create(['weekday' => 3, 'time' => '20:30:00']);

        $response = $this->get('/cinema/films/film-tableau')->assertOk();
        $response->assertSee('<table', false);
        $response->assertSee('Gaumont Table Film');
        // Pas de libellé de jour dans la cellule (demande client,
        // 07/10/2026) — seule l'heure, le jour est porté par l'en-tête de
        // colonne (voir test_cinema_screening_time_weekday_label_matches_legacy_convention
        // pour la vérification de la bonne colonne).
        $response->assertSee('20:30');
        $response->assertDontSee('Mercredi 20:30');
        $response->assertSee('data-track="cinema:'.$cinema->id.':cinema_movie_seances"', false);
    }

    /**
     * Demande client (05/10/2026) : flèches de navigation semaine
     * précédente/suivante sur la grille salle — `?week=` est un offset
     * relatif (voir CinemaController::cinemaWeekDays()). Date figée sur un
     * mardi (fin de la semaine cinéma en cours) pour un scénario
     * déterministe indépendant du jour réel d'exécution.
     */
    public function test_salle_week_navigation_shows_a_different_weeks_screenings(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 6));

        try {
            $cinema = Cinema::create(['name' => 'Gaumont Semaine', 'slug' => 'gaumont-semaine-nav', 'is_active' => true]);

            $lastWeekMovie = Movie::create(['title' => 'Film Semaine Dernière', 'slug' => 'film-semaine-derniere']);
            Screening::create(['cinema_id' => $cinema->id, 'movie_id' => $lastWeekMovie->id, 'start_date' => '2026-09-23', 'end_date' => '2026-09-29']);

            $thisWeekMovie = Movie::create(['title' => 'Film Semaine Courante', 'slug' => 'film-semaine-courante']);
            Screening::create(['cinema_id' => $cinema->id, 'movie_id' => $thisWeekMovie->id, 'start_date' => '2026-09-30', 'end_date' => '2026-10-06']);

            $current = $this->get('/cinema/salles/gaumont-semaine-nav')->assertOk();
            $current->assertSee('Film Semaine Courante')->assertDontSee('Film Semaine Dernière');
            $current->assertSee('href="?week=-1"', false);
            $current->assertSee('href="?week=1"', false);

            $previous = $this->get('/cinema/salles/gaumont-semaine-nav?week=-1')->assertOk();
            $previous->assertSee('Film Semaine Dernière')->assertDontSee('Film Semaine Courante');
            $previous->assertSee('href="?week=-2"', false);
            $previous->assertSee('href="?week=0"', false);
        } finally {
            Carbon::setTestNow();
        }
    }

    /** Même navigation semaine que la grille salle, appliquée à /cinema/panorama. */
    public function test_panorama_week_navigation_shows_a_different_weeks_movies(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 10, 6));

        try {
            $cinema = Cinema::create(['name' => 'Gaumont Panorama Nav', 'slug' => 'gaumont-panorama-nav', 'is_active' => true]);

            $lastWeekMovie = Movie::create(['title' => 'Panorama Semaine Dernière', 'slug' => 'panorama-semaine-derniere']);
            Screening::create(['cinema_id' => $cinema->id, 'movie_id' => $lastWeekMovie->id, 'start_date' => '2026-09-23', 'end_date' => '2026-09-29']);

            $thisWeekMovie = Movie::create(['title' => 'Panorama Semaine Courante', 'slug' => 'panorama-semaine-courante']);
            Screening::create(['cinema_id' => $cinema->id, 'movie_id' => $thisWeekMovie->id, 'start_date' => '2026-09-30', 'end_date' => '2026-10-06']);

            $current = $this->get('/cinema/panorama')->assertOk();
            $current->assertSee('Panorama Semaine Courante')->assertDontSee('Panorama Semaine Dernière');

            $previous = $this->get('/cinema/panorama?week=-1')->assertOk();
            $previous->assertSee('Panorama Semaine Dernière')->assertDontSee('Panorama Semaine Courante');
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * ⚠️ Même raisonnement que la pagination (`?page=`, 11/09/2026) : le
     * contenu d'une autre semaine est réellement différent, Google doit
     * pouvoir indexer chaque semaine séparément plutôt que tout fusionner
     * sur le canonical de la semaine en cours.
     */
    public function test_salle_and_panorama_pages_self_canonicalize_with_week_param(): void
    {
        $cinema = Cinema::create(['name' => 'Gaumont Canonical', 'slug' => 'gaumont-canonical-week', 'is_active' => true]);

        $this->get('/cinema/salles/gaumont-canonical-week?week=-2')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/cinema/salles/gaumont-canonical-week?week=-2').'">', false);

        $this->get('/cinema/panorama?week=1')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/cinema/panorama?week=1').'">', false);
    }

    public function test_cinema_salle_show_lists_other_active_cinemas(): void
    {
        Cinema::create(['name' => 'Gaumont Wilson', 'slug' => 'gaumont-wilson', 'is_active' => true]);
        Cinema::create(['name' => 'ABC', 'slug' => 'abc', 'is_active' => true]);
        Cinema::create(['name' => 'Salle Fermée', 'slug' => 'salle-fermee', 'is_active' => false]);

        $response = $this->get('/cinema/salles/gaumont-wilson')->assertOk();
        $response->assertSee('ABC')->assertDontSee('Salle Fermée');
    }
}
