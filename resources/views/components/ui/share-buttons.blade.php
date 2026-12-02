@props(['title'])

@php
    // Pas de JS (audit attractivité, 02/12/2026) : simples liens
    // wa.me/facebook.com/sharer/mailto, fonctionnels même sans JavaScript.
    $url = request()->url();
    $text = $title.' — '.$url;
@endphp

<div {{ $attributes->merge(['class' => 'flex items-center gap-2']) }}>
    <span class="text-sm font-medium text-ink-500">Partager</span>

    <a
        href="https://wa.me/?text={{ urlencode($text) }}"
        target="_blank"
        rel="noopener"
        class="flex h-9 w-9 items-center justify-center rounded-full bg-ink-100 text-ink-600 transition hover:bg-ink-200"
        aria-label="Partager sur WhatsApp"
    >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true">
            <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.39 1.26 4.82L2 22l5.4-1.42a9.9 9.9 0 0 0 4.64 1.18h.01c5.46 0 9.9-4.45 9.9-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2m0 1.67c2.2 0 4.26.86 5.82 2.42a8.18 8.18 0 0 1 2.41 5.82c0 4.54-3.7 8.24-8.25 8.24a8.2 8.2 0 0 1-4.19-1.15l-.3-.18-3.12.82.83-3.04-.2-.31a8.17 8.17 0 0 1-1.25-4.38c0-4.55 3.7-8.24 8.25-8.24m-4.52 4.7c-.17 0-.44.06-.67.31s-.88.86-.88 2.09.9 2.43 1.03 2.6 1.77 2.82 4.37 3.84c.6.26 1.07.41 1.44.52.6.19 1.15.16 1.58.1.48-.08 1.49-.61 1.7-1.19s.21-1.08.15-1.19-.24-.17-.5-.3-1.5-.74-1.74-.82-.4-.12-.58.12-.67.82-.82 1-.3.19-.56.06a7.2 7.2 0 0 1-2.1-1.3 7.9 7.9 0 0 1-1.45-1.8c-.15-.26 0-.4.12-.52s.24-.3.36-.44.17-.26.25-.43.04-.33-.02-.46-.57-1.4-.79-1.92-.42-.44-.58-.44z"/>
        </svg>
    </a>

    <a
        href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode($url) }}"
        target="_blank"
        rel="noopener"
        class="flex h-9 w-9 items-center justify-center rounded-full bg-ink-100 text-ink-600 transition hover:bg-ink-200"
        aria-label="Partager sur Facebook"
    >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-4 w-4" aria-hidden="true">
            <path d="M13.5 21v-7.8h2.6l.4-3h-3v-1.9c0-.87.24-1.46 1.5-1.46h1.6V4.14C16.33 4.1 15.4 4 14.3 4c-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21z"/>
        </svg>
    </a>

    <a
        href="mailto:?subject={{ urlencode($title) }}&body={{ urlencode($url) }}"
        class="flex h-9 w-9 items-center justify-center rounded-full bg-ink-100 text-ink-600 transition hover:bg-ink-200"
        aria-label="Partager par email"
    >
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4" aria-hidden="true">
            <path d="M3 6.75A2.25 2.25 0 0 1 5.25 4.5h13.5A2.25 2.25 0 0 1 21 6.75v10.5A2.25 2.25 0 0 1 18.75 19.5H5.25A2.25 2.25 0 0 1 3 17.25z"/>
            <path d="m3.5 7 8.5 6 8.5-6"/>
        </svg>
    </a>
</div>
