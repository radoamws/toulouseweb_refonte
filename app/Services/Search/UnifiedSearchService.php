<?php

namespace App\Services\Search;

use App\Models\Classified;
use App\Models\Event;
use App\Models\Listing;
use App\Models\News;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Recherche unifiée (chantier "optimisations" du 26/11/2026) — jusqu'ici,
 * chaque section du site n'offrait qu'un `?q=` local sur son propre
 * contenu (voir `ListingController`/`NewsController`/`EventController`/
 * `ClassifiedController`). Recherche sur le TITRE uniquement, même
 * comportement que ces 4 filtres existants (jamais sur le corps/la
 * description) — cohérence volontaire plutôt qu'une recherche plein texte
 * plus large mais incohérente avec le reste du site.
 *
 * Réutilisée par `App\Http\Controllers\SearchController` (résultats en
 * direct, `publishedAfter` = null) ET par
 * `App\Console\Commands\SendSearchAlerts` (`publishedAfter` =
 * `last_checked_at` de l'alerte, pour ne faire remonter que le contenu NOUVEAU
 * depuis le dernier envoi).
 */
class UnifiedSearchService
{
    public const TYPES = [
        'news' => 'Actualité',
        'event' => 'Événement',
        'listing' => 'Annuaire',
        'classified' => 'Annonce',
    ];

    /**
     * `$type` (une des clés de self::TYPES) restreint la recherche à une
     * seule section — filtre ajouté lors de l'audit UX du 11/12/2026 pour
     * éviter qu'un résultat pertinent d'une section soit évincé du top
     * `$limit` par des résultats plus récents d'une autre section. Chaque
     * sous-recherche n'est exécutée que si elle correspond au filtre
     * (aucune requête superflue).
     */
    public function search(string $term, int $limit = 30, ?Carbon $publishedAfter = null, ?string $type = null): Collection
    {
        $term = trim($term);

        if ($term === '') {
            return collect();
        }

        return collect()
            ->when($type === null || $type === 'news', fn ($c) => $c->concat($this->searchNews($term, $publishedAfter)))
            ->when($type === null || $type === 'event', fn ($c) => $c->concat($this->searchEvents($term, $publishedAfter)))
            ->when($type === null || $type === 'listing', fn ($c) => $c->concat($this->searchListings($term, $publishedAfter)))
            ->when($type === null || $type === 'classified', fn ($c) => $c->concat($this->searchClassifieds($term, $publishedAfter)))
            ->sortByDesc('date')
            ->take($limit)
            ->values();
    }

    protected function searchNews(string $term, ?Carbon $publishedAfter): Collection
    {
        return News::published()
            ->where('title', 'like', "%{$term}%")
            ->when($publishedAfter, fn ($q) => $q->where('published_at', '>', $publishedAfter))
            ->get()
            ->map(fn (News $n) => [
                'type' => 'news',
                'type_label' => self::TYPES['news'],
                'title' => $n->title,
                'excerpt' => $n->excerpt,
                'url' => $n->publicUrl(),
                'date' => $n->published_at ?? $n->created_at,
                'image' => $n->image_url,
            ]);
    }

    protected function searchEvents(string $term, ?Carbon $publishedAfter): Collection
    {
        return Event::published()->upcoming()
            ->where('title', 'like', "%{$term}%")
            ->when($publishedAfter, fn ($q) => $q->where('created_at', '>', $publishedAfter))
            ->get()
            ->map(fn (Event $e) => [
                'type' => 'event',
                'type_label' => self::TYPES['event'],
                'title' => $e->title,
                'excerpt' => $e->subtitle,
                'url' => $e->publicUrl(),
                'date' => $e->created_at,
                'image' => $e->image_url,
            ]);
    }

    protected function searchListings(string $term, ?Carbon $publishedAfter): Collection
    {
        return Listing::published()
            ->where('title', 'like', "%{$term}%")
            ->when($publishedAfter, fn ($q) => $q->where('published_at', '>', $publishedAfter))
            ->get()
            ->map(fn (Listing $l) => [
                'type' => 'listing',
                'type_label' => self::TYPES['listing'],
                'title' => $l->title,
                'excerpt' => $l->short_description,
                'url' => $l->publicUrl(),
                'date' => $l->published_at ?? $l->created_at,
                'image' => $l->getFirstMediaUrl('logo', 'card') ?: null,
            ]);
    }

    protected function searchClassifieds(string $term, ?Carbon $publishedAfter): Collection
    {
        return Classified::where('status', 'published')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->where('title', 'like', "%{$term}%")
            ->when($publishedAfter, fn ($q) => $q->where('created_at', '>', $publishedAfter))
            ->get()
            ->map(fn (Classified $c) => [
                'type' => 'classified',
                'type_label' => self::TYPES['classified'],
                'title' => $c->title,
                'excerpt' => $c->description,
                'url' => $c->publicUrl(),
                'date' => $c->created_at,
                'image' => $c->getFirstMediaUrl('photos', 'card') ?: null,
            ]);
    }
}
