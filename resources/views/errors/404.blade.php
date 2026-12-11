<x-layouts.app :seo="['title' => 'Page introuvable — ToulouseWeb', 'robots' => 'noindex,follow']">
    <div class="mx-auto flex max-w-2xl flex-col items-center px-4 py-20 text-center sm:px-6 lg:px-8">
        <p class="font-heading text-7xl font-bold text-brand-600">404</p>
        <h1 class="mt-4 font-heading text-2xl font-bold text-ink-900">Cette page n'existe pas (ou plus)</h1>
        <p class="mt-3 text-ink-600">
            Le lien que vous avez suivi est peut-être obsolète, ou l'adresse comporte une erreur. Pas d'inquiétude,
            vous retrouverez facilement votre chemin ci-dessous.
        </p>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            <x-ui.button href="/" variant="primary">Retour à l'accueil</x-ui.button>
            <x-ui.button href="/recherche" variant="outline">Lancer une recherche</x-ui.button>
        </div>

        <div class="mt-10 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm text-ink-500">
            <a href="/actualites" class="hover:text-brand-600">Actualités</a>
            <a href="/agenda" class="hover:text-brand-600">Agenda</a>
            <a href="/cinema" class="hover:text-brand-600">Cinéma</a>
            <a href="/annuaire" class="hover:text-brand-600">Annuaire</a>
            <a href="/annonces" class="hover:text-brand-600">Annonces</a>
        </div>
    </div>
</x-layouts.app>
