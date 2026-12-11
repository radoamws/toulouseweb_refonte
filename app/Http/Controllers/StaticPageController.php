<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pages légales/institutionnelles statiques (Mentions légales, CGV,
 * Confidentialité, À propos — audit UX/confiance, 11/12/2026 : le footer
 * liait déjà vers /mentions-legales et /confidentialite mais aucune route ni
 * contenu n'existait, menant à une 404). Contenu stocké dans `Page::content`
 * (RichEditor Filament, voir PageResource) pour rester éditable par le
 * client sans déploiement, comme les autres clés de `Page` (home, contact).
 */
class StaticPageController extends Controller
{
    public function mentionsLegales(Request $request): View
    {
        return $this->renderPage($request, 'mentions-legales');
    }

    public function confidentialite(Request $request): View
    {
        return $this->renderPage($request, 'confidentialite');
    }

    public function cgv(Request $request): View
    {
        return $this->renderPage($request, 'cgv');
    }

    public function aPropos(Request $request): View
    {
        return $this->renderPage($request, 'a-propos');
    }

    protected function renderPage(Request $request, string $key): View
    {
        $page = Page::where('key', $key)->where('is_active', true)->firstOrFail();

        $this->recordPageView($request);

        return view('pages.show', ['page' => $page, 'seo' => $page->resolveSeo()]);
    }
}
