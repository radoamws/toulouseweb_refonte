<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pages légales/institutionnelles (audit UX/confiance, 11/12/2026) : le
 * footer liait déjà vers /mentions-legales et /confidentialite sans que la
 * route n'existe (404 en prod) — voir StaticPageController et la migration
 * `seed_legal_pages` qui crée le contenu réel.
 */
class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: string}> */
    public static function pageProvider(): array
    {
        return [
            'mentions légales' => ['/mentions-legales', 'mentions-legales'],
            'confidentialité' => ['/confidentialite', 'confidentialite'],
            'cgv' => ['/cgv', 'cgv'],
            'à propos' => ['/a-propos', 'a-propos'],
        ];
    }

    /** @dataProvider pageProvider */
    public function test_legal_page_renders_its_seeded_content(string $uri, string $key): void
    {
        $page = Page::where('key', $key)->first();
        $this->assertNotNull($page, "La page '{$key}' doit être seedée par la migration seed_legal_pages.");

        $response = $this->get($uri);

        $response->assertOk();
        $response->assertSee($page->title);
    }

    /** @dataProvider pageProvider */
    public function test_inactive_legal_page_returns_404(string $uri): void
    {
        Page::query()->update(['is_active' => false]);

        $this->get($uri)->assertNotFound();
    }

    public function test_footer_links_to_all_four_legal_pages(): void
    {
        $response = $this->get('/');

        $response->assertSee('/a-propos', false);
        $response->assertSee('/mentions-legales', false);
        $response->assertSee('/cgv', false);
        $response->assertSee('/confidentialite', false);
    }
}
