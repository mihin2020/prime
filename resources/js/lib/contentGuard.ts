import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Protection du contenu en mode apprenant : ni copie, ni clic droit, ni impression, page floutée quand
 * la fenêtre perd la main, filigrane au nom de l'apprenant. Un site web ne peut pas empêcher une capture
 * d'écran (touche du clavier, outil du système, téléphone) : le filigrane permet d'en identifier l'auteur.
 */
export function useContentGuard(active: () => boolean, owner: () => string | null) {
    const hidden = ref(false);
    const editable = (t: EventTarget | null) => t instanceof Element && !!t.closest('input, textarea, [contenteditable="true"]');

    const block = (e: Event) => {
        if (active() && !editable(e.target)) e.preventDefault();
    };
    // Les pièces d'un quiz restent déplaçables ; les images et les liens, non.
    const drag = (e: Event) => {
        if (active() && e.target instanceof Element && !e.target.closest('[draggable="true"]')) e.preventDefault();
    };
    const keys = (e: KeyboardEvent) => {
        if (!active()) return;
        const key = e.key.toLowerCase();
        if (key === 'printscreen') {
            navigator.clipboard?.writeText('').catch(() => {});
            flash();
            return;
        }
        if (!(e.ctrlKey || e.metaKey)) return;
        if (key === 'p' || key === 's' || key === 'u' || ((key === 'c' || key === 'x' || key === 'a') && !editable(e.target))) e.preventDefault();
    };
    const flash = () => {
        hidden.value = true;
        setTimeout(() => (hidden.value = !document.hasFocus()), 1500);
    };
    // Un clic dans le lecteur vidéo (cadre intégré) fait aussi perdre la main à la fenêtre : on l'ignore.
    const blur = () =>
        setTimeout(() => {
            if (active() && document.activeElement?.tagName !== 'IFRAME') hidden.value = true;
        }, 0);
    const focus = () => (hidden.value = false);
    const visibility = () => (hidden.value = active() && document.visibilityState === 'hidden');

    const listeners: [EventTarget, string, (e: any) => void][] = [
        [document, 'copy', block],
        [document, 'cut', block],
        [document, 'contextmenu', block],
        [document, 'dragstart', drag],
        [document, 'keydown', keys],
        [document, 'keyup', (e: KeyboardEvent) => e.key === 'PrintScreen' && keys(e)],
        [document, 'visibilitychange', visibility],
        [window, 'blur', blur],
        [window, 'focus', focus],
    ];
    onMounted(() => listeners.forEach(([target, name, fn]) => target.addEventListener(name, fn)));
    onBeforeUnmount(() => listeners.forEach(([target, name, fn]) => target.removeEventListener(name, fn)));

    const watermark = computed(() => {
        const name = owner();
        if (!active() || !name) return undefined;
        const text = name.replace(/[<>&"]/g, '');
        const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="420" height="220"><text x="210" y="110" transform="rotate(-24 210 110)" text-anchor="middle" font-family="sans-serif" font-size="14" fill="#0b1f3a">${text}</text></svg>`;
        return { backgroundImage: `url("data:image/svg+xml,${encodeURIComponent(svg)}")` };
    });

    return { hidden, watermark };
}
