<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

/**
 * Régénère les flux RSS statiques (`public/actualites.xml`, `agenda.xml`,
 * `annonces.xml`) à chaque ajout/modif/suppression d'un contenu qui y
 * figure — même principe que `App\Jobs\RegenerateSitemap` (voir son
 * docblock pour le raisonnement complet : file d'attente pour ne pas
 * bloquer la sauvegarde admin, `ShouldBeUnique` pour dédupliquer plusieurs
 * sauvegardes rapprochées, `feed:generate` reconstruisant de toute façon
 * les 3 fichiers en entier depuis l'état actuel de la base).
 */
class RegenerateFeeds implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public function uniqueId(): string
    {
        return 'regenerate-feeds';
    }

    public function uniqueFor(): int
    {
        return 300;
    }

    public function handle(): void
    {
        try {
            Artisan::call('feed:generate');
        } catch (\Throwable $e) {
            Log::channel('single')->warning("RegenerateFeeds — échec : {$e->getMessage()}");
        }
    }
}
