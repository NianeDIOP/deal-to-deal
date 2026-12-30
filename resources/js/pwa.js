import { reactive } from 'vue';

// Installation de DEAL TO DEAL comme application (PWA).
// Android / Chrome : le navigateur propose l'installation (événement beforeinstallprompt).
// iPhone : pas d'installation automatique, on explique « Partager › Sur l'écran d'accueil ».
const ua = typeof navigator !== 'undefined' ? navigator.userAgent : '';
export const pwa = reactive({
    deferred: null,
    installed: typeof window !== 'undefined'
        && (window.matchMedia?.('(display-mode: standalone)').matches || window.navigator.standalone === true),
    ios: /iphone|ipad|ipod/i.test(ua) && !/crios|fxios/i.test(ua),
    get available() {
        return !this.installed && (this.deferred !== null || this.ios);
    },
});

export async function installApp() {
    if (!pwa.deferred) return false;
    pwa.deferred.prompt();
    const { outcome } = await pwa.deferred.userChoice;
    pwa.deferred = null;
    if (outcome === 'accepted') pwa.installed = true;
    return outcome === 'accepted';
}

export function setupPwa() {
    if (typeof window === 'undefined') return;
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        pwa.deferred = event;
    });
    window.addEventListener('appinstalled', () => {
        pwa.installed = true;
        pwa.deferred = null;
    });
    // Le service worker n'est installé que sur le site en ligne (pas pendant le développement).
    if (import.meta.env.PROD && 'serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }
}

// Écran d'ouverture (voir app.blade.php) : il s'efface une fois le site affiché.
export function hideSplash() {
    const splash = document.getElementById('splash');
    if (!splash) return;
    const wait = Math.max(0, (window.__splashMin || 0) - (Date.now() - (window.__splashStart || 0)));
    setTimeout(() => {
        splash.classList.add('is-done');
        setTimeout(() => splash.remove(), 500);
    }, wait);
}
