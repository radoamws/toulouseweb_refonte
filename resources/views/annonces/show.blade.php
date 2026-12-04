@php
    // Schema.org Product/Offer (audit SEO, 26/11/2026) — seule entité
    // publique sans structured data jusqu'ici (Listing/Event/News/Movie en
    // ont tous une, voir leurs show.blade.php respectifs). `offers` n'est
    // ajouté que si un prix existe : un `Offer` sans `price` est invalide
    // pour Google (voir annuaire/show.blade.php pour le même principe de
    // cohérence stricte entre JSON-LD et affichage réel).
    $offers = $classified->price ? array_filter([
        '@type' => 'Offer',
        'price' => (string) $classified->price,
        'priceCurrency' => 'EUR',
        'availability' => 'https://schema.org/InStock',
        'url' => $classified->publicUrl(),
        'validThrough' => optional($classified->expires_at)->toIso8601String(),
    ]) : null;

    $jsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $classified->title,
        'description' => $classified->description ? trim(strip_tags($classified->description)) : null,
        'image' => $classified->getFirstMediaUrl('photos', 'display') ?: null,
        'offers' => $offers,
    ]);
@endphp

<x-layouts.app :seo="$seo">
    @push('head')
        <script type="application/ld+json">{!! json_encode($jsonLd) !!}</script>
    @endpush

    <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6 lg:px-8">
        <x-ui.breadcrumb :items="[
            ['label' => 'Annonces', 'href' => '/annonces'],
            ...($classified->category ? [['label' => $classified->category->name, 'href' => '/annonces/'.$classified->category->slug]] : []),
            ['label' => $classified->title],
        ]" />

        <div class="flex flex-wrap items-center gap-2">
            @if ($classified->category)
                <x-ui.badge>{{ $classified->category->name }}</x-ui.badge>
            @endif
            @if ($classified->is_featured)
                <x-ui.badge color="accent">Mise en avant</x-ui.badge>
            @endif
        </div>

        <h1 class="mt-3 font-heading text-3xl font-bold text-ink-900">{{ $classified->title }}</h1>
        @if ($classified->price)
            <p class="mt-2 text-2xl font-bold text-brand-700">{{ number_format($classified->price, 0, ',', ' ') }} €</p>
        @endif

        <div class="mt-4 flex items-center gap-2">
            <x-ui.favorite-button :model="$classified" />
            <x-ui.share-buttons :title="$classified->title" />
        </div>

        {{-- Bug réel trouvé et corrigé (15/09/2026, demande client) : les photos
        uploadées (visibles en admin, jusqu'à 8 via SpatieMediaLibraryFileUpload)
        ne s'affichaient nulle part sur le front. --}}
        <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
            @if ($classified->getMedia('photos')->isNotEmpty())
                @foreach ($classified->getMedia('photos') as $photo)
                    <a href="{{ $photo->getUrl('display') }}" target="_blank" rel="noopener" class="block aspect-[4/3] w-full overflow-hidden rounded-xl bg-ink-100">
                        <img src="{{ $photo->getUrl('card') }}" alt="{{ $classified->title }}" loading="lazy" class="h-full w-full object-cover transition hover:scale-105">
                    </a>
                @endforeach
            @else
                <div class="aspect-[4/3] w-full overflow-hidden rounded-xl bg-ink-100">
                    <x-ui.entity-image :src="null" :alt="$classified->title" />
                </div>
            @endif
        </div>

        <div class="prose prose-ink mt-6 max-w-none">{!! nl2br(e($classified->description)) !!}</div>

        <div class="mt-8 rounded-2xl border border-ink-100 bg-white p-6 shadow-sm">
            <h2 class="font-heading text-lg font-semibold text-ink-900">Contact</h2>
            <dl class="mt-3 space-y-2 text-sm">
                @if ($classified->location)
                    <div><dt class="inline font-medium text-ink-500">Localisation :</dt> <dd class="inline text-ink-800">{{ $classified->location }}</dd></div>
                @endif
                @if ($classified->contact_phone)
                    <div><dt class="inline font-medium text-ink-500">Téléphone :</dt> <dd class="inline"><a href="tel:{{ $classified->contact_phone }}" class="text-brand-700 hover:underline" data-track="classified:{{ $classified->id }}:phone_click">{{ $classified->contact_phone }}</a></dd></div>
                @endif
                <div><dt class="inline font-medium text-ink-500">Email :</dt> <dd class="inline"><a href="mailto:{{ $classified->contact_email }}" class="text-brand-700 hover:underline" data-track="classified:{{ $classified->id }}:email_click">{{ $classified->contact_email }}</a></dd></div>
            </dl>
        </div>

        @if ($related->isNotEmpty())
            <div class="mt-12">
                <h2 class="font-heading text-lg font-semibold text-ink-900">Annonces similaires</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <x-ui.card
                            :href="'/annonces/'.$item->slug"
                            :image="$item->getFirstMediaUrl('photos', 'card')"
                            :title="$item->title"
                            :meta="$item->price ? number_format($item->price, 0, ',', ' ').' €' : null"
                            :track="'classified:'.$item->id.':annonces_related'"
                        />
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.app>
