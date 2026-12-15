import { DomText, norm } from './domText';
import { EN } from './en';
import { EN_CONTENT } from './en-content';
import { translatePattern } from './translate-patterns';

/**
 * Affichage en anglais : les textes à l'écran sont remplacés d'après le dictionnaire (complété par
 * l'écran « Traductions »). Les textes sans traduction sont notés pour cet écran.
 */
export const MISSING_KEY = 'i18n-missing';

export function startTranslation(custom: Record<string, string>) {
    if (!document.documentElement.lang.startsWith('en')) return;
    const dictionary: Record<string, string> = { ...EN, ...EN_CONTENT, ...custom };
    const missing = new Set<string>(JSON.parse(localStorage.getItem(MISSING_KEY) ?? '[]'));
    let saving: ReturnType<typeof setTimeout> | undefined;

    const lookup = (text: string): string | undefined => {
        if (Object.prototype.hasOwnProperty.call(dictionary, text)) return dictionary[text];
        // « 12 leçons », « Titre : », « A · B », « Bonjour Awa » : on traduit la partie connue.
        const counted = text.match(/^([\d\s.,%+−-]+)\s+(.+)$/);
        if (counted && dictionary[counted[2]]) return `${counted[1]} ${dictionary[counted[2]]}`;
        const colon = text.match(/^(.+?)\s*:$/);
        if (colon && dictionary[colon[1]]) return `${dictionary[colon[1]]}:`;
        if (text.includes(' · ')) {
            const parts = text.split(' · ');
            const done = parts.map((p) => lookup(p) ?? p);
            if (done.some((p, i) => p !== parts[i])) return done.join(' · ');
        }
        const prefix = text.match(/^(Bonjour|Cohorte|Leçon|Chapitre|Version|Depuis|Jusqu’au) (.+)$/);
        if (prefix && dictionary[prefix[1]]) return `${dictionary[prefix[1]]} ${prefix[2]}`;
        return translatePattern(text, lookup);
    };

    const text = (source: string) => {
        const key = norm(source);
        const found = lookup(key);
        if (found === undefined && missing.size < 600 && key.length < 300 && /\p{L}{3}/u.test(key) && !/[@/]/.test(key) && !missing.has(key)) {
            missing.add(key);
            clearTimeout(saving);
            saving = setTimeout(() => localStorage.setItem(MISSING_KEY, JSON.stringify([...missing])), 800);
        }
        return found;
    };
    new DomText(document.body, { text }).start();
}
