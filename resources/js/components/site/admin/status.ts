/** Classe de pastille selon le statut (messages, devis, articles). */
export function statusChip(status: string): string {
    switch (status) {
        case 'new':
        case 'draft':
            return 'c-info';
        case 'in_progress':
        case 'contacted':
        case 'meeting_planned':
            return 'c-warn';
        case 'quote_sent':
            return 'c-gold';
        case 'handled':
        case 'won':
        case 'published':
            return 'c-ok';
        case 'lost':
        case 'spam':
            return 'c-err';
        default:
            return 'c-mute';
    }
}

/** Libellé lisible d'un lien de pagination Laravel (sans v-html). */
export function pageLabel(label: string): string {
    if (label.includes('&laquo;') || /previous|précédent/i.test(label)) return '‹ Précédent';
    if (label.includes('&raquo;') || /next|suivant/i.test(label)) return 'Suivant ›';
    return label;
}
