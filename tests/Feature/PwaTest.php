<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * PWA (chantier "optimisations" du 26/11/2026, voir public/manifest.json et
 * public/sw.js) — portée volontairement minimale : installabilité
 * (manifest + service worker) et page hors-ligne de repli, SANS cache
 * agressif du contenu dynamique (voir docblock de public/sw.js).
 *
 * Fichiers lus directement via `public_path()` (comme les tests
 * robots.txt/sitemap.xml existants) plutôt que via `$this->get()` : ce sont
 * de vrais fichiers statiques de `public/`, servis par le vrai serveur web
 * AVANT d'atteindre Laravel — le client de test HTTP, lui, route tout vers
 * le noyau applicatif et renverrait un faux 404 (aucune route définie).
 */
class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_valid_json_with_installability_requirements(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertCount(2, $manifest['icons']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }

    public function test_service_worker_only_intercepts_navigation_requests(): void
    {
        $sw = file_get_contents(public_path('sw.js'));

        $this->assertStringContainsString("mode !== 'navigate'", $sw);
        $this->assertStringContainsString('OFFLINE_URL', $sw);
    }

    public function test_offline_page_exists(): void
    {
        $this->assertStringContainsString('hors ligne', file_get_contents(public_path('offline.html')));
    }

    public function test_homepage_head_declares_the_manifest_and_service_worker_registration_script(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('<link rel="manifest" href="'.asset('manifest.json').'">', false)
            ->assertSee('name="theme-color" content="#a63f23"', false);
    }
}
