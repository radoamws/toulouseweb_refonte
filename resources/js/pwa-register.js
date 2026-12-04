/**
 * Enregistrement du service worker PWA (voir public/sw.js et
 * TECHNICAL_DOCUMENTATION.md). Volontairement sans effet si non supporté
 * (vieux navigateur) : la navigation normale continue sans PWA.
 */
import Alpine from 'alpinejs';

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    });
}

/**
 * Bandeau "Installer l'application" (retour client 04/12/2026 : le
 * manifest + service worker rendent le site installable mais aucun bouton
 * n'était visible). Chrome Android/desktop déclenchent `beforeinstallprompt`
 * — on l'intercepte pour proposer notre propre bouton plutôt que de
 * compter sur l'icône native, peu visible. iOS Safari ne déclenche jamais
 * cet évènement (pas d'installation automatique) : instructions manuelles.
 */
const DISMISS_KEY = 'pwa-install-dismissed';
let deferredPrompt = null;

const isStandalone = () => window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
const isIos = () => /iphone|ipad|ipod/i.test(window.navigator.userAgent) && !window.MSStream;

Alpine.data('pwaInstallBanner', () => ({
    visible: false,
    ios: false,
    init() {
        if (isStandalone() || localStorage.getItem(DISMISS_KEY)) {
            return;
        }

        if (isIos()) {
            this.ios = true;
            this.visible = true;
            return;
        }

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredPrompt = event;
            this.visible = true;
        });

        window.addEventListener('appinstalled', () => {
            deferredPrompt = null;
            this.visible = false;
        });
    },
    async install() {
        if (!deferredPrompt) {
            return;
        }

        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        this.visible = false;
    },
    dismiss() {
        this.visible = false;
        localStorage.setItem(DISMISS_KEY, '1');
    },
}));
