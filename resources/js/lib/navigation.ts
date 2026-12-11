import type { AuthUser } from '@/types';
import type { Component } from 'vue';
import {
    Award,
    BookOpen,
    Briefcase,
    CalendarDays,
    ClipboardCheck,
    CreditCard,
    FileText,
    LayoutGrid,
    Layers,
    LineChart,
    MessageSquare,
    Settings,
    Shield,
    ShoppingCart,
    Tag,
    Target,
    User,
    Users,
    Video,
} from 'lucide-vue-next';

export interface NavItem {
    key: string;
    label: string;
    route: string;
    icon: Component;
    permission?: string;
}

export interface NavGroup {
    label: string;
    items: NavItem[];
}

/**
 * Menus latéraux par espace (maquette AppSidebar). Un élément dont la route
 * n'existe pas encore (module non livré ou désactivé) est masqué automatiquement.
 */
const admin: NavGroup[] = [
    {
        label: 'Pilotage',
        items: [
            { key: 'dash', label: 'Tableau de bord', route: 'admin.dashboard', icon: LayoutGrid },
            { key: 'crm', label: 'Prospects et devis', route: 'admin.crm.index', icon: Briefcase, permission: 'crm.lead.view' },
            { key: 'missions', label: 'Missions et diagnostics', route: 'admin.missions.index', icon: Target, permission: 'missions.mission.view' },
        ],
    },
    {
        label: 'Formation',
        items: [
            { key: 'programmes', label: 'Programmes et cohortes', route: 'admin.programmes.index', icon: CalendarDays, permission: 'programmes.programme.view' },
            { key: 'courses', label: 'Cours et packs', route: 'admin.courses.index', icon: BookOpen, permission: 'lms.course.view' },
            { key: 'users', label: 'Utilisateurs', route: 'admin.users.index', icon: Users, permission: 'core.user.view' },
            { key: 'certs', label: 'Certificats', route: 'admin.certificates.index', icon: Award, permission: 'certificates.certificate.view' },
        ],
    },
    {
        label: 'Commerce',
        items: [
            { key: 'orders', label: 'Commandes et paiements', route: 'admin.orders.index', icon: CreditCard, permission: 'commerce.order.view' },
            { key: 'offers', label: 'Offres et formules', route: 'admin.offers.index', icon: Layers, permission: 'offers.offer.view' },
            { key: 'coupons', label: 'Coupons', route: 'admin.coupons.index', icon: Tag, permission: 'commerce.coupon.view' },
        ],
    },
    {
        label: 'Site et contenus',
        items: [
            { key: 'pages', label: 'Pages et contenus', route: 'admin.pages.index', icon: FileText, permission: 'cms.page.view' },
            { key: 'tickets', label: 'Support', route: 'admin.tickets.index', icon: MessageSquare, permission: 'support.ticket.view' },
        ],
    },
    {
        label: 'Système',
        items: [
            { key: 'roles', label: 'Rôles et permissions', route: 'admin.roles.index', icon: Shield, permission: 'core.role.manage' },
            { key: 'modules', label: 'Modules', route: 'admin.modules.index', icon: LayoutGrid, permission: 'core.module.manage' },
            { key: 'settings', label: 'Paramètres', route: 'admin.settings.edit', icon: Settings, permission: 'core.setting.manage' },
        ],
    },
];

const instructor: NavGroup[] = [
    {
        label: 'Mon activité',
        items: [
            { key: 'dash', label: 'Tableau de bord', route: 'formateur.dashboard', icon: LayoutGrid },
            { key: 'cohorts', label: 'Mes cohortes', route: 'formateur.cohorts.index', icon: CalendarDays },
            { key: 'courses', label: 'Mes cours', route: 'formateur.courses.index', icon: BookOpen },
            { key: 'grading', label: 'Devoirs à corriger', route: 'formateur.grading.index', icon: FileText },
            { key: 'live', label: 'Classes en direct', route: 'formateur.live.index', icon: Video },
            { key: 'coaching', label: 'Coaching', route: 'formateur.coaching.index', icon: Target },
        ],
    },
];

const organization: NavGroup[] = [
    {
        label: 'Mon organisation',
        items: [
            { key: 'dash', label: 'Tableau de bord', route: 'organisation.dashboard', icon: LayoutGrid },
            { key: 'members', label: 'Collaborateurs', route: 'organisation.members.index', icon: Users },
            { key: 'mission', label: 'Mon accompagnement', route: 'organisation.mission', icon: Target },
            { key: 'impact', label: 'Indicateurs d’impact', route: 'organisation.impact', icon: LineChart },
            { key: 'billing', label: 'Devis et factures', route: 'organisation.billing', icon: FileText },
        ],
    },
];

const student: NavGroup[] = [
    {
        label: 'Apprendre',
        items: [
            { key: 'dash', label: 'Tableau de bord', route: 'apprenant.dashboard', icon: LayoutGrid },
            { key: 'courses', label: 'Mes formations', route: 'apprenant.formations', icon: BookOpen },
            { key: 'quiz', label: 'Quiz et devoirs', route: 'apprenant.quiz', icon: ClipboardCheck },
            { key: 'certs', label: 'Certificats', route: 'apprenant.certificates', icon: Award },
            { key: 'live', label: 'Séances en direct', route: 'apprenant.sessions', icon: Video },
        ],
    },
    {
        label: 'Mon compte',
        items: [
            { key: 'orders', label: 'Achats et factures', route: 'apprenant.orders', icon: ShoppingCart },
            { key: 'support', label: 'Support', route: 'apprenant.support', icon: MessageSquare },
            { key: 'profile', label: 'Profil et sécurité', route: 'profile.edit', icon: User },
        ],
    },
];

export type Space = 'admin' | 'formateur' | 'organisation' | 'apprenant';

export function spaceLabel(space: Space): string {
    return { admin: 'Administration', formateur: 'Espace formateur', organisation: 'Espace organisation', apprenant: 'Espace apprenant' }[space];
}

export function navigationFor(space: Space, user: AuthUser | null): NavGroup[] {
    const groups = { admin, formateur: instructor, organisation: organization, apprenant: student }[space];
    const isSuper = user?.roles.includes('super-admin') ?? false;

    return groups
        .map((g) => ({
            ...g,
            items: g.items.filter((i) => route().has(i.route) && (!i.permission || isSuper || (user?.permissions.includes(i.permission) ?? false))),
        }))
        .filter((g) => g.items.length > 0);
}
