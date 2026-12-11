<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pages d'erreur 404/500 (audit UX, 11/12/2026) : Laravel servait jusqu'ici
 * sa page blanche générique pour toute route inconnue, sans aucune identité
 * ToulouseWeb ni moyen de retrouver son chemin.
 */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_unknown_route_renders_the_branded_404_page(): void
    {
        $response = $this->get('/cette-page-n-existe-vraiment-pas');

        $response->assertNotFound();
        $response->assertSee('404');
        $response->assertSee('Retour à l', false);
    }

    /**
     * La vue 500 est volontairement autonome (pas de <x-layouts.app>, voir
     * son docblock) : elle doit pouvoir se rendre seule, sans la moindre
     * requête en base, pour rester affichable même en cas de panne BDD.
     */
    public function test_the_500_view_renders_standalone_without_any_component(): void
    {
        $html = view('errors.500')->render();

        $this->assertStringContainsString('Une erreur technique est survenue', $html);
        $this->assertStringNotContainsString('x-layouts', $html);
    }
}
