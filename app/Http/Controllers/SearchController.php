<?php

namespace App\Http\Controllers;

use App\Models\SearchAlert;
use App\Rules\Recaptcha;
use App\Services\Search\UnifiedSearchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Recherche unifiée (chantier "optimisations" du 26/11/2026) + alertes
 * email associées — voir App\Services\Search\UnifiedSearchService et
 * App\Console\Commands\SendSearchAlerts.
 */
class SearchController extends Controller
{
    public function index(Request $request, UnifiedSearchService $search): View
    {
        $q = trim((string) $request->string('q'));

        // Filtre par type (audit UX, 11/12/2026) : `null` si absent ou
        // invalide, pour ne jamais passer une valeur arbitraire à la requête.
        $type = $request->string('type')->toString();
        $type = array_key_exists($type, UnifiedSearchService::TYPES) ? $type : null;

        $results = $q !== '' ? $search->search($q, type: $type) : collect();

        return view('recherche.index', [
            'q' => $q,
            'type' => $type,
            'results' => $results,
            // Pas de `robots: noindex` explicite ici : même convention que
            // les `?q=` déjà existants de chaque section (annuaire/agenda/
            // actualités/annonces, jamais noindex non plus) — le canonical
            // par défaut (`url()->current()`, voir components/layouts/app.blade.php)
            // exclut déjà la query string, donc toute variante `?q=...`
            // s'auto-canonicalise vers `/recherche` (indexable, lui).
            'seo' => [
                'title' => $q !== '' ? "Recherche : {$q} — ToulouseWeb" : 'Recherche — ToulouseWeb',
            ],
        ]);
    }

    /**
     * Même principe qu'App\Models\NewsletterSubscriber::subscribeEmail() :
     * pas de compte, un simple email + la requête recherchée suffisent.
     * `firstOrCreate` sur (email, query) (contrainte unique de la table) :
     * une personne qui s'abonne deux fois à la même recherche ne crée pas
     * de doublon ; si elle s'était désinscrite entre-temps, cette
     * resoumission explicite du formulaire vaut réinscription (même
     * raisonnement que NewsletterSubscriptionController::store()).
     */
    public function storeAlert(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'query' => ['required', 'string', 'max:255'],
            'website' => ['size:0'],
            'g-recaptcha-response' => Recaptcha::rules('search_alert'),
        ]);

        $alert = SearchAlert::firstOrCreate([
            'email' => mb_strtolower(trim($validated['email'])),
            'query' => $validated['query'],
        ]);

        if ($alert->status === 'unsubscribed') {
            $alert->update(['status' => 'active']);
        }

        return redirect()->route('recherche.index', ['q' => $validated['query']])
            ->with('status', 'Alerte activée ! Vous recevrez un email dès qu\'un nouveau contenu correspondra à cette recherche.');
    }

    public function unsubscribeAlert(string $token): View
    {
        $alert = SearchAlert::where('unsubscribe_token', $token)->firstOrFail();

        if ($alert->status === 'active') {
            $alert->unsubscribe();
        }

        return view('recherche.alerte-desinscrite');
    }
}
