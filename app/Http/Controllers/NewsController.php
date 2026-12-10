<?php

namespace App\Http\Controllers;

use App\Models\Editor;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\Page;
use App\Models\PublishAttempt;
use App\Rules\GenuineImage;
use App\Rules\Recaptcha;
use App\Services\Uploads\ImageSanitizer;
use App\Support\AdminNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/**
 * Actualités. Même pattern de résolution que l'agenda (brief §6 appliqué
 * par cohérence) : une URL /actualites/{slug} sert catégorie ou article.
 */
class NewsController extends Controller
{
    /**
     * Choix de tri de `/actualites` (demande client, 12/09/2026) — par
     * défaut, publication la plus récente d'abord (déjà le comportement
     * historique). "Date de l'événement" trie sur `start_date` (voir
     * App\Models\News, brief "informations pratiques" du 03/09/2026) — les
     * articles sans date d'événement (la majorité, simples actus) sont
     * toujours relégués en fin de liste quel que soit le sens choisi (voir
     * `orderByRaw('start_date IS NULL')` dans renderIndex()), jamais
     * mélangés arbitrairement avec des dates réelles.
     *
     * @var array<string, string>
     */
    public const SORT_OPTIONS = [
        'published_desc' => 'Publication — plus récente d\'abord',
        'published_asc' => 'Publication — plus ancienne d\'abord',
        'event_asc' => 'Date de l\'événement — croissante',
        'event_desc' => 'Date de l\'événement — décroissante',
    ];

    public function index(Request $request, ?NewsCategory $category = null): View
    {
        return $this->renderIndex($request, $category);
    }

    public function bySlug(Request $request, string $slug): View|\Illuminate\Http\RedirectResponse
    {
        if ($category = NewsCategory::where('slug', $slug)->first()) {
            return $this->renderIndex($request, $category);
        }

        $news = News::published()->where('slug', $slug)->first();
        if (! $news) {
            return $this->redirectOrAbort($request->path());
        }

        return $this->show($request, $news);
    }

    protected function renderIndex(Request $request, ?NewsCategory $category): View
    {
        $requestedSort = $request->get('sort');
        $sort = is_string($requestedSort) && array_key_exists($requestedSort, self::SORT_OPTIONS) ? $requestedSort : 'published_desc';

        $news = News::query()
            ->published()
            ->with('category')
            ->when($category, fn ($q) => $q->where('category_id', $category->id))
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->string('q').'%'))
            ->when(in_array($sort, ['event_asc', 'event_desc'], true), fn ($q) => $q->orderByRaw('start_date IS NULL'))
            ->orderBy(
                str_starts_with($sort, 'event_')
                    // `COALESCE` : un article publié sans `published_at` renseigné
                    // ne doit pas être trié comme s'il datait de l'origine des temps
                    // (NULL = plus petite valeur possible en ASC) — voir même
                    // remarque sur HomeController::index().
                    ? 'start_date'
                    : DB::raw('COALESCE(published_at, created_at)'),
                str_ends_with($sort, '_asc') ? 'asc' : 'desc',
            )
            // Départage stable en cas d'égalité (ex. plusieurs articles sans
            // start_date, ou publiés à la même seconde) — sans ce
            // départage, l'ordre relatif de ces lignes n'est pas garanti
            // d'une requête à l'autre, ce qui casserait la pagination
            // (une fiche pourrait apparaître deux fois ou jamais entre 2 pages).
            ->orderBy('id', str_ends_with($sort, '_asc') ? 'asc' : 'desc')
            ->paginate(12)
            ->withQueryString();

        $categories = NewsCategory::orderBy('name')->get();

        $this->recordPageView($request, $category ? 'news_category' : null, $category?->id);

        return view('actualites.index', [
            'news' => $news,
            'categories' => $categories,
            'category' => $category,
            'sort' => $sort,
            'sortOptions' => self::SORT_OPTIONS,
            // Fiche "menu" migrée en repli (bug réel corrigé le 08/09/2026,
            // voir docblock équivalent sur EventController::renderIndex()) —
            // contrairement à agenda/annonces/cinema, aucun `t_seo_entity`
            // legacy "actualités" n'a jamais existé (vérifié) : repli final
            // sur un titre/description écrits ici, pour ne jamais laisser
            // /actualites sur le générique du layout. Un admin peut à tout
            // moment créer une Page `seo-menu-actualites` (PageResource) pour
            // reprendre la main sans toucher au code.
            'seo' => $category
                ? $category->resolveSeo()
                : (Page::where('key', 'seo-menu-actualites')->first()?->resolveSeo() ?? [
                    'title' => 'Actualités de Toulouse et sa région | ToulouseWeb',
                    'description' => "Toute l'actualité locale de Toulouse et sa région : événements, vie associative, culture, bons plans et informations pratiques.",
                    'keywords' => 'actualités Toulouse, actu Toulouse, actualité locale, vie associative, culture, bons plans, ToulouseWeb',
                ]),
        ]);
    }

    public function show(Request $request, News $news): View
    {
        abort_unless($news->status === 'published', 404);

        $news->load(['category', 'comments' => fn ($q) => $q->where('status', 'published')->latest()]);

        $related = News::published()
            ->when($news->category_id, fn ($q) => $q->where('category_id', $news->category_id))
            ->where('id', '!=', $news->id)
            ->latest('published_at')
            ->limit(3)
            ->get();

        $this->recordPageView($request, 'news', $news->id);

        return view('actualites.show', [
            'news' => $news,
            'related' => $related,
            'seo' => $news->resolveSeo(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->recordPageView($request, 'actualite_create');

        $categories = NewsCategory::orderBy('name')->get();

        return view('actualites.create', ['categories' => $categories, 'seo' => []]);
    }

    /**
     * Dépôt public d'une proposition d'actualité (demande client,
     * 09/09/2026 — voir TECHNICAL_DOCUMENTATION.md §28). Même modèle de
     * modération STRICTE et non contournable que les autres dépôts publics
     * (Classified/Event/Listing) : `status` est TOUJOURS forcé à `pending`
     * ici, jamais de valeur envoyée par le visiteur.
     */
    public function store(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'category_id' => ['required', 'exists:news_categories,id'],
                'title' => ['required', 'string', 'max:255'],
                'excerpt' => ['nullable', 'string', 'max:255'],
                'body' => ['required', 'string', 'max:5000'],
                'submitter_email' => ['required', 'email', 'max:255'],
                // Fenêtre de validité de l'événement décrit (demande client,
                // 29/10/2026 : date de début/fin obligatoires sur le formulaire
                // public, le reste des "informations pratiques" restant
                // facultatif) — voir App\Models\News pour la distinction avec
                // `published_at` et le piège DATE vs DATETIME déjà documenté là-bas.
                'start_date' => ['required', 'date'],
                'end_date' => ['required', 'date', 'after_or_equal:start_date'],
                'schedule' => ['nullable', 'string', 'max:255'],
                'address' => ['nullable', 'string', 'max:255'],
                'price' => ['nullable', 'string', 'max:255'],
                'website' => ['nullable', 'url', 'max:255'],
                // Upload d'image sécurisé (demande client, 01/10/2026) — même
                // garde-fou que les autres dépôts publics (voir
                // EventController::store() : App\Rules\GenuineImage inspecte le
                // contenu réel du fichier, pas seulement l'extension déclarée).
                'image' => ['nullable', 'file', 'image', 'mimes:jpeg,png,webp', 'max:4096', new GenuineImage()],
                // Honeypot anti-spam (brief §18) : champ invisible, un vrai
                // visiteur ne le remplit jamais. Nommé différemment de `website`
                // (champ réel du formulaire depuis le 29/10/2026) — même pattern
                // que ListingController::store() (`url_verification`).
                'url_verification' => ['size:0'],
                'g-recaptcha-response' => Recaptcha::rules('actualite'),
            ]);
        } catch (ValidationException $e) {
            PublishAttempt::logFor(PublishAttempt::TYPE_NEWS, PublishAttempt::STATUS_FAILED, $request->input('submitter_email'), implode(' | ', Arr::flatten($e->errors())));

            throw $e;
        }

        // Rattachement automatique (demande client, 17/11/2026) — voir
        // ClassifiedController::store().
        $editor = Auth::guard('editor')->user() ?? Editor::findOrInviteByEmail($validated['submitter_email']);

        // Le slug est généré automatiquement depuis `title` par HasSlug
        // (voir App\Models\News) — pas besoin de le fournir ici.
        $news = News::create([
            ...collect($validated)->except(['url_verification', 'image', 'g-recaptcha-response'])->all(),
            'status' => 'pending', // jamais autre chose ici, voir docblock de la méthode
            'editor_id' => $editor->id,
            // Distingue des actus scrapées (demande client, 20/11/2026, voir
            // App\Services\Scraping\News\LeJournalToulousainDriver) —
            // priorisées sur la home.
            'source' => 'user_submitted',
        ]);

        PublishAttempt::logFor(PublishAttempt::TYPE_NEWS, PublishAttempt::STATUS_SUCCEEDED, $news->submitter_email);

        if ($request->hasFile('image')) {
            // Ne doit jamais faire échouer la soumission elle-même (même
            // remarque que EventController::store()) : la proposition reste
            // enregistrée sans image, à ajouter par l'admin si besoin lors
            // de la modération.
            try {
                $news->image = ImageSanitizer::sanitizeAndStore($request->file('image'), 'news');
                $news->save();
            } catch (Throwable $e) {
                Log::warning('Image actualité rejetée après validation', ['exception' => $e->getMessage()]);
            }
        }

        // Notification admin (demande client, voir App\Support\AdminNotifier
        // et TECHNICAL_DOCUMENTATION.md §28).
        AdminNotifier::send(
            'Nouvelle actualité à valider',
            [
                'Titre' => $news->title,
                'Catégorie' => $news->category?->name ?? '',
                'Proposée par' => $news->submitter_email,
            ],
            route('filament.admin.resources.news.edit', $news),
            'Valider ou refuser cette actualité',
        );

        // Comptes éditeur (demande client, 17/11/2026) — voir
        // ClassifiedController::store() et
        // Controller::notifySubmitterToManageTheirAccount().
        if (! Auth::guard('editor')->check()) {
            $this->notifySubmitterToManageTheirAccount($editor, $news->title, 'Votre proposition d\'actualité a bien été reçue');
        }

        return redirect()
            ->route('actualites.index')
            ->with('status', 'Votre proposition a bien été reçue et sera publiée après validation par notre équipe.');
    }

    /**
     * Espace client (demande client, 16/11/2026, voir
     * TECHNICAL_DOCUMENTATION.md) — même mécanisme que
     * ClassifiedController::editSpace()/updateEditSpace() (étape 1).
     */
    public function editSpace(string $token): View
    {
        $news = News::where('edit_token', $token)->firstOrFail();

        return view('actualites.edit-space', ['news' => $news, 'seo' => []]);
    }

    public function updateEditSpace(Request $request, string $token): RedirectResponse
    {
        $news = News::where('edit_token', $token)->firstOrFail();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'schedule' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'url_verification' => ['size:0'],
        ]);

        // N'écrit JAMAIS directement sur les colonnes publiées — voir
        // docblock de la migration d'espace client et News::applyPendingChanges().
        $news->update([
            'pending_changes' => collect($validated)->except('url_verification')->all(),
        ]);

        AdminNotifier::send(
            'Modification d\'actualité en attente de validation',
            ['Titre actuel' => $news->title, 'Déposant' => $news->submitter_email ?? ''],
            route('filament.admin.resources.news.edit', $news),
            'Voir la modification proposée',
        );

        return redirect()
            ->route('actualites.editSpace', $token)
            ->with('status', 'Votre modification a bien été enregistrée et sera visible après validation par notre équipe.');
    }

    /**
     * Espace éditeur authentifié ("Grande modification", demande client
     * 17/11/2026, point 4) — mêmes principes que
     * ClassifiedController::editOwned()/updateOwned(). `category_id` et
     * `image` sont déjà de vraies colonnes sur `news` (contrairement à
     * Event/Listing) : aucune clé spéciale nécessaire dans `pending_changes`,
     * `News::applyPendingChanges()` reste le merge générique.
     */
    public function editOwned(News $news): View
    {
        abort_unless($news->editor_id === Auth::guard('editor')->id(), 403);

        $categories = NewsCategory::orderBy('name')->get();

        return view('editeur.actualites.modifier', ['news' => $news, 'categories' => $categories, 'seo' => []]);
    }

    public function updateOwned(Request $request, News $news): RedirectResponse
    {
        abort_unless($news->editor_id === Auth::guard('editor')->id(), 403);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:news_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'schedule' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'price' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpeg,png,webp', 'max:4096', new GenuineImage()],
            'url_verification' => ['size:0'],
        ]);

        $pendingChanges = collect($validated)->except(['url_verification', 'image'])->all();

        if ($request->hasFile('image')) {
            try {
                $pendingChanges['image'] = ImageSanitizer::sanitizeAndStore($request->file('image'), 'news');
            } catch (Throwable $e) {
                Log::warning('Image en attente (espace éditeur) rejetée après validation', ['exception' => $e->getMessage()]);
            }
        }

        $news->update(['pending_changes' => $pendingChanges]);

        AdminNotifier::send(
            'Modification d\'actualité en attente de validation',
            ['Titre actuel' => $news->title, 'Déposant' => $news->submitter_email ?? ''],
            route('filament.admin.resources.news.edit', $news),
            'Voir la modification proposée',
        );

        return redirect()
            ->route('editeur.mes-publications')
            ->with('status', 'Votre modification a bien été enregistrée et sera visible après validation par notre équipe.');
    }
}
