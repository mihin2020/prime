export interface Zone {
    x: number;
    y: number;
    w: number;
    h: number;
}

export interface QuizQuestion {
    ulid: string;
    type: string;
    type_label: string;
    prompt: string;
    points: number;
    options: { key: string; text?: string; image?: string }[];
    extra: { choices?: string[]; segments?: string[]; image?: string; count?: number; min?: number; max?: number; step?: number; unit?: string; size?: number; tiles?: number[] };
}

export type Point = [number, number];
export type Answer = string | number | null | string[] | number[] | Point[] | Record<string, string>;

/** Réponse vide au démarrage d'une tentative. */
export function blankAnswer(q: QuizQuestion): Answer {
    switch (q.type) {
        case 'multiple':
        case 'pin':
        case 'image_marking':
        case 'graph':
            return [];
        case 'ordering':
            return q.options.map((o) => o.key);
        case 'fill_blank':
            return Array.from({ length: Math.max(0, (q.extra.segments?.length ?? 1) - 1) }, () => '');
        case 'matching':
        case 'image_answer':
            return {};
        case 'puzzle':
            return [...(q.extra.tiles ?? [])];
        case 'range':
            return null;
        default:
            return '';
    }
}

export function isAnswered(q: QuizQuestion, value: Answer): boolean {
    if (value === null || value === '') return false;
    if (q.type === 'ordering' || q.type === 'puzzle') return true;
    if (Array.isArray(value)) return value.some((v) => v !== '');
    if (typeof value === 'object') return Object.values(value).some((v) => v !== '');
    return true;
}
