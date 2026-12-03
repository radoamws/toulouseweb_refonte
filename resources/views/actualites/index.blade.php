@php
    // ItemList schema.org (demande client, 13/11/2026, même raisonnement
    // que cinema/index.blade.php).
    $jsonLd = $news->isEmpty() ? null : [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'itemListElement' => collect($news->items())->values()->map(fn ($item, $i) => array_filter([
            '@type' => 'ListItem',
            'position' => $i + 1,
            'url' => $item->publicUrl(),
            'name' => $item->title,
        ]))->all(),
    ];
@endphp

<x-layouts.app :seo="$seo">
    @push('head')
        <link rel="alternate" type="application/rss+xml" title="Actualités — ToulouseWeb" href="{{ url('/actualites.xml') }}">
    @endpush
    @if ($jsonLd)
        @push('head')
            <script type="application/ld+json">{!! json_encode($jsonLd) !!}</script>
        @endpush
    @endif

    <div class="mx-auto max-w-[96rem] px-4 py-10 sm:px-6 lg:px-6">
        <x-ui.breadcrumb :items="$category
            ? [['label' => 'Actualités', 'href' => '/actualites'], ['label' => $category->name]]
            : [['label' => 'Actualités']]" />

        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="font-heading text-2xl font-bold text-ink-900 sm:text-3xl">
                {{ $category ? $category->name.' à Toulouse' : 'Actualités de Toulouse' }}
            </h1>
            <div class="flex flex-wrap gap-2">
                <form method="GET" class="flex gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Rechercher…"
                        class="w-full rounded-full border border-ink-200 px-4 py-2 text-sm focus:border-brand-500 focus:outline-none sm:w-64">
                    {{-- Tri (demande client, 12/09/2026) : soumission automatique au
                    changement, le champ de recherche `q` du même formulaire reste
                    préservé (pas besoin d'un input caché séparé). --}}
                    <select name="sort" onchange="this.form.submit()"
                        class="rounded-full border border-ink-200 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none">
                        @foreach ($sortOptions as $value => $label)
                            <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-ui.button type="submit" variant="outline" size="sm">Rechercher</x-ui.button>
                </form>
                <x-ui.button href="/actualites/proposer" variant="primary" size="sm">Proposer une actualité</x-ui.button>
            </div>
        </div>

        {{-- Intro courte (demande client, 26/11/2026 — renforcer le contexte
        "Toulouse" sur les pages actualités/catégories). --}}
        <p class="mt-3 max-w-3xl text-ink-600">
            @if ($category)
                Toute l'actualité {{ mb_strtolower($category->name) }} à Toulouse et dans son agglomération, au fil de l'eau.
            @else
                Toute l'actualité locale de Toulouse et sa région : événements, vie associative, culture, bons plans et informations pratiques.
            @endif
        </p>

        @if ($categories->isNotEmpty())
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="/actualites" class="rounded-full px-3 py-1.5 text-sm {{ ! $category ? 'bg-brand-600 text-white' : 'bg-ink-50 text-ink-700 hover:bg-ink-100' }}">Toutes</a>
                @foreach ($categories as $cat)
                    <a href="/actualites/{{ $cat->slug }}" class="rounded-full px-3 py-1.5 text-sm {{ $category?->id === $cat->id ? 'bg-brand-600 text-white' : 'bg-ink-50 text-ink-700 hover:bg-ink-100' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>
        @endif

        @if ($news->isEmpty())
            <p class="mt-10 text-ink-500">Aucune actualité ne correspond à ces critères.</p>
        @else
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($news as $item)
                    <x-ui.card
                        :href="'/actualites/'.$item->slug"
                        :image="$item->image_url"
                        :eyebrow="$item->category?->name"
                        :title="$item->title"
                        :meta="$item->published_at?->translatedFormat('d M Y')"
                        :track="'news:'.$item->id.':actualites_listing'"
                    />
                @endforeach
            </div>

            <div class="mt-10">{{ $news->links() }}</div>
        @endif
    </div>
</x-layouts.app>
