/** Photos d'illustration (Pexels, licence gratuite) : voir public/images/photos/CREDITS.md. */
const url = (id: number) => `/images/photos/pexels-${id}.jpg`;

const rules: [RegExp, number][] = [
    [/professionnelle en formation/i, 1181352],
    [/témoignage/i, 5905754],
    [/cohésion|collaboratif/i, 3894375],
    [/souriante/i, 3894376],
    [/mobile|en ligne|numérique|digital/i, 1181352],
    [/formation en salle|salle de formation/i, 9034724],
    [/coaching|charte/i, 30688593],
    [/compta|gestion|finance/i, 8761729],
    [/couverture sanitaire|fondamentaux/i, 5452298],
    [/mutualiste|mutuelle|assurance/i, 38649010],
    [/attestation|certificat|diplôme/i, 8197499],
    [/pharmac|médicament/i, 4989190],
    [/santé|hôpital|soin/i, 5452298],
    [/atelier|équipe|team/i, 3869649],
];
const others = [9159069, 6684514, 5905457, 8761319, 8197509, 30677714];

/** Choisit une photo d'après le libellé ; à défaut, toujours la même pour un même libellé. */
export function photoFor(label: string): string {
    const match = rules.find(([re]) => re.test(label));
    if (match) return url(match[1]);
    const hash = [...label].reduce((h, c) => (h * 31 + c.charCodeAt(0)) >>> 0, 7);
    return url(others[hash % others.length]);
}
