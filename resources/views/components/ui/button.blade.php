@props([
    'variant' => 'primary', // primary | secondary | outline | ghost
    'size' => 'md', // sm | md | lg
    'href' => null,
    'tag' => null,
])

@php
    $tag ??= $href ? 'a' : 'button';

    $variants = [
        'primary' => 'bg-brand-600 text-white hover:bg-brand-700 focus-visible:outline-brand-600',
        'secondary' => 'bg-ink-800 text-white hover:bg-ink-900 focus-visible:outline-ink-800',
        'outline' => 'border border-ink-200 text-ink-800 hover:bg-ink-50 focus-visible:outline-ink-400',
        'ghost' => 'text-brand-700 hover:bg-brand-50 focus-visible:outline-brand-600',
    ];
    $sizes = [
        'sm' => 'px-3 py-1.5 text-sm',
        'md' => 'px-4 py-2.5 text-sm',
        'lg' => 'px-6 py-3 text-base',
    ];

    $classes = 'inline-flex items-center justify-center gap-2 rounded-full font-semibold shadow-sm transition '
        .'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50 '
        .($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']);
@endphp

{{--
    Retour visuel de chargement (audit UX, 11/12/2026) : aucun bouton de
    soumission du site n'indiquait jusqu'ici qu'un clic avait bien été pris
    en compte, laissant l'utilisateur cliquer plusieurs fois par doute (sur
    un paiement Stripe notamment). Limité à `$tag === 'button'` : chaque
    `<x-ui.button>` SANS `href` de ce projet est un bouton de soumission de
    formulaire (vérifié, aucun `type="button"` pur ailleurs) — jamais
    appliqué aux liens (`$tag === 'a'`), une navigation n'a pas de "chargement".
    `setTimeout(...)` avant `loading = true` : désactiver le bouton de façon
    SYNCHRONE dans son propre gestionnaire de clic peut empêcher certains
    navigateurs d'enclencher la soumission native du formulaire — le délai
    laisse l'action par défaut (soumission) se déclencher d'abord.
--}}
<{{ $tag }}
    {{ $attributes->merge(['class' => $classes]) }}
    @if ($tag === 'a')
        href="{{ $href }}"
    @else
        x-data="{ loading: false }"
        x-on:click="if ($el.form && ! $el.form.checkValidity()) { return; } setTimeout(() => (loading = true))"
        :disabled="loading"
    @endif
>
    @if ($tag === 'button')
        <svg x-show="loading" x-cloak class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
        </svg>
    @endif
    {{ $slot }}
</{{ $tag }}>
