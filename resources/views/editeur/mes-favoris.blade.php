<x-layouts.app :seo="['title' => 'Mes favoris', 'robots' => 'noindex,nofollow']">
    <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-heading text-3xl font-bold text-ink-900">Mes favoris</h1>
                <p class="mt-2 text-ink-600">Bonjour {{ $editor->name }}.</p>
            </div>
            <a href="{{ route('editeur.mes-publications') }}" class="text-sm font-medium text-brand-600 hover:underline">Mes publications</a>
        </div>

        @if (session('status'))
            <div class="mt-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($items->isEmpty())
            <p class="mt-8 text-ink-600">Aucun favori pour le moment. Cliquez sur le cœur d'une fiche annuaire, d'un événement, d'une actualité ou d'une annonce pour l'ajouter ici.</p>
        @else
            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <x-ui.card
                        :href="$item['url']"
                        :image="$item['image']"
                        :eyebrow="$item['type_label']"
                        :title="$item['title']"
                    />
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
