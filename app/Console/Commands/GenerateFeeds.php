<?php

namespace App\Console\Commands;

use App\Models\Classified;
use App\Models\Event;
use App\Models\News;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;

/**
 * Génère les flux RSS statiques publics (`public/actualites.xml`,
 * `agenda.xml`, `annonces.xml`) — syndication du contenu de ToulouseWeb
 * pour des agrégateurs/lecteurs de flux externes (chantier "optimisations"
 * du 26/11/2026, choisi par le client parmi 4 options proposées).
 *
 * Mêmes choix d'architecture que `sitemap:generate` (voir son docblock) :
 * fichier STATIQUE régénéré périodiquement plutôt que calculé à chaque
 * requête d'un lecteur de flux — évite une charge DB par scraping externe
 * sur un hébergement mutualisé sans cache applicatif. Appelé par
 * `RunWebCron` (quotidien, couvre agenda/annonces) ET par
 * `WebCronNewsController` juste après `scrape:news` (plusieurs fois par
 * jour, pour que `actualites.xml` reste aussi frais que les actualités
 * elles-mêmes — voir le docblock de ce contrôleur).
 *
 * N'inclut PAS l'annuaire (`Listing`) : contenu "fiche pérenne" consulté à
 * la demande, pas un flux d'actualité au sens RSS (déjà bien servi par le
 * sitemap/JSON-LD existants) — périmètre volontairement limité aux 3
 * contenus réellement "flux" du site (actualités, agenda, annonces).
 */
class GenerateFeeds extends Command
{
    protected $signature = 'feed:generate';

    protected $description = 'Régénère les flux RSS statiques (actualités, agenda, annonces)';

    private const LIMIT = 50;

    public function handle(): int
    {
        $this->writeFeed(
            'actualites.xml',
            'Actualités — ToulouseWeb',
            'Dernières actualités locales de Toulouse et sa région.',
            route('actualites.index'),
            News::published()->latest('published_at')->limit(self::LIMIT)->get()->map(fn (News $n) => [
                'title' => $n->title,
                'link' => route('actualites.bySlug', $n->slug),
                'guid' => route('actualites.bySlug', $n->slug),
                'description' => $n->excerpt,
                'pubDate' => $n->published_at ?? $n->created_at,
                'image' => News::resolveImageUrlEncoded($n->image),
            ])
        );

        $this->writeFeed(
            'agenda.xml',
            'Agenda — ToulouseWeb',
            'Événements à venir à Toulouse et sa région.',
            route('agenda.index'),
            Event::published()->upcoming()->latest('created_at')->limit(self::LIMIT)->get()->map(fn (Event $e) => [
                'title' => $e->title,
                'link' => route('agenda.bySlug', $e->slug),
                'guid' => route('agenda.bySlug', $e->slug),
                'description' => $e->description,
                'pubDate' => $e->created_at,
                'image' => Event::resolveImageUrlEncoded($e->image),
            ])
        );

        $this->writeFeed(
            'annonces.xml',
            'Petites annonces — ToulouseWeb',
            'Dernières petites annonces publiées sur ToulouseWeb.',
            route('annonces.index'),
            Classified::where('status', 'published')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
                ->latest()
                ->limit(self::LIMIT)
                ->get()
                ->map(fn (Classified $c) => [
                    'title' => $c->title,
                    'link' => route('annonces.bySlug', $c->slug),
                    'guid' => route('annonces.bySlug', $c->slug),
                    'description' => $c->description,
                    'pubDate' => $c->created_at,
                    'image' => $c->getFirstMediaUrl('photos', 'card') ?: null,
                ])
        );

        $this->info('Flux RSS régénérés (actualites.xml, agenda.xml, annonces.xml).');

        return self::SUCCESS;
    }

    private function writeFeed(string $filename, string $title, string $description, string $link, Collection $items): void
    {
        $items = $items->map(function (array $item) {
            $item['imageType'] = $this->guessImageType($item['image'] ?? null);

            return $item;
        });

        $xml = view('feeds.rss', [
            'title' => $title,
            'description' => $description,
            'link' => $link,
            'selfUrl' => url("/{$filename}"),
            'items' => $items,
        ])->render();

        file_put_contents(public_path($filename), $xml);
    }

    private function guessImageType(?string $url): string
    {
        return match (strtolower(pathinfo((string) $url, PATHINFO_EXTENSION))) {
            'webp' => 'image/webp',
            'png' => 'image/png',
            'gif' => 'image/gif',
            default => 'image/jpeg',
        };
    }
}
