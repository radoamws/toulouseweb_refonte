<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Point d'entrée unique pour le déclenchement HTTP du WebCron Infomaniak
 * (voir App\Http\Controllers\WebCronController et
 * TECHNICAL_DOCUMENTATION.md §27).
 *
 * Contexte : l'hébergement mutualisé ne permet pas de crontab serveur
 * (confirmé : `crontab -l` refusé pour ce compte — "not allowed to use
 * this program"), seulement un "Planificateur de tâches" (WebCron) qui
 * appelle une URL à une fréquence choisie dans son interface — au mieux
 * une fois par jour sur ce plan. On ne peut donc plus s'appuyer sur
 * `Schedule::` de routes/console.php pour la production : ce mécanisme
 * suppose `schedule:run` invoqué au moins chaque minute pour pouvoir
 * faire correspondre les horaires précis (`dailyAt('05:00')`, `weekly()`
 * = dimanche minuit...) au moment exact de l'invocation — un déclenchement
 * unique et quotidien à une heure fixe (ex. 8h) ne matcherait jamais ces
 * horaires-là.
 *
 * Cette commande contourne le problème : elle exécute directement, dans
 * l'ordre, tout ce qui doit tourner au moins une fois par jour, sans
 * dépendre du timing exact de l'invocation. `routes/console.php` reste
 * inchangé (utile en local via `php artisan schedule:work`, et repris tel
 * quel si l'hébergement change un jour pour un vrai cron serveur) — les
 * deux mécanismes ne se recoupent pas en production puisque rien n'y
 * invoque `schedule:run`.
 *
 * Toutes les commandes appelées sont idempotentes/sûres à rejouer (upsert
 * pour les scrapers, `--stop-when-empty` pour la file, régénération de
 * fichier pour le sitemap) au cas où le WebCron serait configuré plus
 * souvent qu'une fois par jour.
 */
class RunWebCron extends Command
{
    protected $signature = 'webcron:run';

    protected $description = "Exécute les tâches planifiées de l'application (déclenché par le WebCron Infomaniak)";

    public function handle(): int
    {
        $this->call('queue:work', ['--stop-when-empty' => true]);
        $this->call('sitemap:generate');
        // Flux RSS (voir App\Console\Commands\GenerateFeeds) — régénéré ici
        // quotidiennement (couvre agenda/annonces), et à nouveau plusieurs
        // fois/jour par WebCronNewsController juste après scrape:news (pour
        // que le flux actualités reste aussi frais que son contenu source).
        $this->call('feed:generate');
        $this->call('scrape:cinema');
        $this->call('scrape:events');
        // `scrape:news` (actualités locales, voir
        // App\Services\Scraping\News\LeJournalToulousainDriver) n'est VOLONTAIREMENT
        // plus appelé ici depuis le 29/11/2026 (demande client : des
        // actualités de la veille, côté source, n'apparaissaient encore sur
        // ToulouseWeb que le lendemain) — tourne désormais sur son propre
        // WebCron séparé, plusieurs fois par jour, voir
        // App\Http\Controllers\WebCronNewsController.
        // Doublons agenda (demande client, 19-23/09/2026, voir
        // TECHNICAL_DOCUMENTATION.md §47/§55) — trouvé le 23/09/2026 : ce
        // n'est PAS un artefact ponctuel de migration, OpenAgenda republie
        // RÉELLEMENT le même événement sous un nouveau slug d'un jour sur
        // l'autre (nouveaux doublons apparus depuis le dernier nettoyage
        // manuel, quelques heures plus tôt) — doit donc tourner à CHAQUE
        // exécution du WebCron, juste après scrape:events, pas seulement en
        // ponctuel. Les deux commandes sont idempotentes (voir leur
        // docblock respectif).
        $this->call('content:dedupe-agenda-manual-entries');
        $this->call('content:dedupe-duplicate-events');
        $this->call('content:mark-expired');
        // Rappel essai gratuit annuaire (demande client, 24/11/2026, voir
        // App\Console\Commands\RemindListingTrialExpiring).
        $this->call('listings:remind-trial-expiring');

        // Récapitulatif quotidien des tentatives de paiement Stripe,
        // réservé au développeur (demande client, 08/12/2026, voir
        // App\Console\Commands\SendPaymentAttemptsDigest).
        $this->call('payments:send-attempts-digest');

        // Récapitulatif quotidien des 4 formulaires publics de dépôt,
        // réservé au développeur (demande client, 10/12/2026, voir
        // App\Console\Commands\SendPublishAttemptsDigest).
        $this->call('publish:send-attempts-digest');

        // Hebdomadaire (brief §15) : `Schedule::weekly()` ne peut plus matcher
        // un timing précis sans cron par minute (voir docblock ci-dessus) —
        // on ne lance cet audit que le jour où le WebCron quotidien tombe un
        // dimanche, plutôt que de le lancer tous les jours sans distinction.
        if (now()->isSunday()) {
            $this->call('redirects:audit');
            // Lignes Tisséo (brief roadmap "contenu", 14/10/2026) — même
            // raisonnement hebdomadaire que redirects:audit juste au-dessus,
            // voir Schedule::command('transport:import-tisseo-gtfs') dans
            // routes/console.php.
            $this->call('transport:import-tisseo-gtfs');
        }

        // Digest newsletter quotidien (demande client, 12/11/2026 — voir
        // App\Services\Newsletter\EntityDigestSender) : construit le
        // récapitulatif du jour PUIS le met en file via sendToAll(). Un
        // second `queue:work` est nécessaire juste après — celui du tout
        // début de cette méthode a déjà tourné AVANT que ce digest existe,
        // le laisser sans ce second passage retarderait l'envoi réel d'un
        // jour complet (jusqu'au prochain webcron).
        $this->call('newsletter:send-entity-digest');

        // Alertes email de la recherche unifiée (voir
        // App\Console\Commands\SendSearchAlerts) — même raisonnement que le
        // digest newsletter juste au-dessus : mis en file ici, nécessite le
        // même second `queue:work` ci-dessous.
        $this->call('search-alerts:send');

        $this->call('queue:work', ['--stop-when-empty' => true]);

        return self::SUCCESS;
    }
}
