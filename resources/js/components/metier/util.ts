/** Identifiant court et stable pour les clés de critères, sections et questions. */
export const uid = (prefix = 'k'): string => prefix + Math.random().toString(36).slice(2, 8);

export const fmt = (v: number | null | undefined, digits = 2): string => (v === null || v === undefined ? '—' : v.toLocaleString('fr-FR', { minimumFractionDigits: 0, maximumFractionDigits: digits }));
