<x-layouts.app :seo="['title' => 'Désinscription alerte', 'robots' => 'noindex,nofollow']">
    <div class="mx-auto max-w-xl px-4 py-16 text-center sm:px-6 lg:px-8">
        <h1 class="font-heading text-2xl font-bold text-ink-900">Vous êtes désinscrit(e)</h1>
        <p class="mt-3 text-ink-600">
            Vous ne recevrez plus d'alerte email pour cette recherche. Vous pouvez vous réabonner à tout moment depuis la page recherche.
        </p>
        <a href="{{ route('recherche.index') }}" class="mt-6 inline-flex items-center justify-center rounded-full bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700">
            Retour à la recherche
        </a>
    </div>
</x-layouts.app>
