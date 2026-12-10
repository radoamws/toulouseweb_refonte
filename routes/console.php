<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Planification — utile en LOCAL (`php artisan schedule:work`) et reprise
// telle quelle si l'hébergement change un jour pour un vrai cron serveur
// (`* * * * * php artisan schedule:run`, voir TECHNICAL_DOCUMENTATION.md
// §11). En PRODUCTION actuelle (Infomaniak mutualisé, pas de crontab
// serveur possible — confirmé), rien n'invoque `schedule:run` : c'est
// `App\Console\Commands\RunWebCron` (`webcron:run`), déclenché par le
// WebCron Infomaniak via App\Http\Controllers\WebCronController, qui
// exécute directement les mêmes commandes sans dépendre de ce mécanisme de
// planification par horaire — voir TECHNICAL_DOCUMENTATION.md §27. Traite
// la file d'attente sur un hébergement mutualisé sans worker permanent
// (brief §7 décision d'architecture).
Schedule::command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping();
Schedule::command('sitemap:generate')->daily();

// Flux RSS (actualités/agenda/annonces, demande client, 03/12/2026) — voir
// App\Console\Commands\GenerateFeeds. Régénéré aussi plusieurs fois/jour
// via WebCronNewsController (actualités), cette ligne ne sert qu'en local.
Schedule::command('feed:generate')->daily();

// Scraping cinéma (brief §7/§9) — fréquence quotidienne : les nouveaux
// films sortent en général le mercredi, une vérification quotidienne
// suffit largement et reste légère pour l'API distante.
Schedule::command('scrape:cinema')->dailyAt('05:00')->withoutOverlapping();

// Scraping agenda (brief §6/§21) — quotidien, 12 sources réelles (liste de
// cron de production fournie par le client), voir TECHNICAL_DOCUMENTATION.md §13.
Schedule::command('scrape:events')->dailyAt('05:30')->withoutOverlapping();

// Actualités locales (demande client, 20/11/2026) — quotidien, voir
// TECHNICAL_DOCUMENTATION.md §82.
Schedule::command('scrape:news')->dailyAt('05:45')->withoutOverlapping();

// Repérage des 404 fréquentes sans redirection (brief §15) — hebdomadaire,
// laisse le temps aux occurrences ponctuelles/scanners de se distinguer
// des vrais chemins legacy manquants.
Schedule::command('redirects:audit')->weekly();

// Lignes Tisséo (brief roadmap "contenu", 14/10/2026) — hebdomadaire
// seulement : un résumé par ligne (premier/dernier départ, fréquence
// indicative, arrêts), pas un horaire temps réel, voir docblock de
// ImportTisseoGtfs. Les horaires réels changent rarement d'une semaine à
// l'autre ; un réimport quotidien (comme le flux GTFS source lui-même)
// n'apporterait aucune valeur pour un coût de traitement inutile.
Schedule::command('transport:import-tisseo-gtfs')->weekly();

// Horaires détaillés par arrêt pour la recherche d'itinéraire avec
// correspondance (brief roadmap "contenu", 16/10/2026) — hebdomadaire,
// VOLONTAIREMENT à un jour/horaire différent de transport:import-tisseo-gtfs
// ci-dessus (benchmark réel : ~30s rien que pour l'insertion des horaires,
// voir docblock de ImportTisseoSchedule). En production, ce découplage se
// traduit par un 2e WebCron séparé (App\Http\Controllers\WebCronTransportController) ;
// cette ligne ne sert qu'en local (`php artisan schedule:work`).
Schedule::command('transport:import-tisseo-schedule')->weeklyOn(3, '03:00');

// "Gestion des contenus expirés"/"événements passés" (brief §13, SEO/GEO) —
// garde `status` cohérent côté admin, voir docblock de MarkExpiredContent
// (le filtrage public par date, lui, ne dépend pas de cette commande).
Schedule::command('content:mark-expired')->dailyAt('04:30');

// Récapitulatif quotidien des tentatives de paiement Stripe, réservé au
// développeur (demande client, 08/12/2026) — voir
// App\Console\Commands\SendPaymentAttemptsDigest. Cette ligne ne sert
// qu'en local, voir App\Console\Commands\RunWebCron pour la production.
Schedule::command('payments:send-attempts-digest')->daily();

// Récapitulatif quotidien des 4 formulaires publics de dépôt, réservé au
// développeur (demande client, 10/12/2026) — voir
// App\Console\Commands\SendPublishAttemptsDigest. Cette ligne ne sert
// qu'en local, voir App\Console\Commands\RunWebCron pour la production.
Schedule::command('publish:send-attempts-digest')->daily();
