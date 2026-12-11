/** Types partagés des pages du module Programmes certifiants et cohortes. */

export interface Slot {
    weekday: number;
    day_label: string;
    starts_at: string;
    ends_at: string;
    label: string;
    sample_start_iso: string;
    sample_end_iso: string;
}

export interface Installment {
    key: string;
    label: string;
    parts: number;
    amount: number | null;
    amount_label: string | null;
}

export interface CohortRules {
    min_attendance_percent: number;
    final_validation: string;
    final_validation_label: string;
}

export interface CohortData {
    ulid: string;
    name: string;
    starts_on: string;
    ends_on: string;
    status: string;
    status_label: string;
    status_tone: string;
    slots: Slot[];
    slots_label: string;
    slots_short: string;
    capacity: number | null;
    seats_taken: number;
    seats_left: number | null;
    price: number | null;
    price_label: string;
    installments: Installment[];
    enrollment_deadline: string | null;
    allow_late_enrollment: boolean;
    recording_access_label: string;
    rules: CohortRules;
    purchasable: boolean;
    block_reason: string | null;
    short_url: string;
    qr_png: string;
    qr_svg: string;
    ics_url: string;
}

export interface SessionData {
    ulid: string;
    number: number;
    title: string | null;
    starts_at: string;
    ends_at: string;
    original_starts_at: string | null;
    status: string;
    status_label: string;
    status_tone: string;
    ics_url: string;
}

export interface Instructor {
    name: string;
    initials: string;
    job_title: string | null;
}

export interface NextCohort {
    ulid: string;
    name: string;
    starts_on: string;
    ends_on: string;
    slots_label: string;
    status: string;
    status_label: string;
    seats_left: number | null;
}

export interface ProgrammeSummary {
    ulid: string;
    title: string;
    slug: string;
    badge: string | null;
    color: string | null;
    subtitle: string | null;
    sectors: string[];
    compliance: string | null;
    visual_url: string | null;
    url: string;
    next_cohort: NextCohort | null;
    price: number | null;
    price_label: string;
}

export interface AttendanceRow {
    user: string;
    name: string;
    email: string;
    initials: string;
    present: boolean;
    minutes: number | null;
    manual: boolean;
}

export interface EnrollmentRow {
    ulid: string;
    user: { ulid: string; name: string; email: string; initials: string };
    status: string;
    status_label: string;
    status_tone: string;
    source: string;
    source_label: string;
    enrolled_at: string | null;
    attended: number;
    rate: number;
    final_score: number | null;
    final_passed: boolean | null;
    eligible: boolean;
}

export interface ManagedSession extends SessionData {
    meeting_url: string | null;
    recording_url: string | null;
    present_count: number;
}

export interface CohortDashboardData {
    cohort: CohortData & {
        programme: { ulid: string; title: string; slug: string; price: number | null };
        meeting_url: string | null;
        short_code: string;
        own_price: number | null;
        installment_plans: string[];
        recording_access_months: number | null;
        min_attendance_percent: number;
        final_validation: string;
        final_min_score: number | null;
        excluded_dates: { date: string; reason: string | null }[];
    };
    sessions: ManagedSession[];
    enrollments: EnrollmentRow[];
    counted_sessions: number;
    selected_session: string | null;
    attendance: AttendanceRow[];
}

export interface Option {
    value: string;
    label: string;
}

/** « 2027-01-11 » → « lundi 11 janvier 2027 » (date civile, sans décalage de fuseau). */
export function formatDay(ymd: string, opts: Intl.DateTimeFormatOptions = { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }): string {
    return new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', ...opts }).format(new Date(`${ymd}T00:00:00Z`));
}

/** Date d'une séance en GMT : « lun. 11 janv. ». */
export function formatSessionDay(iso: string, opts: Intl.DateTimeFormatOptions = { weekday: 'short', day: 'numeric', month: 'short' }): string {
    return new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', ...opts }).format(new Date(iso));
}

/** Vrai si le fuseau du visiteur est décalé par rapport à GMT à cette date. */
export function differsFromGmt(iso: string): boolean {
    return new Date(iso).getTimezoneOffset() !== 0;
}
