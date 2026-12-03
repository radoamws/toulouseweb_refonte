<?php

namespace App\Observers;

use App\Jobs\RegenerateFeeds;
use Illuminate\Database\Eloquent\Model;

/**
 * Même principe qu'App\Observers\RegeneratesSitemapObserver (voir son
 * docblock) — déclenche App\Jobs\RegenerateFeeds pour les 3 modèles
 * réellement présents dans un flux RSS (News, Event, Classified ; voir
 * App\Console\Commands\GenerateFeeds).
 */
class RegeneratesFeedsObserver
{
    public function saved(Model $model): void
    {
        RegenerateFeeds::dispatch();
    }

    public function deleted(Model $model): void
    {
        RegenerateFeeds::dispatch();
    }

    public function restored(Model $model): void
    {
        RegenerateFeeds::dispatch();
    }
}
