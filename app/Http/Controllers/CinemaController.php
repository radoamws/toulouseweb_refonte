<?php

namespace App\Http\Controllers;

use App\Models\Cinema;
use App\Models\Movie;
use App\Models\Page;
use App\Rules\Recaptcha;
use App\Support\AdminNotifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cinéma (brief §9). Alimenté par les données migrées (§10) ET par le
 * scraper AlloCiné (`scrape:cinema`/`AllocineDriver`, quotidien, vérifié en
 * direct le 25/08/2026 — 25/25 sources réelles, voir TECHNICAL_DOCUMENTATION.md
 * §13) qui tient à jour films/salles/horaires précis.
 */
class CinemaController extends Controller
{
    public function index(Request $request): View
    {
        $movies = Movie::query()
            ->whereHas('screenings', fn (Builder $q) => $q->currentlyValid())
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q').'%'))
            ->orderBy('title')
            ->paginate(24)
            ->withQueryString();

        // Demande client (05/10/2026) : restaurer l'entrée "par salle" (2
        // colonnes "Toulouse et complexes"/"Toiles de banlieues") comme
        // contenu principal de /cinema — préférée par le client à la grille
        // de films seule ("l'entrée par salle est plus pertinente que
        // l'entrée par film car d'un seul coup d'oeil on peut se
        // déterminer"). Voir Cinema::zone, backfillé depuis le legacy
        // (migration add_zone_to_cinemas_table).
        $complexeCinemas = Cinema::where('is_active', true)->where('zone', 'complexe')->orderBy('name')->get();
        $banlieueCinemas = Cinema::where('is_active', true)->where('zone', 'banlieue')->orderBy('name')->get();

        // "Les plus commentés" (demande client, 19/09/2026 — bonne pratique
        // des sites de cinéma type AlloCiné) : agrégats calculés en base
        // (withCount/withAvg) pour éviter un N+1 sur `publishedComments`,
        // limité aux films actuellement à l'affiche.
        $mostCommented = Movie::query()
            ->whereHas('screenings', fn (Builder $q) => $q->currentlyValid())
            // whereHas plutôt que having('published_comments_count', '>', 0) :
            // HAVING sur un alias de subquery n'est pas portable (SQLite,
            // utilisé en test, le refuse — "HAVING clause on a non-aggregate
            // query" — contrairement à MySQL qui l'accepte).
            ->whereHas('publishedComments')
            ->withCount('publishedComments')
            ->withAvg('publishedComments', 'rating')
            ->orderByDesc('published_comments_count')
            ->limit(6)
            ->get();

        $this->recordPageView($request);

        $weekDays = $this->cinemaWeekDays();

        return view('cinema.index', [
            'movies' => $movies,
            'complexeCinemas' => $complexeCinemas,
            'banlieueCinemas' => $banlieueCinemas,
            'mostCommented' => $mostCommented,
            // "Panorama" de la semaine (demande client, 19/09/2026, exemple
            // donné : "du 16 Septembre 2026 au 22 septembre 2026" — un
            // mercredi à mardi, PAS la semaine civile lundi→dimanche du
            // calendrier agenda) : convention de l'industrie du cinéma en
            // France, où les nouveaux films sortent le mercredi.
            'weekStart' => $weekDays->first(),
            'weekEnd' => $weekDays->last(),
            // Fiche "menu" migrée (bug réel corrigé le 08/09/2026, voir
            // docblock équivalent sur EventController::renderIndex()) —
            // '/cinema' n'avait ici aucun repli du tout (toujours []).
            'seo' => Page::where('key', 'seo-menu-cinema')->first()?->resolveSeo() ?? [],
        ]);
    }

    public function showMovie(Request $request, string $slug): View|\Illuminate\Http\RedirectResponse
    {
        $movie = Movie::where('slug', $slug)->first();
        if (! $movie) {
            return $this->redirectOrAbort($request->path());
        }

        $movie->load([
            'screenings' => fn ($q) => $q->currentlyValid()->with(['cinema', 'language', 'types', 'times']),
            'publishedComments' => fn ($q) => $q->latest(),
        ]);
        // Grille jour par jour (demande client, 05/10/2026 — même
        // présentation que /cinema/salles/{slug}), toujours la semaine en
        // cours (pas de navigation ici, non demandée sur cette page).
        $weekDays = $this->cinemaWeekDays();

        $screeningsByCinema = $movie->screenings->groupBy('cinema.name');
        $commentsCount = $movie->publishedComments->count();
        $averageRating = $movie->publishedComments->whereNotNull('rating')->avg('rating');

        // Maillage interne (brief §13, SEO/GEO) — autres films actuellement
        // à l'affiche, hors film courant.
        $related = Movie::query()
            ->whereHas('screenings', fn (Builder $q) => $q->currentlyValid())
            ->where('id', '!=', $movie->id)
            ->latest('release_date')
            ->limit(4)
            ->get();

        $this->recordPageView($request, 'movie', $movie->id);

        return view('cinema.movie', [
            'movie' => $movie,
            'screeningsByCinema' => $screeningsByCinema,
            'weekDays' => $weekDays,
            'commentsCount' => $commentsCount,
            'averageRating' => $averageRating,
            'related' => $related,
            'seo' => $movie->resolveSeo(),
        ]);
    }

    /**
     * Avis sur un film (demande client, 19/09/2026) — même workflow de
     * modération STRICT que les annonces/événements proposés (voir
     * App\Http\Controllers\ClassifiedController::store()) : jamais de
     * publication automatique, `status` toujours forcé à `pending` ici,
     * seul un admin (MovieCommentResource) le fait passer à `published`.
     * Pas de compte visiteur sur ce site (voir docblock de MovieComment) —
     * soumission anonyme + honeypot + throttle (route `cinema.movie.comment`),
     * mêmes protections anti-spam que les autres formulaires publics.
     */
    public function storeComment(Request $request, string $slug): RedirectResponse
    {
        $movie = Movie::where('slug', $slug)->first();
        if (! $movie) {
            return $this->redirectOrAbort($request->path());
        }

        $validated = $request->validate([
            'author_name' => ['required', 'string', 'max:255'],
            'author_email' => ['required', 'email', 'max:255'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'max:2000'],
            // Honeypot anti-spam (même convention que les autres formulaires
            // publics, voir ClassifiedController::store()).
            'website' => ['size:0'],
            'g-recaptcha-response' => Recaptcha::rules('movie_comment'),
        ]);

        $comment = $movie->comments()->create([
            'author_name' => $validated['author_name'],
            'author_email' => $validated['author_email'],
            'rating' => $validated['rating'],
            'body' => $validated['body'],
            'status' => 'pending', // jamais autre chose ici
        ]);

        AdminNotifier::send(
            'Nouvel avis film à valider',
            [
                'Film' => $movie->title,
                'Auteur' => $comment->author_name,
                'Note' => $comment->rating.'/5',
            ],
            route('filament.admin.resources.movie-comments.edit', $comment),
            'Valider ou refuser cet avis',
        );

        return redirect()
            ->route('cinema.movie', $movie->slug)
            ->with('status', 'Merci, votre avis a bien été reçu et sera publié après validation par notre équipe.');
    }

    public function showCinema(Request $request, string $slug): View|\Illuminate\Http\RedirectResponse
    {
        $cinema = Cinema::where('slug', $slug)->first();
        if (! $cinema) {
            return $this->redirectOrAbort($request->path());
        }

        // Navigation semaine précédente/suivante (demande client, 05/10/2026)
        // — `?week=` est un OFFSET relatif (entier signé), jamais une date
        // brute : garde les liens Précédent/Suivant triviaux à construire
        // (offset±1) et évite d'exposer/parser un format de date en query
        // string. `validOn()` (généralisation de `currentlyValid()`, voir
        // Screening::scopeValidOn()) sélectionne les séances de la semaine
        // demandée, passée ou future, pas seulement celle d'aujourd'hui.
        //
        // ⚠️ Semaine en cours (offset 0) : référence `now()`, PAS le mercredi
        // de la semaine affichée. En donnée réelle les deux coïncident presque
        // toujours (une Screening est toujours créée avec `start_date` = le
        // mercredi de SA semaine de scraping), mais `now()` reste la
        // référence correcte pour "actuellement en salle" — une séance dont
        // la fenêtre démarre après ce mercredi mais avant aujourd'hui (ex.
        // avant-première ajoutée en cours de semaine) doit rester visible.
        $weekOffset = (int) $request->integer('week');
        $weekDays = $this->cinemaWeekDays($weekOffset);
        $referenceDate = $weekOffset === 0 ? now() : $weekDays->first();

        $cinema->load([
            'screenings' => fn ($q) => $q->validOn($referenceDate)->with(['movie', 'language', 'times']),
        ]);

        // Maillage interne (brief §13, SEO/GEO) — autres salles actives,
        // hors salle courante.
        $related = Cinema::where('is_active', true)
            ->where('id', '!=', $cinema->id)
            ->orderBy('name')
            ->limit(4)
            ->get();

        $this->recordPageView($request, 'cinema', $cinema->id);

        return view('cinema.salle', [
            'cinema' => $cinema,
            'related' => $related,
            // Demande client (05/10/2026) : grille jour par jour (mercredi à
            // mardi, horaires en ordre chronologique) plutôt qu'une liste de
            // badges d'horaires mélangés — voir resources/views/cinema/salle.blade.php.
            'weekDays' => $weekDays,
            'weekOffset' => $weekOffset,
            'seo' => $cinema->resolveSeo(),
        ]);
    }

    /**
     * Page dédiée "Panorama" (demande client, 05/10/2026 — restaure la page
     * du legacy après un 1er essai en simple bloc d'en-tête sur /cinema,
     * voir TECHNICAL_DOCUMENTATION.md §49/§68) : liste alphabétique de TOUS
     * les films actuellement à l'affiche, SEO propre (distincte de /cinema),
     * un tableau plutôt qu'une grille d'affiches — l'intérêt ici est la
     * recherche par titre, pas la découverte visuelle (déjà couverte par
     * /cinema).
     */
    public function panorama(Request $request): View
    {
        // Navigation semaine précédente/suivante (demande client, 05/10/2026)
        // — même mécanique offset que showCinema(), voir son commentaire
        // (notamment le choix de `now()` plutôt que le mercredi de la
        // semaine pour l'offset 0).
        $weekOffset = (int) $request->integer('week');
        $weekDays = $this->cinemaWeekDays($weekOffset);
        $referenceDate = $weekOffset === 0 ? now() : $weekDays->first();

        $movies = Movie::query()
            ->whereHas('screenings', fn (Builder $q) => $q->validOn($referenceDate))
            ->withCount('publishedComments')
            ->orderBy('title')
            ->paginate(50)
            ->withQueryString();

        $this->recordPageView($request);

        return view('cinema.panorama', [
            'movies' => $movies,
            'weekDays' => $weekDays,
            'weekOffset' => $weekOffset,
            'seo' => Page::where('key', 'seo-cinema-panorama')->first()?->resolveSeo() ?? [],
        ]);
    }

    /**
     * Les 7 jours d'une semaine cinéma (mercredi à mardi, convention
     * française de sortie des films, voir index()), sous forme de dates
     * Carbon réelles pour l'affichage ("mer. 07/10") — PAS les 7 entiers 0-6
     * de `ScreeningTime::weekday`, qui restent le seul critère de
     * regroupement réel des horaires (un gabarit hebdomadaire récurrent, pas
     * une date calendaire, voir resources/views/components/cinema/screening-time.blade.php).
     * `$day->dayOfWeek` (Carbon) donne directement l'entier à utiliser pour
     * retrouver les horaires de ce jour dans cette même convention.
     *
     * `$offset` (demande client, 05/10/2026 — navigation semaine précédente/
     * suivante sur la grille salle/panorama) décale d'autant de semaines
     * entières ; 0 (défaut) = la semaine en cours.
     *
     * @return \Illuminate\Support\Collection<int, \Illuminate\Support\Carbon>
     */
    private function cinemaWeekDays(int $offset = 0): \Illuminate\Support\Collection
    {
        $start = now()->startOfWeek(\Carbon\Carbon::WEDNESDAY)->addWeeks($offset);

        return collect(range(0, 6))->map(fn (int $i) => $start->copy()->addDays($i));
    }

    // Le filtre "séance actuellement valide" (bug DATE-vs-DATETIME trouvé et
    // corrigé ici le 01/09/2026, voir TECHNICAL_DOCUMENTATION.md §13) vit
    // maintenant sur `Screening::scopeCurrentlyValid()` — extrait le
    // 07/09/2026 (audit SEO/perf final) après avoir trouvé que
    // `GenerateSitemap` dupliquait cette même logique SANS le correctif
    // (comparait à `now()`, pas `now()->toDateString()`), un bug réel qui
    // pouvait faire manquer des films au sitemap dès la première seconde
    // après minuit — voir docblock de `Screening::scopeCurrentlyValid()`.
}
