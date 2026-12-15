/**
 * Formats d'affichage de la plateforme (CDC §3.4 : FCFA sans décimales, dates en français, fuseau GMT).
 */

/** Les dates suivent la langue choisie pour le site. */
const locale = () => (typeof document !== 'undefined' && document.documentElement.lang.startsWith('en') ? 'en-GB' : 'fr-FR');

const fcfa = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 0 });

/** 250000 → « 250 000 FCFA » (espaces insécables remplacés par des espaces fines lisibles). */
export function formatFcfa(amount: number | null | undefined): string {
    if (amount === null || amount === undefined) return '—';
    return `${fcfa.format(Math.round(amount)).replace(/ | /g, ' ')} FCFA`;
}

export function formatNumber(n: number): string {
    return fcfa.format(n).replace(/ | /g, ' ');
}

export function formatDate(iso: string | null | undefined, opts: Intl.DateTimeFormatOptions = { dateStyle: 'long' }): string {
    if (!iso) return '—';
    return new Intl.DateTimeFormat(locale(), { timeZone: 'Africa/Ouagadougou', ...opts }).format(new Date(iso));
}

/** Heure GMT de référence (COH-04). */
export function formatTimeGmt(iso: string): string {
    return `${new Intl.DateTimeFormat(locale(), { timeZone: 'UTC', hour: '2-digit', minute: '2-digit' }).format(new Date(iso)).replace(':', locale() === 'fr-FR' ? ' h ' : ':')} GMT`;
}

/** Heure dans le fuseau du visiteur, pour l'afficher à côté de l'heure GMT. */
export function formatTimeLocal(iso: string): string {
    return new Intl.DateTimeFormat(locale(), { hour: '2-digit', minute: '2-digit', timeZoneName: 'short' }).format(new Date(iso));
}

export function whatsappLink(number: string, message: string): string {
    return `https://wa.me/${number.replace(/\D/g, '')}?text=${encodeURIComponent(message)}`;
}
