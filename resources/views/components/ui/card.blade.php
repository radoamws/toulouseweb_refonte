@props([
    'href' => '#',
    'image' => null,
    'eyebrow' => null,
    'title' => null,
    'meta' => null,
    'track' => null, // ex: "listing:12:homepage_annuaire"
    'aspect' => '4/3', // '4/3' (photos établissement/événement) ou '2/3' (affiches de film)
])

@php
    // Classes Tailwind écrites ici en toutes lettres (et non construites par
    // interpolation, ex. "aspect-[{{ $aspect }}]") : le scanner JIT de
    // Tailwind ne détecte que des chaînes littérales présentes dans le
    // code source, jamais le résultat d'une interpolation Blade — une
    // classe uniquement composée dynamiquement ne génère AUCUN CSS (audit
    // UX, 11/12/2026, même piège déjà rencontré avec object-cover/
    // object-contain, voir TECHNICAL_DOCUMENTATION.md §101).
    $aspectClasses = [
        '4/3' => 'aspect-[4/3]',
        '2/3' => 'aspect-[2/3]',
    ];
@endphp

<a
    href="{{ $href }}"
    @if ($track) data-track="{{ $track }}" @endif
    class="group flex flex-col overflow-hidden rounded-2xl border border-ink-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
>
    <div class="{{ $aspectClasses[$aspect] ?? $aspectClasses['4/3'] }} w-full overflow-hidden bg-ink-100">
        <x-ui.entity-image :src="$image" :alt="$title" class="transition duration-300 group-hover:scale-105" />
    </div>
    <div class="flex flex-1 flex-col gap-2 p-4">
        @if ($eyebrow)
            <p class="text-xs font-semibold uppercase tracking-wide text-brand-600">{{ $eyebrow }}</p>
        @endif
        <h3 class="font-heading text-base font-semibold leading-snug text-ink-900 group-hover:text-brand-700">
            {{ $title }}
        </h3>
        @if ($meta)
            <p class="mt-auto text-sm text-ink-500">{{ $meta }}</p>
        @endif
        {{ $slot }}
    </div>
</a>
