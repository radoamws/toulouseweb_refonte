{{-- Bouton d'installation PWA (retour client 04/12/2026 : "je ne vois pas
le bouton installer pour le PWA en mobile"). Le manifest.json + service
worker (chantier du 26/11/2026) rendent le site installable, mais ne
suffisent pas seuls à faire apparaître un bouton visible partout (Chrome
Android n'affiche son icône d'installation native que dans la barre
d'adresse, et iOS Safari ne propose aucune installation automatique) — ce
bandeau capture l'évènement `beforeinstallprompt` (Android/desktop Chrome)
ou affiche des instructions manuelles (iOS, voir pwa-register.js). --}}
<div
    x-data="pwaInstallBanner"
    x-show="visible"
    x-cloak
    x-transition
    class="fixed inset-x-0 bottom-0 z-50 flex items-center justify-between gap-3 border-t border-ink-100 bg-white px-4 py-3 shadow-lg sm:inset-x-auto sm:bottom-4 sm:right-4 sm:max-w-sm sm:rounded-xl sm:border"
>
    <p class="text-sm text-ink-700" x-show="!ios">Installez ToulouseWeb sur votre appareil pour y accéder plus rapidement.</p>
    <p class="text-sm text-ink-700" x-show="ios" x-cloak>Pour installer ToulouseWeb&nbsp;: appuyez sur <strong>Partager</strong> puis <strong>Sur l'écran d'accueil</strong>.</p>
    <div class="flex shrink-0 items-center gap-2">
        <button type="button" x-show="!ios" x-cloak @click="install()" class="rounded-full bg-brand-600 px-3 py-1.5 text-sm font-semibold text-white hover:bg-brand-700">
            Installer
        </button>
        <button type="button" @click="dismiss()" class="rounded-full p-1.5 text-ink-400 hover:bg-ink-50" aria-label="Fermer">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M6.28 5.22a.75.75 0 00-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 101.06 1.06L10 11.06l3.72 3.72a.75.75 0 101.06-1.06L11.06 10l3.72-3.72a.75.75 0 00-1.06-1.06L10 8.94 6.28 5.22z" />
            </svg>
        </button>
    </div>
</div>
