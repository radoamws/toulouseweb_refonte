@props(['model'])

@php
    $editor = auth('editor')->user();
    $favorited = $editor?->hasFavorited($model) ?? false;
@endphp

@auth('editor')
    <form method="POST" action="{{ route('editeur.favoris.basculer') }}" class="inline-flex">
        @csrf
        <input type="hidden" name="type" value="{{ $model->favoriteType() }}">
        <input type="hidden" name="id" value="{{ $model->id }}">
        <button
            type="submit"
            aria-label="{{ $favorited ? 'Retirer des favoris' : 'Ajouter aux favoris' }}"
            aria-pressed="{{ $favorited ? 'true' : 'false' }}"
            class="inline-flex items-center justify-center rounded-full border border-ink-200 p-2 transition hover:bg-ink-50 {{ $favorited ? 'text-brand-600' : 'text-ink-400' }}"
        >
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="{{ $favorited ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 17.25l-.9-.82C5.4 13.14 2.5 10.5 2.5 7.36 2.5 4.8 4.5 2.75 7 2.75c1.4 0 2.74.65 3.6 1.68a4.83 4.83 0 013.6-1.68c2.5 0 4.5 2.05 4.5 4.61 0 3.14-2.9 5.78-6.6 9.07l-.1.09z" />
            </svg>
        </button>
    </form>
@else
    <a
        href="{{ route('editeur.connexion') }}"
        aria-label="Se connecter pour ajouter aux favoris"
        class="inline-flex items-center justify-center rounded-full border border-ink-200 p-2 text-ink-400 transition hover:bg-ink-50"
    >
        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10 17.25l-.9-.82C5.4 13.14 2.5 10.5 2.5 7.36 2.5 4.8 4.5 2.75 7 2.75c1.4 0 2.74.65 3.6 1.68a4.83 4.83 0 013.6-1.68c2.5 0 4.5 2.05 4.5 4.61 0 3.14-2.9 5.78-6.6 9.07l-.1.09z" />
        </svg>
    </a>
@endauth
