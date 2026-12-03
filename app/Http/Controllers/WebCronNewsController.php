<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Artisan;
use Symfony\Component\HttpFoundation\Response;

/**
 * Déclencheur HTTP SÉPARÉ de `scrape:news` (demande client, 29/11/2026 : des
 * actualités publiées la veille sur la source scrapée (Le Journal
 * Toulousain) n'apparaissaient encore sur ToulouseWeb que le lendemain,
 * faute de passage du WebCron entre-temps — l'exécution quotidienne unique
 * de `webcron:run`, à 08:00, ne suffit plus pour ce contenu-là). VOLONTAIREMENT
 * distinct de App\Http\Controllers\WebCronController, même principe que
 * App\Http\Controllers\WebCronTransportController (pas pour une raison de
 * performance ici, mais de FRÉQUENCE : `scrape:news` doit tourner plusieurs
 * fois par jour — matin/midi/soir — sans entraîner `webcron:run` tout
 * entier à la même cadence (son digest newsletter quotidien,
 * `newsletter:send-entity-digest`, fusionne et envoie tout contenu encore
 * en brouillon à CHAQUE appel : le relancer plusieurs fois par jour
 * fractionnerait le digest journalier en plusieurs envois partiels au lieu
 * d'un seul envoi quotidien complet).
 *
 * Même principe de sécurité que WebCronController/WebCronTransportController
 * (jeton long/aléatoire dans l'URL, comparaison en temps constant, 404 — pas
 * 403 — sur jeton invalide), secret DIFFÉRENT (`WEBCRON_NEWS_SECRET`).
 * Nécessite un 3e WebCron à paramétrer dans le manager Infomaniak — voir
 * README.md.
 */
class WebCronNewsController extends Controller
{
    public function __invoke(string $token): Response
    {
        $expected = (string) config('services.webcron_news.secret');

        if ($expected === '' || ! hash_equals($expected, $token)) {
            abort(404);
        }

        Artisan::call('scrape:news');
        $output = Artisan::output();

        // Flux RSS actualités (voir App\Console\Commands\GenerateFeeds) —
        // régénéré ici, en plus du passage quotidien de RunWebCron, pour que
        // actualites.xml reste frais à chaque passage de ce WebCron dédié
        // (matin/midi/soir), pas seulement une fois par jour. Sortie
        // concaténée (pas juste la dernière) : `Artisan::call()` réinitialise
        // `Artisan::output()` à chaque appel de plus haut niveau, contrairement
        // aux `$this->call()` imbriqués d'une Command (voir RunWebCron).
        Artisan::call('feed:generate');
        $output .= Artisan::output();

        return response($output, 200)->header('Content-Type', 'text/plain');
    }
}
