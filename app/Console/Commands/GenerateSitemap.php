<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\Cinema;
use App\Models\Classified;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Listing;
use App\Models\Movie;
use App\Models\News;
use App\Models\TransportLine;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * Génère public/sitemap.xml (brief §13) à partir du contenu réellement
 * public/indexable. Fichier statique régénéré par cron (voir
 * TECHNICAL_DOCUMENTATION.md §11) plutôt que calculé à chaque requête
 * (contrairement à SiteMapController::generate du legacy, sans cache —
 * voir audit backend §4).
 *
 * N'inclut PAS : les 18k+ événements historiques expirés, les 17k+ films
 * sans lien direct avec une page indexable pérenne au-delà de leurs
 * séances courantes (évite un sitemap disproportionné par rapport au
 * contenu réellement pertinent pour les moteurs de recherche — à revoir
 * si le volume de contenu réel augmente significativement).
 *
 * ⚠️ Bug réel trouvé et corrigé (07/09/2026, audit SEO/perf final) : le
 * filtre "film actuellement à l'affiche" dupliquait la logique de
 * `CinemaController::currentlyValid()` mais SANS son correctif (comparait
 * `end_date >= now()`, un objet Carbon complet, à une colonne `DATE` pure
 * — même bug DATE-vs-DATETIME déjà trouvé et corrigé ailleurs, voir
 * `Screening::scopeCurrentlyValid()`). Le sitemap pouvait donc omettre des
 * films ayant pourtant des séances réellement en cours, quasi
 * instantanément après minuit. Centralisé dans
 * `Screening::scopeCurrentlyValid()`, réutilisé ici et par
 * `CinemaController`, pour qu'un seul endroit porte ce correctif.
 */
class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';

    protected $description = 'Régénère public/sitemap.xml à partir du contenu public actuel';

    public function handle(): int
    {
        $sitemap = Sitemap::create()
            ->add(Url::create('/')->setPriority(1.0)->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));

        foreach (['/annuaire', '/agenda', '/cinema', '/actualites', '/annonces', '/contact', '/transports', '/recherche'] as $path) {
            $sitemap->add(Url::create($path)->setPriority(0.8)->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY));
        }

        // Lignes Tisséo (brief roadmap "contenu", 14/10/2026) — contenu
        // stable (régénéré hebdomadairement, voir ImportTisseoGtfs),
        // priorité modeste (contenu utilitaire, pas la vitrine du site).
        TransportLine::where('is_active', true)->each(
            fn (TransportLine $t) => $sitemap->add(Url::create("/transports/{$t->slug}")->setLastModificationDate($t->updated_at)->setPriority(0.4))
        );

        Category::where('is_active', true)->each(
            fn (Category $c) => $sitemap->add(Url::create("/annuaire/{$c->slug}")->setLastModificationDate($c->updated_at)->setPriority(0.7))
        );

        Listing::published()->each(function (Listing $l) use ($sitemap) {
            $url = Url::create("/annuaire/fiche/{$l->slug}")->setLastModificationDate($l->updated_at)->setPriority($l->isPaid() ? 0.7 : 0.5);
            if ($logo = $l->getFirstMediaUrl('logo', 'display')) {
                $url->addImage($logo, $l->title);
            }
            $sitemap->add($url);
        });

        EventCategory::each(
            fn (EventCategory $c) => $sitemap->add(Url::create("/agenda/{$c->slug}")->setLastModificationDate($c->updated_at)->setPriority(0.6))
        );

        Event::published()->upcoming()->each(
            fn (Event $e) => $sitemap->add(Url::create("/agenda/{$e->slug}")->setLastModificationDate($e->updated_at)->setPriority(0.6))
        );

        Cinema::where('is_active', true)->each(
            fn (Cinema $c) => $sitemap->add(Url::create("/cinema/salles/{$c->slug}")->setLastModificationDate($c->updated_at)->setPriority(0.6))
        );

        // `resolveImageUrlEncoded()` (pas le simple `poster_url`/`image_url`
        // affiché en <img src>) : une balise <image:image> est lue telle
        // quelle par un crawler externe, voir docblock de cette méthode.
        Movie::whereHas('screenings', fn ($q) => $q->currentlyValid())->each(function (Movie $m) use ($sitemap) {
            $url = Url::create("/cinema/films/{$m->slug}")->setLastModificationDate($m->updated_at)->setPriority(0.6);
            if ($poster = Movie::resolveImageUrlEncoded($m->poster)) {
                $url->addImage($poster, $m->title);
            }
            $sitemap->add($url);
        });

        News::published()->each(function (News $n) use ($sitemap) {
            $url = Url::create("/actualites/{$n->slug}")->setLastModificationDate($n->updated_at)->setPriority(0.5);
            if ($image = News::resolveImageUrlEncoded($n->image)) {
                $url->addImage($image, $n->title);
            }
            $sitemap->add($url);
        });

        Classified::where('status', 'published')->each(
            fn (Classified $c) => $sitemap->add(Url::create("/annonces/{$c->slug}")->setLastModificationDate($c->updated_at)->setPriority(0.4))
        );

        $sitemap->writeToFile(public_path('sitemap.xml'));

        $this->info('sitemap.xml régénéré ('.count($sitemap->getTags()).' URLs).');

        return self::SUCCESS;
    }
}
