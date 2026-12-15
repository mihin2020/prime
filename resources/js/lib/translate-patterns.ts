/** Textes composés (dates, compteurs, prix) que le dictionnaire ne peut pas lister un à un. */
type Lookup = (text: string) => string | undefined;

const MONTHS: Record<string, string> = {
    janvier: 'January', février: 'February', mars: 'March', avril: 'April', mai: 'May', juin: 'June',
    juillet: 'July', août: 'August', septembre: 'September', octobre: 'October', novembre: 'November', décembre: 'December',
    'janv.': 'Jan', 'févr.': 'Feb', 'avr.': 'Apr', 'juil.': 'Jul', 'sept.': 'Sep', 'oct.': 'Oct', 'nov.': 'Nov', 'déc.': 'Dec',
};
const DAYS: Record<string, string> = {
    lundi: 'Monday', mardi: 'Tuesday', mercredi: 'Wednesday', jeudi: 'Thursday', vendredi: 'Friday', samedi: 'Saturday', dimanche: 'Sunday',
    'lun.': 'Mon', 'mar.': 'Tue', 'mer.': 'Wed', 'jeu.': 'Thu', 'ven.': 'Fri', 'sam.': 'Sat', 'dim.': 'Sun',
};
const cap = (from: string, to: string) => (from[0] === from[0].toUpperCase() ? to[0].toUpperCase() + to.slice(1) : to);
const MONTH_RE = new RegExp(`(\\d{1,2}(?:er)?\\s+|^)(${Object.keys(MONTHS).join('|').replace(/\./g, '\\.')})(?=\\s+\\d{4}|$|[\\s,·)])`, 'gi');
const DAY_RE = new RegExp(`(^|[\\s,(])(${Object.keys(DAYS).join('|').replace(/\./g, '\\.')})(?=$|[\\s,.)])`, 'gi');

/** Dates, jours et heures écrits en français à l'intérieur d'une phrase. */
function dates(text: string): string {
    let out = text.replace(MONTH_RE, (_m, before: string, month: string) => before.replace('er', '') + MONTHS[month.toLowerCase()]);
    if (/GMT|\d{4}|\d{1,2} (January|February|March|April|May|June|July|August|September|October|November|December|Dec|Jan)|^\S+\. \d/.test(out)) {
        out = out.replace(DAY_RE, (_m, before: string, day: string) => before + cap(day, DAYS[day.toLowerCase()]));
        out = out.replace(/(\d{1,2}) h(?: (\d{2}))?(?!\w)/g, (_m, h: string, min?: string) => `${h}:${min ?? '00'}`).replace(/(Monday|Tuesday|Wednesday|Thursday|Friday|Saturday) et /g, '$1 and ');
    }
    return out;
}

const RULES: [RegExp, (m: RegExpMatchArray, t: Lookup) => string | undefined][] = [
    [/^Question (\d+) sur (\d+)$/, (m) => `Question ${m[1]} of ${m[2]}`],
    [/^(\d+) questions$/, (m) => `${m[1]} questions`],
    [/^Du (.+) au (.+)$/, (m) => `${dates(m[1])} – ${dates(m[2])}`],
    [/^(.+) \((\d+|sur devis)\)$/, (m, t) => (t(m[1]) ? `${t(m[1])} (${m[2] === 'sur devis' ? 'on quotation' : m[2]})` : undefined)],
    [/^Formule (.+) \(sur devis\)$/, (m, t) => `Package ${t(m[1]) ?? m[1]} (on quotation)`],
    [/^À partir de (.+?)( HT)?$/, (m) => `From ${m[1]}${m[2] ? ' excl. tax' : ''}`],
    [/^(\d+) formation\(s\) sur (\d+)$/, (m) => `${m[1]} of ${m[2]} course(s)`],
    [/^(\d+) questions? affichées?$/, (m) => `${m[1]} questions shown`],
    [/^Panier, (\d+) article\(s\)$/, (m) => `Cart, ${m[1]} item(s)`],
    [/^Étape (\d+) :?$/, (m) => `Step ${m[1]}:`],
    [/^Diapositive (\d+) : (.+)$/, (m, t) => `Slide ${m[1]}: ${t(m[2]) ?? m[2]}`],
    [/^Image à la une : (.+)$/, (m, t) => `Featured image: ${t(m[1]) ?? m[1]}`],
    [/^Illustration : (.+)$/, (m, t) => `Illustration: ${t(m[1]) ?? m[1]}`],
    [/^Indicatif : (.+)$/, (m) => `Dialling code: ${m[1]}`],
    [/^: (.+)$/, (m, t) => (t(m[1]) ? `: ${t(m[1])}` : undefined)],
    [/^© (\d{4}) (.+?)\. Tous droits réservés\.$/, (m) => `© ${m[1]} ${m[2]}. All rights reserved.`],
    [/^(Programmes certifiants) (\d{4})$/, (m) => `Certificate programmes ${m[2]}`],
    [/^(.+) ·$/, (m, t) => (t(m[1]) ? `${t(m[1])} ·` : undefined)],
];

export function translatePattern(text: string, lookup: Lookup): string | undefined {
    for (const [re, make] of RULES) {
        const m = text.match(re);
        const out = m ? make(m, lookup) : undefined;
        if (out !== undefined) return out;
    }
    const dated = dates(text);
    return dated !== text ? dated : undefined;
}
