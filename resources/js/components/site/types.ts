/**
 * Types des données du site public (module Site) et des flux PublicFeeds
 * fournis par les modules Programmes et Offres. Les champs des flux sont
 * facultatifs : une section n'affiche que ce qu'elle reçoit.
 */

import type { CourseCard } from '@/components/cours/types';

export interface ProgrammeFeedItem {
    ulid?: string;
    title: string;
    slug?: string;
    badge?: string | null;
    color?: string | null;
    subtitle?: string | null;
    compliance?: string | null;
    url?: string | null;
    price_label?: string | null;
    next_cohort?: { starts_on: string; ends_on: string; slots_label?: string | null; status_label?: string | null; seats_left?: number | null } | null;
}

export interface CohortFeedItem {
    ulid?: string;
    title: string;
    badge?: string | null;
    cohort?: string | null;
    date: string;
    ends_on?: string | null;
    time_gmt?: string | null;
    slots_label?: string | null;
    status?: string | null;
    status_label?: string | null;
    url?: string | null;
    seats_left?: number | null;
}

export interface SectorFeedItem {
    ulid?: string;
    name: string;
    slug?: string;
    description?: string | null;
    icon?: string | null;
    url?: string | null;
    formulas_count?: number;
}

export interface FormulaFeedItem {
    ulid?: string;
    name: string;
    sector?: string | null;
    badge?: string | null;
    duration?: string | null;
    price_label?: string | null;
    included?: string[];
    url?: string | null;
}

export interface ServiceFeedItem {
    ulid?: string;
    title: string;
    slug?: string;
    type_label?: string | null;
    format?: string | null;
    price_label?: string | null;
    url?: string | null;
}

export interface Testimonial {
    id: string;
    name: string;
    role: string | null;
    organization: string | null;
    location: string | null;
    quote: string;
    rating: number;
}

export interface PostCard {
    id: string;
    title: string;
    slug: string;
    excerpt: string | null;
    category: { name: string; slug: string } | null;
    published_at: string | null;
    reading_minutes: number;
    is_featured: boolean;
}

export interface FaqItem {
    id: string;
    question: string;
    answer: string;
}

export interface KeyFigure {
    id: string;
    value: string;
    suffix: string | null;
    label: string;
}

export interface HomeProps {
    variant: string;
    preview: { label: string } | null;
    feeds: {
        programmes: ProgrammeFeedItem[];
        cohorts: CohortFeedItem[];
        sectors: SectorFeedItem[];
        formulas: FormulaFeedItem[];
        services: ServiceFeedItem[];
        courses: CourseCard[];
    };
    testimonials: Testimonial[];
    posts: PostCard[];
    faqs: FaqItem[];
    figures: KeyFigure[];
}

export interface Crumb {
    label: string;
    href?: string;
}

/** Lien vers une route nommée, ou repli si la route n'existe pas (module absent). */
export function routeOr(name: string, params?: Record<string, unknown>, fallback = '#'): string {
    return route().has(name) ? route(name, params as never) : fallback;
}
