<?php

namespace Tests\Feature;

use App\Models\Cinema;
use App\Models\Classified;
use App\Models\ClassifiedCategory;
use App\Models\EventCategory;
use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Correctifs de l'audit SEO/GEO/perf final (08/09/2026, demande client,
 * TECHNICAL_DOCUMENTATION.md §24) — un par bug/gap réel trouvé.
 */
class SeoAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Bug réel le plus important trouvé par l'audit : `HomeController`
     * interroge bien `Page::where('key','home')` (code déjà correct), mais
     * sur une base fraîchement migrée, aucune Page n'a jamais cette clé
     * précise (voir correctif de `MigrateSeo::findOrCreatePage()`) — la
     * home servait donc systématiquement le titre/description générique du
     * layout au lieu du contenu migré. Ce test verrouille le CHEMIN DE RENDU
     * (`HomeController` -> `Page` -> `SeoMeta` -> layout) une fois la bonne
     * Page présente — indépendamment de `migrate:seo`, qui n'est pas testé
     * automatiquement (dépend d'une vraie connexion legacy).
     */
    public function test_home_renders_the_migrated_seo_content_when_the_home_page_exists(): void
    {
        $page = Page::create(['key' => 'home', 'title' => 'Accueil', 'slug' => 'accueil']);
        $page->seoMeta()->create([
            'title' => 'ToulouseWeb.com | Sorties, Agenda, Restaurants & Commerces',
            'description' => 'Guide des sorties, événements, cinémas, concerts, restos et commerces à Toulouse.',
        ]);

        $response = $this->get('/')->assertOk();
        $response->assertSee('ToulouseWeb.com | Sorties, Agenda, Restaurants', false);
        $response->assertSee('Guide des sorties, événements, cinémas', false);
    }

    public function test_agenda_index_falls_back_to_its_seo_menu_page_when_no_category(): void
    {
        $page = Page::create(['key' => 'seo-menu-agenda', 'title' => 'Agenda', 'slug' => 'agenda-menu']);
        $page->seoMeta()->create(['title' => 'Agenda Toulouse et Environs | Événements à venir']);

        $this->get('/agenda')->assertOk()->assertSee('Agenda Toulouse et Environs', false);
    }

    public function test_annonces_index_falls_back_to_its_seo_menu_page_when_no_category(): void
    {
        $page = Page::create(['key' => 'seo-menu-annonces', 'title' => 'Annonces', 'slug' => 'annonces-menu']);
        $page->seoMeta()->create(['title' => 'Annonces Toulouse – Petites Annonces']);

        $this->get('/annonces')->assertOk()->assertSee('Annonces Toulouse', false);
    }

    public function test_cinema_index_falls_back_to_its_seo_menu_page(): void
    {
        $page = Page::create(['key' => 'seo-menu-cinema', 'title' => 'Cinéma', 'slug' => 'cinema-menu']);
        $page->seoMeta()->create(['title' => 'Cinémas à Toulouse et Environs']);

        $this->get('/cinema')->assertOk()->assertSee('Cinémas à Toulouse et Environs', false);
    }

    /**
     * Contrairement à agenda/annonces/cinema/annuaire, aucun `t_seo_entity`
     * legacy "actualités" n'a jamais existé (vérifié) — repli final
     * hardcodé dans NewsController plutôt que de laisser /actualites sur le
     * générique du layout.
     */
    public function test_actualites_index_falls_back_to_hardcoded_seo_when_no_page_exists(): void
    {
        $this->get('/actualites')->assertOk()->assertSee('Actualités de Toulouse et sa région | ToulouseWeb', false);
    }

    public function test_annuaire_category_page_seo_still_uses_its_own_category_not_the_menu_fallback(): void
    {
        $category = \App\Models\Category::create(['name' => 'Restaurants', 'slug' => 'restaurants', 'level' => 0, 'is_active' => true]);
        $category->seoMeta()->create(['title' => 'Titre spécifique catégorie Restaurants']);

        $this->get('/annuaire/restaurants')->assertOk()->assertSee('Titre spécifique catégorie Restaurants', false);
    }

    /**
     * `Str::limit()` était appelé sans `preserveWords` et avec `$end` forcé
     * à '' — coupait en plein milieu d'un mot sans aucune indication de
     * troncature (constaté en direct sur la home : "...Commerces à" au lieu
     * de "...Commerces à Toulouse").
     */
    public function test_seo_title_truncation_preserves_words_and_adds_an_ellipsis(): void
    {
        $original = 'Un titre extrêmement long qui dépasse largement la limite de soixante-dix caractères recommandée pour un vrai titre SEO';
        $page = Page::create(['key' => 'seo-menu-cinema', 'title' => 'Cinéma', 'slug' => 'cinema-menu']);
        $page->seoMeta()->create(['title' => $original]);

        $title = $page->resolveSeo()['title'];

        $this->assertLessThanOrEqual(71, mb_strlen($title)); // 70 + le caractère … (compté comme 1 par mb_strlen)
        $this->assertStringEndsWith('…', $title);

        // Ne coupe pas en plein milieu d'un mot : ce qui précède "…" doit être
        // un préfixe du texte original s'arrêtant exactement à une frontière
        // de mot (espace ou fin de chaîne), jamais au milieu d'un mot.
        $truncated = rtrim(mb_substr($title, 0, -1));
        $this->assertTrue(str_starts_with($original, $truncated));
        $charAfter = mb_substr($original, mb_strlen($truncated), 1);
        $this->assertTrue($charAfter === '' || $charAfter === ' ');
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (13/11/2026, audit SEO/GEO) : reproduit
     * en direct sur /cinema en production. Le titre personnalisé "Cinémas à
     * Toulouse et Environs | Films, Horaires & Salles - ToulouseWeb" (71
     * caractères, 1 de plus que la limite) donnait, une fois tronqué par
     * `Str::limit(..., preserveWords: true)`, "...Salles -…" : le dernier
     * "mot" avant la coupe était le simple tiret séparateur, qui restait
     * donc collé juste avant l'ellipse — perdant entièrement le suffixe de
     * marque "ToulouseWeb" ET terminant sur une ponctuation orpheline,
     * directement dans le <title> affichable en résultat de recherche.
     * Concerne 114 des 1294 titres personnalisés en base au moment du
     * constat, dont la quasi-totalité des pages de catégorie principales
     * (cinéma, agenda, annuaire...) — voir TECHNICAL_DOCUMENTATION.md §71.
     */
    public function test_seo_title_truncation_never_leaves_dangling_punctuation_before_the_ellipsis(): void
    {
        $original = 'Cinémas à Toulouse et Environs | Films, Horaires & Salles - ToulouseWeb'; // 71 caractères
        $page = Page::create(['key' => 'seo-menu-cinema-regression', 'title' => 'Cinéma', 'slug' => 'cinema-menu-regression']);
        $page->seoMeta()->create(['title' => $original]);

        $title = $page->resolveSeo()['title'];

        $this->assertStringEndsWith('…', $title);
        $this->assertStringNotContainsString('-…', $title);
        $this->assertStringNotContainsString('|…', $title);
        $this->assertStringNotContainsString(' …', $title);
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (11/09/2026, audit SEO/GEO) : la
     * troncature s'appliquait INCONDITIONNELLEMENT, y compris à un titre déjà
     * personnalisé et déjà sous la limite recommandée — constaté en direct
     * sur la home : le titre migré (69 caractères, déjà correct) perdait
     * "Toulouse" une fois retaillé à l'ancienne limite de 60.
     */
    public function test_seo_title_already_under_the_limit_is_not_truncated(): void
    {
        $original = 'ToulouseWeb.com | Sorties, Agenda, Restaurants & Commerces à Toulouse'; // 69 caractères, déjà personnalisé
        $page = Page::create(['key' => 'home', 'title' => 'Accueil', 'slug' => 'accueil']);
        $page->seoMeta()->create(['title' => $original]);

        $this->assertSame($original, $page->resolveSeo()['title']);
    }

    public function test_homepage_has_exactly_one_h1(): void
    {
        $response = $this->get('/')->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    /**
     * `public/images/og-default.jpg` n'a jamais existé (404 confirmé en
     * direct) — chaque page sans image dédiée (dont la home) partageait un
     * aperçu de lien cassé sur les réseaux sociaux.
     */
    public function test_default_og_image_is_a_real_file_not_the_missing_placeholder(): void
    {
        $this->assertFileDoesNotExist(public_path('images/og-default.jpg'));
        $this->assertFileExists(public_path('branding/toulouseweb-icon.png'));

        $response = $this->get('/')->assertOk();
        $response->assertDontSee('og-default.jpg');
        $response->assertSee('branding/toulouseweb-icon.png', false);
        $response->assertSee('name="twitter:image"', false);
    }

    /** Manquant avant ce correctif — condition pour l'éligibilité à la "sitelinks search box" Google. */
    public function test_website_search_action_schema_is_present_on_every_page(): void
    {
        $response = $this->get('/')->assertOk();
        $response->assertSee('"@type":"WebSite"', false);
        $response->assertSee('"@type":"SearchAction"', false);
    }

    /**
     * `external_url` (fragment AlloCiné brut type "salle_gen_csalle=P0071.html",
     * confirmé non-exploitable sur 26/28 salles réelles) faisait échouer la
     * validation Rich Results Google (`url` doit être une URI absolue).
     */
    public function test_movie_theater_json_ld_url_is_the_canonical_page_not_the_raw_external_url(): void
    {
        $cinema = Cinema::create([
            'name' => 'Un cinéma', 'slug' => 'un-cinema', 'is_active' => true,
            'external_url' => 'salle_gen_csalle=P0071.html',
        ]);

        $response = $this->get('/cinema/salles/un-cinema')->assertOk();
        // json_encode() échappe les "/" en "\/" par défaut — comparer à la
        // même représentation que celle réellement produite par le code.
        $response->assertSee('"url":"'.str_replace('/', '\/', route('cinema.salle', $cinema->slug)), false);
        $response->assertDontSee('salle_gen_csalle');
    }

    /** Défense en profondeur : robots.txt bloque déjà /admin, ce header empêche aussi une indexation si un lien externe y pointait. */
    public function test_admin_pages_send_a_noindex_header(): void
    {
        $response = $this->get('/admin/login');

        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_public_pages_do_not_send_a_noindex_header(): void
    {
        $response = $this->get('/')->assertOk();

        $this->assertFalse($response->headers->has('X-Robots-Tag'));
    }

    /**
     * `excerpt` est un simple TextInput admin (pas un éditeur riche), mais
     * rien n'empêche un éditeur d'y coller du HTML (constaté en direct :
     * du "<p>...</p>" brut dans le JSON-LD NewsArticle.description).
     */
    public function test_news_article_json_ld_description_strips_html_and_includes_publisher(): void
    {
        SiteSetting::current(); // s'assure que le singleton par défaut existe

        $category = NewsCategory::create(['name' => 'Vie locale', 'slug' => 'vie-locale']);
        \App\Models\News::create([
            'category_id' => $category->id, 'title' => 'Une actu', 'slug' => 'une-actu-jsonld',
            // Pas d'accents ici : json_encode() les échappe en \uXXXX par
            // défaut (comportement du code, pas un bug) — on garde la chaîne
            // de test en ASCII pour comparer directement au JSON produit.
            'body' => 'x', 'excerpt' => '<p>Un extrait avec du <strong>HTML</strong> colle par erreur</p>',
            'status' => 'published', 'published_at' => now(),
        ]);

        $response = $this->get('/actualites/une-actu-jsonld')->assertOk();
        $response->assertSee('"description":"Un extrait avec du HTML colle par erreur"', false);
        $response->assertDontSee('&lt;p&gt;', false);
        $response->assertSee('"publisher":{"@type":"Organization"', false);
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (11/09/2026, audit SEO/GEO) : `og:image`/
     * `twitter:image`/JSON-LD `image` contenaient le chemin BRUT stocké en
     * base (jamais résolu en URL absolue, jamais encodé) — un `<img src>`
     * classique fonctionne quand même (un navigateur ré-encode
     * silencieusement les espaces d'un attribut src), mais un crawler externe
     * qui lit la valeur brute d'une balise meta échoue à charger l'image.
     * Portée mesurée : 231/233 actualités publiées avaient un chemin ainsi
     * cassé.
     */
    public function test_news_og_image_is_resolved_and_url_encoded(): void
    {
        $category = NewsCategory::create(['name' => 'Vie locale', 'slug' => 'vie-locale-image']);
        \App\Models\News::create([
            'category_id' => $category->id, 'title' => 'Une actu avec image', 'slug' => 'une-actu-avec-image',
            'body' => 'x', 'image' => 'news/Laloum & Consuelo.jpg',
            'status' => 'published', 'published_at' => now(),
        ]);

        $expectedUrl = \Illuminate\Support\Facades\Storage::disk('public')->url('news/Laloum%20%26%20Consuelo.jpg');

        $response = $this->get('/actualites/une-actu-avec-image')->assertOk();
        $response->assertSee('property="og:image" content="'.$expectedUrl.'"', false);
        $response->assertDontSee('content="news/Laloum & Consuelo.jpg"', false);
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (11/09/2026, audit SEO/GEO) : une page
     * paginée (?page=2) se voyait TOUJOURS attribuer le canonical de la
     * page 1 (contenu pourtant réellement différent) — voir
     * components/layouts/app.blade.php. `?q=` doit, lui, continuer à
     * canonicaliser vers la page sans filtre (comportement déjà correct,
     * évite d'indexer une infinité de variantes de recherche).
     */
    public function test_paginated_listing_pages_self_canonicalize(): void
    {
        $category = \App\Models\Category::create(['name' => 'Restaurants', 'slug' => 'restaurants-pagination', 'level' => 0, 'is_active' => true]);
        foreach (range(1, 30) as $i) {
            $listing = \App\Models\Listing::create(['title' => "Resto {$i}", 'slug' => "resto-{$i}", 'tier' => 'free', 'status' => 'published']);
            $listing->categories()->attach($category->id);
        }

        $this->get('/annuaire?page=2')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/annuaire?page=2').'">', false);

        // Toujours correct : la recherche continue de canonicaliser vers la page sans filtre.
        $this->get('/annuaire?q=resto')->assertOk()
            ->assertSee('<link rel="canonical" href="'.url('/annuaire').'">', false);
    }

    /**
     * Demande client (12/10/2026, rapport Search Console) : le calendrier
     * de /agenda (navigation mois précédent/suivant + clic sur un jour)
     * génère un espace `?month=`/`?date=` virtuellement infini (jusqu'en
     * 2033 dans le rapport réel) — chaque variante s'auto-canonicalisait
     * (même logique que `?page=`) et devenait donc candidate à
     * l'indexation. Seules les pages "propres" (catégorie/lieu/recherche,
     * contenu réellement fini) doivent rester indexables ; les variantes
     * filtrées par date doivent passer en noindex (mais `follow`, pour ne
     * pas couper le crawl des vraies fiches événement liées depuis ces
     * pages). Voir EventController::renderIndex().
     */
    public function test_agenda_pages_are_indexable_except_date_filtered_variants(): void
    {
        $theatre = EventCategory::create(['name' => 'Théâtre', 'slug' => 'theatre-seo-robots', 'color' => '#3a9973']);
        $area = \App\Models\Area::create(['name' => 'Zénith Robots', 'slug' => 'zenith-seo-robots']);

        // Pages "propres" (demande client) : indexables.
        foreach ([
            '/agenda',
            '/agenda/theatre-seo-robots',
            '/agenda?area='.$area->id,
            '/agenda?date=&q=&area='.$area->id,
        ] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('<meta name="robots" content="index,follow">', false);
        }

        // Variantes filtrées par date (demande client) : jamais indexables.
        foreach ([
            '/agenda?month=2027-07&page=17&date=2027-07-19',
            '/agenda/theatre-seo-robots?month=2033-06&page=8&date=2033-06-09',
            '/agenda?month=2033-11&page=22&date=2033-12-07',
            '/agenda?month=2027-07', // mois seul, sans date précise : même axe infini
        ] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('<meta name="robots" content="noindex,follow">', false);
        }
    }

    /**
     * Complément au test ci-dessus : réduit aussi la DÉCOUVERTE (pas
     * seulement l'indexation) de cet espace infini — la navigation du
     * calendrier elle-même ne doit pas inciter un crawler à s'y enfoncer.
     */
    public function test_agenda_calendar_navigation_links_are_nofollow(): void
    {
        $response = $this->get('/agenda')->assertOk();

        $response->assertSee('aria-label="Mois précédent"', false);
        preg_match('/<a\s[^>]*aria-label="Mois précédent"[^>]*>/', $response->getContent(), $prev);
        preg_match('/<a\s[^>]*aria-label="Mois suivant"[^>]*>/', $response->getContent(), $next);

        $this->assertStringContainsString('rel="nofollow"', $prev[0] ?? '');
        $this->assertStringContainsString('rel="nofollow"', $next[0] ?? '');
    }

    /**
     * Audit SEO, 26/11/2026 : les annonces étaient la seule entité publique
     * sans structured data (Listing/Event/News/Movie en ont toutes une).
     */
    public function test_classified_show_renders_product_json_ld_with_a_price(): void
    {
        $category = ClassifiedCategory::create(['name' => 'Véhicules', 'slug' => 'vehicules-jsonld-test']);
        $classified = Classified::create([
            'category_id' => $category->id, 'title' => 'Vélo à vendre jsonld',
            'slug' => 'velo-a-vendre-jsonld', 'description' => 'Bon état', 'price' => 150,
            'contact_email' => 'a@example.test', 'status' => 'published',
        ]);

        $html = $this->get('/annonces/velo-a-vendre-jsonld')->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        $jsonLd = collect($matches[1])->map(fn ($json) => json_decode($json, true))
            ->first(fn ($data) => ($data['@type'] ?? null) === 'Product');

        $this->assertNotNull($jsonLd);
        $this->assertSame('Vélo à vendre jsonld', $jsonLd['name']);
        $this->assertSame('150', $jsonLd['offers']['price']);
        $this->assertSame('EUR', $jsonLd['offers']['priceCurrency']);
        $this->assertSame($classified->publicUrl(), $jsonLd['offers']['url']);
    }

    /** Une annonce sans prix ne doit jamais produire un `Offer` invalide (sans `price`) aux yeux de Google. */
    public function test_classified_show_json_ld_omits_offers_without_a_price(): void
    {
        $category = ClassifiedCategory::create(['name' => 'Dons', 'slug' => 'dons-jsonld-test']);
        Classified::create([
            'category_id' => $category->id, 'title' => 'Dons objets jsonld',
            'slug' => 'dons-objets-jsonld', 'description' => 'À donner', 'price' => null,
            'contact_email' => 'a@example.test', 'status' => 'published',
        ]);

        $html = $this->get('/annonces/dons-objets-jsonld')->assertOk()->getContent();
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);
        $jsonLd = collect($matches[1])->map(fn ($json) => json_decode($json, true))
            ->first(fn ($data) => ($data['@type'] ?? null) === 'Product');

        $this->assertNotNull($jsonLd);
        $this->assertArrayNotHasKey('offers', $jsonLd);
    }
}
