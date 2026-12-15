import type { AuthUser } from '@/types';
import type { Component } from 'vue';
import {
    Award,
    Blocks,
    Bell,
    BookOpen,
    Briefcase,
    CalendarDays,
    ClipboardCheck,
    CreditCard,
    FileText,
    GraduationCap,
    LayoutGrid,
    Layers,
    Mail,
    Megaphone,
    MessageSquare,
    Repeat,
    LineChart,
    ScrollText,
    Settings,
    Shield,
    Sparkles,
    ShoppingCart,
    User,
    Users,
    Video, Languages } from 'lucide-vue-next';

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
            { key: 'quotes', label: 'Demandes de devis', route: 'admin.pages.quotes.index', icon: Briefcase, permission: 'cms.page.view' },
            { key: 'messages', label: 'Messages de contact', route: 'admin.pages.messages.index', icon: MessageSquare, permission: 'cms.page.view' },
            { key: 'crmquotes', label: 'Devis chiffrés', route: 'admin.crm.quotes.index', icon: FileText, permission: 'crm.lead.view' },
            { key: 'metier', label: 'Services métier', route: 'admin.metier.index', icon: ClipboardCheck },
        ],
    },
    {
        label: 'Formation',
        items: [
            { key: 'programmes', label: 'Programmes et cohortes', route: 'admin.programmes.index', icon: CalendarDays, permission: 'programmes.programme.view' },
            { key: 'courses', label: 'Cours en ligne', route: 'admin.courses.index', icon: BookOpen, permission: 'lms.course.view' },
            { key: 'live', label: 'Classes en direct', route: 'admin.live.index', icon: Video, permission: 'live.session.manage' },
            { key: 'certs', label: 'Certificats', route: 'admin.certificates.index', icon: Award, permission: 'certificates.certificate.view' },
        ],
    },
    {
        label: 'Personnes',
        items: [
            { key: 'users', label: 'Utilisateurs', route: 'admin.users.index', icon: Users, permission: 'core.user.view' },
            { key: 'instructors', label: 'Formateurs', route: 'admin.instructors.index', icon: GraduationCap, permission: 'core.user.view' },
            { key: 'roles', label: 'Rôles et permissions', route: 'admin.roles.index', icon: Shield, permission: 'core.role.manage' },
        ],
    },
    {
        label: 'Commerce',
        items: [
            { key: 'orders', label: 'Commandes et paiements', route: 'admin.orders.index', icon: CreditCard, permission: 'commerce.order.view' },
            { key: 'offers', label: 'Offres et formules', route: 'admin.offers.index', icon: Layers, permission: 'offers.offer.view' },
            { key: 'subscriptions', label: 'Abonnements', route: 'admin.subscriptions.index', icon: Repeat, permission: 'subscriptions.subscription.view' },
        ],
    },
    {
        label: 'Site et contenus',
        items: [
            { key: 'pages', label: 'Pages et contenus', route: 'admin.pages.index', icon: FileText, permission: 'cms.page.view' },
            { key: 'builder', label: 'Constructeur de pages', route: 'admin.builder.pages.index', icon: Blocks, permission: 'builder.page.view' },
            { key: 'announcements', label: 'Annonces', route: 'admin.announcements.index', icon: Megaphone, permission: 'notifications.announcement.manage' },
            { key: 'notifications', label: 'Notifications et e-mails', route: 'admin.notifications.index', icon: Mail, permission: 'notifications.template.manage' },
        ],
    },
    {
        label: 'Système',
        items: [
            { key: 'ai', label: 'Assistant IA', route: 'admin.ai.index', icon: Sparkles, permission: 'ia.settings.manage' },
            { key: 'modules', label: 'Modules', route: 'admin.modules.index', icon: Blocks, permission: 'core.module.manage' },
            { key: 'translations', label: 'Traductions', route: 'admin.translations.index', icon: Languages, permission: 'core.setting.manage' },
            { key: 'settings', label: 'Paramètres', route: 'admin.settings.index', icon: Settings, permission: 'core.setting.manage' },
            { key: 'audit', label: 'Journal d’audit', route: 'admin.audit.index', icon: ScrollText, permission: 'core.audit.view' },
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
        ],
    },
];

const organization: NavGroup[] = [
    {
        label: 'Mon organisation',
        items: [
            { key: 'dash', label: 'Tableau de bord', route: 'organisation.dashboard', icon: LayoutGrid },
            { key: 'members', label: 'Collaborateurs', route: 'organisation.members.index', icon: Users },
            { key: 'groups', label: 'Inscriptions de groupe', route: 'organisation.groups.index', icon: ShoppingCart },
            { key: 'impact', label: 'Indicateurs d’impact', route: 'organisation.impact', icon: LineChart },
            { key: 'metier', label: 'Mes prestations', route: 'organisation.metier.index', icon: ClipboardCheck },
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
            { key: 'mycourses', label: 'Mes cours en ligne', route: 'apprenant.courses.index', icon: BookOpen },
            { key: 'quiz', label: 'Quiz et devoirs', route: 'apprenant.quiz', icon: ClipboardCheck },
            { key: 'certs', label: 'Certificats', route: 'apprenant.certificates', icon: Award },
            { key: 'live', label: 'Séances en direct', route: 'apprenant.sessions', icon: Video },
        ],
    },
    {
        label: 'Mon compte',
        items: [
            { key: 'orders', label: 'Achats et factures', route: 'apprenant.orders', icon: ShoppingCart },
            { key: 'subscription', label: 'Mon abonnement', route: 'apprenant.subscription', icon: Repeat },
            { key: 'notifications', label: 'Notifications', route: 'apprenant.notifications', icon: Bell },
            { key: 'profile', label: 'Profil et sécurité', route: 'profile.edit', icon: User },
        ],
    },
];

export type Space = 'admin' | 'formateur' | 'organisation' | 'apprenant';

export function spaceLabel(space: Space): string {
    return { admin: 'Administration', formateur: 'Espace formateur', organisation: 'Espace organisation', apprenant: 'Espace apprenant' }[space];
}

export function navigationFor(space: Space, user: AuthUser | null, hiddenRoutes: string[] = []): NavGroup[] {
    const groups = { admin, formateur: instructor, organisation: organization, apprenant: student }[space];
    const isSuper = user?.roles.includes('super-admin') ?? false;

    return groups
        .map((g) => ({
            ...g,
            items: g.items.filter((i) => route().has(i.route) && !hiddenRoutes.includes(i.route) && (!i.permission || isSuper || (user?.permissions.includes(i.permission) ?? false))),
        }))
        .filter((g) => g.items.length > 0);
}
