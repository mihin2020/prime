/** Types partagés des écrans du module Cours. */

export interface Option {
    value: string;
    label: string;
}

export interface CourseCard {
    ulid: string;
    title: string;
    slug: string;
    subtitle: string | null;
    level: string;
    level_label: string;
    category: string | null;
    price: number;
    compare_at_price: number | null;
    price_label: string;
    is_free: boolean;
    rating: number | null;
    reviews_count: number;
    lessons_count: number;
    students_count: number;
    duration: string | null;
    visual_url: string | null;
    color: string;
    cohort_only: boolean;
    url: string;
}

export interface CurriculumLesson {
    ulid: string;
    number: number;
    title: string;
    type: string;
    type_label: string;
    duration: string | null;
    is_preview: boolean;
    is_required: boolean;
    state: 'open' | 'drip' | 'sequence' | 'locked';
    available_at: string | null;
    completed: boolean;
}

export interface CurriculumChapter {
    ulid: string;
    number: number;
    title: string;
    summary: string | null;
    lessons: CurriculumLesson[];
    done: number;
    minutes: number;
}

/** « 1 h 20 » à partir d'un nombre de minutes. */
export function minutesLabel(m: number): string {
    if (!m) return '';
    const h = Math.floor(m / 60);
    const r = m % 60;
    return h === 0 ? `${r} min` : r === 0 ? `${h} h` : `${h} h ${String(r).padStart(2, '0')}`;
}

export function fileSize(bytes: number | null | undefined): string {
    if (!bytes) return '';
    return bytes > 1048576 ? `${(bytes / 1048576).toFixed(1).replace('.', ',')} Mo` : `${Math.max(1, Math.round(bytes / 1024))} Ko`;
}

/** Lien vers une route d'un autre module, ou « # » si elle n'existe pas. */
export function routeOr(name: string, params?: unknown): string {
    return route().has(name) ? route(name, params as never) : '#';
}
