import { ref } from 'vue';

/**
 * Consentement aux cookies (SV-COM-06, PRIV-02). Le choix est stocké 6 mois
 * dans le cookie `prime_consent`. Aucun traceur non essentiel ne doit être
 * chargé avant `hasConsent('analytics' | 'chat') === true` ; les scripts
 * concernés écoutent l'événement `prime:consent` pour démarrer.
 */
export type ConsentCategory = 'analytics' | 'chat';

export interface ConsentState {
    v: 1;
    analytics: boolean;
    chat: boolean;
    at: string;
}

const COOKIE = 'prime_consent';
const MAX_AGE = 60 * 60 * 24 * 182;

export const consentPanelOpen = ref(false);

export function readConsent(): ConsentState | null {
    if (typeof document === 'undefined') return null;
    const raw = document.cookie.split('; ').find((c) => c.startsWith(`${COOKIE}=`));
    if (!raw) return null;
    try {
        const parsed = JSON.parse(decodeURIComponent(raw.slice(COOKIE.length + 1)));
        return parsed && parsed.v === 1 ? (parsed as ConsentState) : null;
    } catch {
        return null;
    }
}

export function saveConsent(choice: { analytics: boolean; chat: boolean }): ConsentState {
    const state: ConsentState = { v: 1, analytics: choice.analytics, chat: choice.chat, at: new Date().toISOString() };
    const secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `${COOKIE}=${encodeURIComponent(JSON.stringify(state))}; Max-Age=${MAX_AGE}; Path=/; SameSite=Lax${secure}`;
    window.dispatchEvent(new CustomEvent('prime:consent', { detail: state }));
    return state;
}

export function hasConsent(category: ConsentCategory): boolean {
    return readConsent()?.[category] === true;
}

/** Rouvre le panneau de réglage (lien « Gérer mes cookies »). */
export function openConsentPanel(): void {
    consentPanelOpen.value = true;
}
