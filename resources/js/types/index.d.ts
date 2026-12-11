export interface AuthUser {
    ulid: string;
    name: string;
    email: string;
    initials: string;
    roles: string[];
    permissions: string[];
    home: string;
    email_verified: boolean;
}

export interface SiteInfo {
    name: string;
    tagline: string;
    motto: string;
    phone: string;
    whatsapp: string;
    email: string;
    address: string;
    cities: string[];
}

export interface SharedProps {
    auth: { user: AuthUser | null };
    site: SiteInfo;
    flash: { success?: string | null; error?: string | null };
    modules: Record<string, boolean>;
    cartCount: number;
    /** Jeton anti-spam des formulaires publics (module Site). */
    formGuard?: string;
    [key: string]: unknown;
}

export interface Paginated<T> {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    total: number;
    per_page: number;
}
