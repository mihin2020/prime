export interface AuthUser {
    ulid: string;
    name: string;
    first_name: string | null;
    last_name: string | null;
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
    logo: string;
    logo_with_name: boolean;
    seo: { title: string | null; description: string | null };
    socials: Partial<Record<'facebook' | 'linkedin' | 'youtube' | 'instagram', string>>;
}

export interface SharedProps {
    auth: { user: AuthUser | null };
    locale: 'fr' | 'en';
    site: SiteInfo;
    flash: { success?: string | null; error?: string | null };
    modules: Record<string, boolean>;
    hiddenRoutes: string[];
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
