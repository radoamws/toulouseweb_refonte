<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Event;
use App\Models\EventCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Refonte de /agenda (demande client, 18/09/2026) :
 * 1. Date de début ET de fin sur chaque fiche de la liste.
 * 2. Calendrier fusionné avec la liste (plus de bascule séparée) — cliquer
 *    un jour filtre la liste, en tenant compte de la catégorie choisie.
 * 3. Couleur distincte par catégorie (pastille de menu + bordure des fiches).
 * 4. Filtre par lieu (salle).
 *
 * Voir TECHNICAL_DOCUMENTATION.md §46. Les tests calendrier/pagination déjà
 * existants (bascule liste/calendrier, navigation mois) sont dans
 * PublicContentPagesTest.php, mis à jour dans le même commit.
 */
class AgendaFrontRedesignTest extends TestCase
{
    use RefreshDatabase;

    /**
     * ⚠️ Dates figées (`Carbon::setTestNow`) : des dates en dur NON figées
     * (`2026-10-03`/`2026-10-05`) rendaient ce test dépendant de l'horloge
     * réelle — il échouait dès que "aujourd'hui" dépassait le `end_date` de
     * l'événement (`scopeUpcoming()` l'exclut alors de la liste), ce qui
     * s'est produit en CI le 06/10/2026 sans aucun rapport avec le code
     * testé. Même précaution que les autres tests de ce fichier portant sur
     * des dates (voir plus bas, "événement du jour même"/"se termine
     * aujourd'hui").
     */
    public function test_event_card_shows_start_and_end_date(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::create(2026, 10, 1));

        try {
            Event::create([
                'title' => 'Festival de rue', 'slug' => 'festival-de-rue', 'status' => 'published',
                'start_date' => '2026-10-03', 'end_date' => '2026-10-05',
            ]);
            // Un événement d'un seul jour n'affiche pas de flèche "→" inutile.
            Event::create([
                'title' => 'Concert unique', 'slug' => 'concert-unique', 'status' => 'published',
                'start_date' => '2026-10-10', 'end_date' => '2026-10-10',
            ]);

            $response = $this->get('/agenda')->assertOk();

            $response->assertSee('03 oct. 2026 → 05 oct. 2026', false);
            $response->assertDontSee('10 oct. 2026 → 10 oct. 2026', false);
            $response->assertSee('10 oct. 2026');
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    /**
     * Tri par défaut demandé par le client (01/12/2026) : date de FIN la plus
     * proche en premier, pas la date de début — un événement commencé plus
     * tôt mais qui se termine plus tard doit donc passer APRÈS un événement
     * commencé plus tard mais qui se termine plus tôt.
     */
    public function test_events_are_ordered_by_closest_end_date_first(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::create(2026, 10, 1));

        try {
            Event::create([
                'title' => 'Festival qui commence tôt et finit tard', 'slug' => 'commence-tot-finit-tard',
                'status' => 'published', 'start_date' => '2026-10-02', 'end_date' => '2026-10-20',
            ]);
            Event::create([
                'title' => 'Concert qui commence tard et finit tôt', 'slug' => 'commence-tard-finit-tot',
                'status' => 'published', 'start_date' => '2026-10-15', 'end_date' => '2026-10-16',
            ]);
            // Sans end_date (événement d'un seul jour) : trié sur sa start_date (voir Event::scopeUpcoming()).
            Event::create([
                'title' => 'Spectacle sans date de fin', 'slug' => 'sans-date-de-fin',
                'status' => 'published', 'start_date' => '2026-10-10',
            ]);

            $response = $this->get('/agenda')->assertOk();

            $response->assertSeeInOrder([
                'Spectacle sans date de fin',
                'Concert qui commence tard et finit tôt',
                'Festival qui commence tôt et finit tard',
            ]);
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    /** Le calendrier est toujours visible, plus besoin d'un onglet séparé pour le faire apparaître. */
    public function test_calendar_and_list_are_shown_together_without_a_view_toggle(): void
    {
        $response = $this->get('/agenda')->assertOk();

        $response->assertDontSee('Calendrier');
        // Le sélecteur de mois (toujours présent) prouve que le calendrier
        // est bien rendu par défaut, sans paramètre `view=calendar`.
        $response->assertSee(now()->translatedFormat('F Y'));
    }

    public function test_clicking_a_calendar_day_narrows_the_list_respecting_the_selected_category(): void
    {
        $theatre = EventCategory::create(['name' => 'Théâtre', 'slug' => 'theatre-redesign', 'color' => '#3a9973']);
        $concert = EventCategory::create(['name' => 'Concerts', 'slug' => 'concerts-redesign', 'color' => '#e31f1d']);

        $targetDay = now()->addDays(5)->startOfDay();
        $otherDay = now()->addDays(10)->startOfDay();

        $theatreOnTargetDay = Event::create(['title' => 'Pièce du jour J', 'slug' => 'piece-du-jour-j', 'status' => 'published', 'start_date' => $targetDay]);
        $theatreOnTargetDay->categories()->attach($theatre);

        $concertOnTargetDay = Event::create(['title' => 'Concert du jour J', 'slug' => 'concert-du-jour-j', 'status' => 'published', 'start_date' => $targetDay]);
        $concertOnTargetDay->categories()->attach($concert);

        $theatreOnOtherDay = Event::create(['title' => 'Pièce autre jour', 'slug' => 'piece-autre-jour', 'status' => 'published', 'start_date' => $otherDay]);
        $theatreOnOtherDay->categories()->attach($theatre);

        // Filtré uniquement par catégorie "Théâtre" (sans date) : les 2 pièces, pas le concert.
        $response = $this->get('/agenda/theatre-redesign')->assertOk();
        $response->assertSee('Pièce du jour J')->assertSee('Pièce autre jour')->assertDontSee('Concert du jour J');

        // Catégorie + jour précis (simulateur du clic sur le calendrier) :
        // uniquement la pièce DE CE JOUR, ni l'autre pièce ni le concert.
        $response = $this->get('/agenda/theatre-redesign?date='.$targetDay->format('Y-m-d'))->assertOk();
        $response->assertSee('Pièce du jour J')
            ->assertDontSee('Pièce autre jour')
            ->assertDontSee('Concert du jour J');
    }

    public function test_category_pills_and_event_cards_use_the_category_color(): void
    {
        $theatre = EventCategory::create(['name' => 'Théâtre Couleur', 'slug' => 'theatre-couleur', 'color' => '#3a9973']);
        $event = Event::create(['title' => 'Pièce colorée', 'slug' => 'piece-coloree', 'status' => 'published', 'start_date' => now()->addDay()]);
        $event->categories()->attach($theatre);

        $response = $this->get('/agenda')->assertOk();

        // La pastille de la catégorie dans le menu.
        $response->assertSee('background-color: #3a9973', false);
        // La bordure gauche de la fiche événement.
        $response->assertSee('border-left-color: #3a9973', false);
    }

    /**
     * Demande client, 22/09/2026 : "le menu des agenda doivent avoir des
     * couleurs de fond comme les pastilles dans les encadrés" — le fond
     * teinté (color-mix) n'était jusqu'ici QUE sur le badge des fiches
     * événement, pas sur les pastilles du menu (qui n'avaient qu'un petit
     * point de couleur + une bordure). Teinte relevée à 28% le 23/09/2026
     * ("ce n'est pas trop distinct").
     */
    public function test_category_menu_pill_has_a_tinted_background_like_the_card_badge(): void
    {
        EventCategory::create(['name' => 'Exposition', 'slug' => 'exposition-fond', 'color' => '#1d6fa5']);

        $response = $this->get('/agenda')->assertOk();

        $response->assertSee('background-color: color-mix(in srgb, #1d6fa5 28%, white); color: #1d6fa5;', false);
    }

    /**
     * Demande client, 23/09/2026 : "le fond blanc de chaque encadré ait la
     * même couleur que la catégorie correspondante pour plus de mise en
     * valeur" — jusqu'ici le fond de la carte restait `bg-white` quelle que
     * soit sa catégorie (seuls la bordure gauche et le badge étaient
     * colorés). Teinte relevée à 22% le même jour ("ce n'est pas trop
     * distinct").
     */
    public function test_event_card_background_is_tinted_with_the_category_color(): void
    {
        $theatre = EventCategory::create(['name' => 'Théâtre Fond', 'slug' => 'theatre-fond', 'color' => '#3a9973']);
        $event = Event::create(['title' => 'Pièce au fond teinté', 'slug' => 'piece-fond-teinte', 'status' => 'published', 'start_date' => now()->addDay()]);
        $event->categories()->attach($theatre);

        $response = $this->get('/agenda')->assertOk();

        $response->assertSee('background-color: color-mix(in srgb, #3a9973 22%, white)', false);
    }

    /** Un événement SANS catégorie garde un fond blanc classique (pas de couleur à en tirer). */
    public function test_event_card_without_a_category_keeps_a_plain_white_background(): void
    {
        Event::create(['title' => 'Sans catégorie', 'slug' => 'sans-categorie-fond', 'status' => 'published', 'start_date' => now()->addDay()]);

        $html = $this->get('/agenda')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/href="\/agenda\/sans-categorie-fond"[^>]*class="[^"]*bg-white/s', $html);
    }

    public function test_area_filter_narrows_the_list(): void
    {
        $areaA = Area::create(['name' => 'Zénith de Toulouse', 'slug' => 'zenith-toulouse-redesign']);
        $areaB = Area::create(['name' => 'Le Bikini', 'slug' => 'le-bikini-redesign']);

        $eventA = Event::create(['title' => 'Concert au Zénith', 'slug' => 'concert-zenith', 'status' => 'published', 'area_id' => $areaA->id, 'start_date' => now()->addDay()]);
        $eventB = Event::create(['title' => 'Concert au Bikini', 'slug' => 'concert-bikini', 'status' => 'published', 'area_id' => $areaB->id, 'start_date' => now()->addDay()]);

        $response = $this->get('/agenda')->assertOk();
        $response->assertSee('Concert au Zénith')->assertSee('Concert au Bikini');
        // Seuls les lieux ayant un événement publié apparaissent dans le filtre.
        $response->assertSee('Zénith de Toulouse')->assertSee('Le Bikini');

        $response = $this->get('/agenda?area='.$areaA->id)->assertOk();
        $response->assertSee('Concert au Zénith')->assertDontSee('Concert au Bikini');
    }

    /** Un lieu sans aucun événement publié n'encombre pas le filtre (~3845 lieux au total en production, voir docblock du contrôleur). */
    public function test_area_filter_excludes_venues_without_published_events(): void
    {
        Area::create(['name' => 'Lieu Sans Événement', 'slug' => 'lieu-sans-evenement']);

        $response = $this->get('/agenda')->assertOk();

        $response->assertDontSee('Lieu Sans Événement');
    }

    /**
     * Demande client, 22/09/2026 : "faire une recherche par on-change +
     * appui sur entrée et non avec un bouton Filtrer. Faire en on-change
     * aussi le filtre par Lieu" — le formulaire se soumet désormais tout
     * seul, plus de bouton "Filtrer" visible.
     */
    public function test_search_and_area_filter_submit_automatically_without_a_filter_button(): void
    {
        $area = Area::create(['name' => 'Zénith Auto Submit', 'slug' => 'zenith-auto-submit']);
        Event::create(['title' => 'Concert test', 'slug' => 'concert-test-auto', 'status' => 'published', 'area_id' => $area->id, 'start_date' => now()->addDay()]);

        $response = $this->get('/agenda')->assertOk();

        $response->assertDontSeeText('Filtrer');
        $response->assertSee('id="q"', false);
        $response->assertSee('onchange="this.form.submit()"', false);
        $response->assertSee('onkeydown="if (event.key === \'Enter\')', false);
        $response->assertSee('<select name="area" id="area" onchange="this.form.submit()"', false);
    }

    /**
     * Demande client, 23/09/2026 : "permettre aussi dans la zone de
     * recherche libre pour rechercher les catégories : 'escale' doit
     * inclure [...] les encadrés de l'escale" — jusqu'ici la recherche ne
     * portait que sur le titre de l'événement.
     */
    public function test_search_also_matches_the_venue_name(): void
    {
        $escale = Area::create(['name' => "L'Escale", 'slug' => 'lescale-search']);
        $other = Area::create(['name' => 'Le Zénith', 'slug' => 'le-zenith-search']);

        $atEscale = Event::create(['title' => 'Spectacle du soir', 'slug' => 'spectacle-du-soir-search', 'status' => 'published', 'area_id' => $escale->id, 'start_date' => now()->addDay()]);
        $elsewhere = Event::create(['title' => 'Concert ailleurs', 'slug' => 'concert-ailleurs-search', 'status' => 'published', 'area_id' => $other->id, 'start_date' => now()->addDay()]);

        $response = $this->get('/agenda?q=escale')->assertOk();

        $response->assertSee('Spectacle du soir')->assertDontSee('Concert ailleurs');
    }

    public function test_search_also_matches_the_category_name(): void
    {
        $theatre = EventCategory::create(['name' => 'Théâtre Recherche', 'slug' => 'theatre-recherche', 'color' => '#3a9973']);
        $sport = EventCategory::create(['name' => 'Sports Recherche', 'slug' => 'sports-recherche', 'color' => '#a63f23']);

        $play = Event::create(['title' => 'Pièce sans le mot-clé', 'slug' => 'piece-sans-mot-cle', 'status' => 'published', 'start_date' => now()->addDay()]);
        $play->categories()->attach($theatre);
        $match = Event::create(['title' => 'Match sans le mot-clé', 'slug' => 'match-sans-mot-cle', 'status' => 'published', 'start_date' => now()->addDay()]);
        $match->categories()->attach($sport);

        $response = $this->get('/agenda?q=Théâtre+Recherche')->assertOk();

        $response->assertSee('Pièce sans le mot-clé')->assertDontSee('Match sans le mot-clé');
    }

    /** La recherche élargie doit rester compatible avec le filtre catégorie déjà actif (combinaison AND, pas OR global). */
    public function test_search_combines_with_the_active_category_filter(): void
    {
        $theatre = EventCategory::create(['name' => 'Théâtre Combiné', 'slug' => 'theatre-combine', 'color' => '#3a9973']);
        $sport = EventCategory::create(['name' => 'Sports Combiné', 'slug' => 'sports-combine', 'color' => '#a63f23']);
        $escale = Area::create(['name' => "L'Escale", 'slug' => 'lescale-combine']);

        $matches = Event::create(['title' => 'Théâtre à L\'Escale', 'slug' => 'theatre-escale-combine', 'status' => 'published', 'area_id' => $escale->id, 'start_date' => now()->addDay()]);
        $matches->categories()->attach($theatre);
        $wrongCategory = Event::create(['title' => 'Sport à L\'Escale', 'slug' => 'sport-escale-combine', 'status' => 'published', 'area_id' => $escale->id, 'start_date' => now()->addDay()]);
        $wrongCategory->categories()->attach($sport);

        $response = $this->get('/agenda/'.$theatre->slug.'?q=escale')->assertOk();

        $response->assertSee('Théâtre à L\'Escale')->assertDontSee('Sport à L\'Escale');
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (23/09/2026, demande client : "n'affiche
     * pas les agendas dont la date du jour égale à la date de l'événement")
     * — voir Event::scopeUpcoming(). `end_date` à minuit (cas fréquent,
     * scraper/saisie sans horaire précis) comparé à `now()` (timestamp
     * complet) faisait disparaître un événement se déroulant AUJOURD'HUI
     * dès la première seconde après minuit.
     */
    public function test_event_happening_today_remains_visible_all_day_even_late_in_the_day(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::create(2026, 9, 23, 23, 0));

        try {
            // Événement d'un seul jour, aujourd'hui même, end_date à minuit
            // (pas d'horaire précis) — exactement le cas qui disparaissait.
            Event::create([
                'title' => 'Événement du jour même', 'slug' => 'evenement-du-jour-meme',
                'status' => 'published', 'start_date' => '2026-09-23 00:00:00', 'end_date' => '2026-09-23 00:00:00',
            ]);

            $this->get('/agenda')->assertOk()->assertSee('Événement du jour même');
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    /**
     * ⚠️ Bug réel trouvé et corrigé (30/09/2026, signalé par le client : "le
     * bouton agenda du jour n'affiche toujours rien") : "Agenda du jour" est
     * une `EventCategory` comme une autre, alimentée manuellement — 0
     * événement n'y a jamais été rattaché en production (personne ne "tague"
     * un événement "aujourd'hui" à l'avance). Son nom indique pourtant un
     * filtre par DATE, pas une catégorie — traité en cas spécial dans
     * EventController::renderIndex() : ignore le rattachement catégorie
     * (qui ne matchera jamais rien) et filtre sur la date du jour.
     */
    public function test_agenda_du_jour_button_shows_todays_events_regardless_of_category_tagging(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::create(2026, 9, 30, 10, 0));

        try {
            EventCategory::create(['name' => 'Agenda du jour', 'slug' => 'agenda-du-jour']);

            // Événement du jour, SANS aucune catégorie rattachée — exactement
            // le cas réel en production (0 événement n'a jamais cette
            // catégorie), pourtant il doit apparaître.
            Event::create([
                'title' => "Concert de ce soir", 'slug' => 'concert-de-ce-soir',
                'status' => 'published', 'start_date' => '2026-09-30 20:00:00', 'end_date' => '2026-09-30 23:00:00',
            ]);
            Event::create([
                'title' => 'Spectacle de demain', 'slug' => 'spectacle-de-demain',
                'status' => 'published', 'start_date' => '2026-10-01 20:00:00',
            ]);

            $response = $this->get('/agenda/agenda-du-jour')->assertOk();
            $response->assertSee('Concert de ce soir');
            $response->assertDontSee('Spectacle de demain');
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }

    /**
     * Demande client, 23/09/2026 : "s'il n'y a pas d'image sur les
     * agendas, mettre l'image par défaut et le texte de la catégorie
     * dessus centré sur l'image (Ex: Théâtre, Rugby...)" — remplace
     * l'icône neutre affichée jusqu'ici sur la liste et la fiche détail.
     */
    public function test_event_without_an_image_shows_the_category_name_on_a_placeholder(): void
    {
        $theatre = EventCategory::create(['name' => 'Théâtre Vignette', 'slug' => 'theatre-vignette', 'color' => '#3a9973']);
        $event = Event::create(['title' => 'Sans visuel', 'slug' => 'sans-visuel', 'status' => 'published', 'start_date' => now()->addDay()]);
        $event->categories()->attach($theatre);

        $listing = $this->get('/agenda')->assertOk();
        $listing->assertSee('Théâtre Vignette');
        $listing->assertSee('background-color: #3a9973', false);

        $show = $this->get('/agenda/sans-visuel')->assertOk();
        $show->assertSee('background-color: #3a9973', false);
    }

    /** Sans catégorie du tout, un repli neutre générique ("Agenda") reste affiché — jamais de case vide. */
    public function test_event_without_an_image_or_category_shows_a_generic_placeholder(): void
    {
        Event::create(['title' => 'Sans rien', 'slug' => 'sans-rien', 'status' => 'published', 'start_date' => now()->addDay()]);

        $response = $this->get('/agenda')->assertOk();
        // Couleur de repli de la marque (aucune catégorie à en tirer).
        $response->assertSee('background-color: #a63f23;', false);
    }

    /** Même bug, pour un événement multi-jours dont AUJOURD'HUI est le dernier jour. */
    public function test_multi_day_event_ending_today_remains_visible_all_day(): void
    {
        \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::create(2026, 9, 23, 23, 0));

        try {
            Event::create([
                'title' => 'Événement qui se termine aujourd\'hui', 'slug' => 'evenement-se-termine-aujourdhui',
                'status' => 'published', 'start_date' => '2026-09-20 00:00:00', 'end_date' => '2026-09-23 00:00:00',
            ]);

            $this->get('/agenda')->assertOk()->assertSee('Événement qui se termine aujourd\'hui');
        } finally {
            \Illuminate\Support\Carbon::setTestNow();
        }
    }
}
