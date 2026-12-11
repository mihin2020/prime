/** Types partagés des pages du module Offres. */

export interface ServiceCardData {
    ulid: string;
    title: string;
    slug: string;
    type: string;
    type_label: string;
    summary: string | null;
    format: string | null;
    deliverable: string | null;
    price_label: string;
    sector: string | null;
    sectors: string[];
    url: string | null;
}

export interface FormulaLine {
    slug: string;
    title: string;
    quantity: number;
    type_label: string;
    price_label: string;
    url: string | null;
}

export interface FormulaData {
    ulid: string;
    name: string;
    slug: string;
    audience: string | null;
    duration: string | null;
    description: string | null;
    badge: string | null;
    is_featured: boolean;
    pricing_mode: string;
    pricing_mode_label: string;
    is_quote: boolean;
    price_prefix: string;
    price_amount_label: string;
    price_label: string;
    show_details: boolean;
    included: FormulaLine[];
    options: FormulaLine[];
    installments: string[];
    conditions: string | null;
    sectors: string[];
}

export interface SimulatorItem {
    slug: string;
    title: string;
    price_label: string;
    is_quote: boolean;
}

export interface Option {
    value: string;
    label: string;
}

export interface Estimate {
    formula: string | null;
    mode: string | null;
    is_quote: boolean;
    lines: { key: string; label: string; detail: string; amount: number | null; kind: string }[];
    subtotal: number;
    discount: { label: string; percent: number; amount: number } | null;
    total: number;
    has_quote_items: boolean;
    participants: number;
    establishments: number;
}

/**
 * Lien « Demander un devis » vers le module Site (route `devis`), prérempli :
 * ?formula=<slug>&items[]=<slug>&participants=N. Renvoie null si la route n'existe pas.
 */
export function quoteUrl(params: { formula?: string | null; items?: string[]; participants?: number | null }): string | null {
    if (!route().has('devis')) return null;
    const q = new URLSearchParams();
    if (params.formula) q.append('formula', params.formula);
    for (const slug of params.items ?? []) q.append('items[]', slug);
    if (params.participants) q.append('participants', String(params.participants));
    const qs = q.toString();

    return route('devis') + (qs ? `?${qs}` : '');
}
