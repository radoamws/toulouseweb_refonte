@php
    $siteSettings = \App\Models\SiteSetting::current();

    // Schema.org NewsArticle (brief §13).
    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'NewsArticle',
        'headline' => $news->title,
        // ⚠️ Bug réel trouvé et corrigé (08/09/2026, audit SEO final,
        // TECHNICAL_DOCUMENTATION.md §24) : `excerpt` est un simple
        // TextInput admin (pas un éditeur riche), mais rien n'empêche un
        // éditeur d'y coller du HTML (constaté en direct : du "<p>...</p>"
        // brut dans le JSON-LD) — `strip_tags()` en défense, cohérent avec
        // `SeoResolverService::generateDescription()` qui le fait déjà pour
        // la balise <meta name="description"> de cette même page.
        'description' => $news->excerpt ? strip_tags($news->excerpt) : null,
        'image' => $news->image_url,
        'datePublished' => $news->published_at?->toIso8601String(),
        'dateModified' => $news->updated_at->toIso8601String(),
        'author' => $news->author ? ['@type' => 'Person', 'name' => $news->author->name] : ['@type' => 'Organization', 'name' => 'ToulouseWeb'],
        // `publisher` manquant avant ce correctif — propriété recommandée
        // par Google pour l'éligibilité complète aux résultats enrichis Article.
        'publisher' => array_filter([
            '@type' => 'Organization',
            'name' => $siteSettings->site_name,
            'logo' => $siteSettings->logo_url ? array_filter([
                '@type' => 'ImageObject',
                'url' => $siteSettings->logo_url,
            ]) : null,
        ]),
    ]);

    // Événement décrit par l'article (demande client, 03/09/2026) — schema.org
    // Event distinct de NewsArticle, seulement si l'article porte une date de
    // début (les champs suivants n'ont de sens que pour un article-événement).
    $eventJsonLd = $news->start_date ? array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Event',
        'name' => $news->title,
        'startDate' => $news->start_date->toDateString(),
        'endDate' => $news->end_date?->toDateString(),
        'location' => $news->address ? ['@type' => 'Place', 'name' => $news->address] : null,
        'offers' => $news->price ? ['@type' => 'Offer', 'price' => $news->price, 'priceCurrency' => 'EUR'] : null,
    ]) : null;
@endphp

<x-layouts.app :seo="$seo">
    @push('head')
        <script type="application/ld+json">{!! json_encode($jsonLd) !!}</script>
        @if ($eventJsonLd)
            <script type="application/ld+json">{!! json_encode($eventJsonLd) !!}</script>
        @endif
    @endpush

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Actualités', 'href' => '/actualites'],
            ...($news->category ? [['label' => $news->category->name, 'href' => '/actualites/'.$news->category->slug]] : []),
            ['label' => $news->title],
        ]" />

        <div class="mb-6 aspect-video w-full overflow-hidden rounded-2xl bg-ink-100">
            <x-ui.entity-image :src="$news->image_url" :alt="$news->title" />
        </div>

        @if ($news->category)
            <x-ui.badge>{{ $news->category->name }}</x-ui.badge>
        @endif
        <h1 class="mt-3 font-heading text-3xl font-bold text-ink-900">{{ $news->title }}</h1>
        <p class="mt-2 text-sm text-ink-500">{{ $news->published_at?->translatedFormat('d F Y') }}</p>

        <div class="mt-4 flex items-center gap-2">
            <x-ui.favorite-button :model="$news" />
            <x-ui.share-buttons :title="$news->title" />
        </div>

        {{-- Informations pratiques de l'événement décrit par l'article (demande
        client, 03/09/2026) — chaque ligne n'apparaît que si elle a une valeur. --}}
        @if ($news->start_date || $news->schedule || $news->address || $news->price || $news->phone || $news->email || ($news->website && $news->source !== 'scraped'))
            <dl class="mt-6 grid gap-4 rounded-2xl border border-ink-100 bg-white p-6 shadow-sm sm:grid-cols-2">
                @if ($news->start_date)
                    <div>
                        <dt class="text-sm font-medium text-ink-500">Date</dt>
                        <dd class="text-ink-800">
                            {{ $news->start_date->translatedFormat('d F Y') }}
                            @if ($news->end_date && ! $news->end_date->isSameDay($news->start_date))
                                &rarr; {{ $news->end_date->translatedFormat('d F Y') }}
                            @endif
                        </dd>
                    </div>
                @endif
                @if ($news->schedule)
                    <div>
                        <dt class="text-sm font-medium text-ink-500">Horaire</dt>
                        <dd class="text-ink-800">{{ $news->schedule }}</dd>
                    </div>
                @endif
                @if ($news->address)
                    <div>
                        <dt class="text-sm font-medium text-ink-500">Lieu</dt>
                        <dd class="text-ink-800">{{ $news->address }}</dd>
                    </div>
                @endif
                @if ($news->price)
                    <div>
                        <dt class="text-sm font-medium text-ink-500">Tarif</dt>
                        <dd class="text-ink-800">{{ $news->price }}</dd>
                    </div>
                @endif
                @if ($news->phone)
                    <div>
                        <dt class="text-sm font-medium text-ink-500">Téléphone</dt>
                        <dd><a href="tel:{{ $news->phone }}" class="text-brand-700 hover:underline" data-track="news:{{ $news->id }}:phone_click">{{ $news->phone }}</a></dd>
                    </div>
                @endif
                @if ($news->email)
                    <div>
                        <dt class="text-sm font-medium text-ink-500">Email</dt>
                        <dd><a href="mailto:{{ $news->email }}" class="text-brand-700 hover:underline">{{ $news->email }}</a></dd>
                    </div>
                @endif
                {{-- Scrapée : le lien vers la source est déjà mis en avant
                juste après le corps de l'article (voir plus bas), pas la
                peine de le répéter ici. --}}
                @if ($news->website && $news->source !== 'scraped')
                    <div>
                        <dt class="text-sm font-medium text-ink-500">Site web</dt>
                        <dd><a href="{{ $news->clean_website }}" target="_blank" rel="noopener" class="text-brand-700 hover:underline" data-track="news:{{ $news->id }}:website_click">Visiter le site</a></dd>
                    </div>
                @endif
            </dl>
        @endif

        <div class="prose prose-ink mt-6 max-w-none">{!! $news->body !!}</div>

        {{-- Actualité scrapée (demande client, 20/11/2026, voir
        App\Services\Scraping\News\LeJournalToulousainDriver) : seul un
        extrait est repris ici (évite le contenu dupliqué et tout risque de
        droits d'auteur) — l'article complet reste sur le site source,
        jamais republié ici. --}}
        @if ($news->source === 'scraped' && $news->website)
            <div class="mt-6 rounded-2xl border border-brand-100 bg-brand-50 p-6">
                <p class="text-sm text-ink-600">Cet article est un extrait — la suite est à lire sur le site source.</p>
                <a href="{{ $news->clean_website }}" target="_blank" rel="noopener"
                    class="mt-3 inline-flex items-center gap-1 font-semibold text-brand-700 hover:underline"
                    data-track="news:{{ $news->id }}:read_more_external">
                    Lire l'article complet →
                </a>
            </div>
        @endif

        @if ($news->youtube_embed_url)
            <div class="mt-8">
                <h2 class="font-heading text-lg font-semibold text-ink-900">Vidéo</h2>
                <div class="mt-3 aspect-video w-full overflow-hidden rounded-2xl bg-ink-900 shadow-sm">
                    <iframe
                        src="{{ $news->youtube_embed_url }}"
                        title="Vidéo — {{ $news->title }}"
                        class="h-full w-full"
                        loading="lazy"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen
                    ></iframe>
                </div>
            </div>
        @endif

        @if ($related->isNotEmpty())
            <div class="mt-12">
                <h2 class="font-heading text-lg font-semibold text-ink-900">À lire aussi</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    @foreach ($related as $item)
                        <x-ui.card :href="'/actualites/'.$item->slug" :image="$item->image_url" :title="$item->title" :track="'news:'.$item->id.':actualites_related'" />
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
