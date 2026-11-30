<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Déclencheur HTTP SÉPARÉ de `scrape:news` (demande client, 29/11/2026) —
 * voir docblock de App\Http\Controllers\WebCronNewsController pour pourquoi
 * il ne doit SURTOUT PAS être fusionné avec /webcron (voir WebCronTest) :
 * `scrape:news` doit tourner plusieurs fois par jour (matin/midi/soir),
 * contrairement au reste de `webcron:run`. WEBCRON_NEWS_SECRET=
 * "test-webcron-news-secret-value" fixé dans phpunit.xml pour ces tests
 * uniquement.
 */
class WebCronNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_correct_token_runs_the_news_scraper_and_returns_200(): void
    {
        // Aucune ScraperSource active en base de test : seul le
        // déclenchement HTTP -> commande est testé ici, pas le scraping
        // lui-même (couvert par ScrapeNewsTest).
        $response = $this->get('/webcron-news/test-webcron-news-secret-value');
        $response->assertOk();
        $this->assertStringContainsString("Aucune source de scraping d'actualités active.", $response->getContent());
    }

    public function test_wrong_token_returns_404_not_403(): void
    {
        $this->get('/webcron-news/un-jeton-invente')->assertNotFound();
    }

    public function test_empty_token_segment_does_not_match_the_route(): void
    {
        $this->get('/webcron-news/')->assertNotFound();
    }

    public function test_route_is_disallowed_in_robots_txt(): void
    {
        $this->assertStringContainsString('Disallow: /webcron-news', file_get_contents(public_path('robots.txt')));
    }
}
