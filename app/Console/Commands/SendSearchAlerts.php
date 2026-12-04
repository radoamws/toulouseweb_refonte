<?php

namespace App\Console\Commands;

use App\Mail\SearchAlertDigestMail;
use App\Models\SearchAlert;
use App\Services\Search\UnifiedSearchService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Envoie, UNE FOIS PAR JOUR, un digest par alerte active contenant
 * uniquement le contenu publié DEPUIS la dernière vérification
 * (`last_checked_at`, mis à jour à CHAQUE passage que quelque chose ait
 * matché ou non — voir migration `create_search_alerts_table` — ou depuis
 * la création de l'alerte si jamais encore vérifiée) — même
 * raisonnement que App\Services\Newsletter\EntityDigestSender (jamais un
 * email par contenu correspondant, un seul récapitulatif quotidien par
 * alerte). Appelée par `RunWebCron` (voir TECHNICAL_DOCUMENTATION.md §27).
 *
 * Respecte `SEARCH_ALERTS_SENDING_ENABLED` (voir config/services.php) —
 * même coupe-circuit que `NEWSLETTER_SENDING_ENABLED`, désactivé par
 * défaut tant que le client n'a pas donné son "GO" explicite pour ce
 * nouvel envoi automatique.
 */
class SendSearchAlerts extends Command
{
    protected $signature = 'search-alerts:send';

    protected $description = "Envoie le digest quotidien des alertes de recherche (contenu publié depuis le dernier envoi)";

    public function handle(UnifiedSearchService $search): int
    {
        if (! config('services.search_alerts.sending_enabled')) {
            $this->warn('SEARCH_ALERTS_SENDING_ENABLED=false — envoi sauté.');

            return self::SUCCESS;
        }

        $sent = 0;

        SearchAlert::active()->each(function (SearchAlert $alert) use ($search, &$sent) {
            $items = $search->search($alert->query, publishedAfter: $alert->last_checked_at ?? $alert->created_at);

            if ($items->isNotEmpty()) {
                Mail::mailer('brevo')->to($alert->email)->queue(new SearchAlertDigestMail($alert, $items));
                $sent++;
            }

            $alert->update(['last_checked_at' => now()]);
        });

        $this->info("{$sent} alerte(s) envoyée(s).");

        return self::SUCCESS;
    }
}
