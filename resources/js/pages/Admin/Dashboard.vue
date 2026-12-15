<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa, formatNumber } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, ArrowUpRight, BookOpen, CalendarDays, CheckCircle2, CreditCard, FileText, Globe, GraduationCap, Plus, ShoppingCart, TrendingDown, TrendingUp, Users, Video } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Kpi {
    key: string;
    label: string;
    kind: 'number' | 'money';
    value: number;
    sub: string;
    delta: number | null;
    deltaLabel: string | null;
    href: string | null;
}
interface Point {
    label: string;
    value: number;
}

const props = defineProps<{
    hello: { name: string; today: string };
    todo: { key: string; label: string; count: number; href: string; tone: string }[];
    kpis: Kpi[];
    extraKpis?: { label: string; value: number | string; hint?: string }[];
    signups: Point[];
    revenue: Point[];
    cohorts: { name: string; status: string; capacity: number; enrolled: number; starts_on: string | null; ends_on: string | null }[];
    sessions: { title: string; cohort: string; starts_at: string }[];
    orders: { reference: string; status: string; total: number; customer: string; at: string }[];
    members: { name: string; initials: string; at: string | null; role: string | null }[];
}>();

// ---- En-tête : salutation et raccourcis ----
const today = computed(() => formatDate(props.hello.today, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }));
const shortcuts = computed(() =>
    [
        { label: 'Nouveau programme', route: 'admin.programmes.create', icon: CalendarDays },
        { label: 'Nouveau cours', route: 'formateur.courses.create', icon: BookOpen },
        { label: 'Nouvel article', route: 'admin.pages.posts.create', icon: FileText },
    ].filter((s) => route().has(s.route)),
);

// ---- Chiffres clés ----
const icons: Record<string, unknown> = { learners: Users, revenue: CreditCard, orders: ShoppingCart, enrolled: GraduationCap };
const value = (k: Kpi) => (k.kind === 'money' ? formatFcfa(k.value) : formatNumber(k.value));

// ---- Graphique : inscriptions par semaine ou chiffre d'affaires par mois ----
const tab = ref<'signups' | 'revenue'>('signups');
const W = 640;
const H = 230;
const PAD = { l: 44, r: 8, t: 14, b: 26 };
const series = computed(() => (tab.value === 'signups' ? props.signups : props.revenue));
const money = computed(() => tab.value === 'revenue');
const niceMax = computed(() => {
    const max = Math.max(1, ...series.value.map((d) => d.value));
    const mag = 10 ** Math.floor(Math.log10(max));
    return Math.ceil(max / mag / 2) * mag * 2 || 1;
});
const compact = (n: number) => (money.value ? (n >= 1_000_000 ? `${+(n / 1_000_000).toFixed(1)} M` : n >= 1000 ? `${Math.round(n / 1000)} k` : String(n)) : String(n));
const grid = computed(() => [0, 1, 2, 3, 4].map((i) => ({ y: PAD.t + ((H - PAD.t - PAD.b) * (4 - i)) / 4, label: compact(Math.round((niceMax.value * i) / 4)) })));
const bars = computed(() => {
    const n = series.value.length || 1;
    const slot = (W - PAD.l - PAD.r) / n;
    return series.value.map((d, i) => {
        const h = Math.round((d.value / niceMax.value) * (H - PAD.t - PAD.b));
        return { ...d, x: PAD.l + i * slot + slot * 0.2, w: slot * 0.6, y: H - PAD.b - h, h, cx: PAD.l + i * slot + slot / 2 };
    });
});
const total = computed(() => series.value.reduce((s, d) => s + d.value, 0));
const chartSummary = computed(() => `${tab.value === 'signups' ? 'Inscriptions sur 8 semaines' : 'Chiffre d’affaires sur 6 mois'} : ${money.value ? formatFcfa(total.value) : formatNumber(total.value)} au total`);

// ---- Cohortes, séances, commandes ----
const cohortStatus: Record<string, { label: string; tone: string }> = {
    open: { label: 'Inscriptions ouvertes', tone: 'c-ok' },
    full: { label: 'Complète', tone: 'c-warn' },
    running: { label: 'En cours', tone: 'c-info' },
};
const fill = (c: { capacity: number; enrolled: number }) => (c.capacity > 0 ? Math.min(100, Math.round((c.enrolled / c.capacity) * 100)) : 0);
const orderStatus: Record<string, { label: string; tone: string }> = {
    pending: { label: 'En attente', tone: 'c-mute' },
    awaiting_proof: { label: 'Preuve à valider', tone: 'c-warn' },
    paid: { label: 'Payée', tone: 'c-ok' },
    partially_paid: { label: 'Partielle', tone: 'c-info' },
    failed: { label: 'Échec', tone: 'c-err' },
    cancelled: { label: 'Annulée', tone: 'c-mute' },
    refunded: { label: 'Remboursée', tone: 'c-mute' },
    partially_refunded: { label: 'Remb. partiel', tone: 'c-mute' },
};
const day = (iso: string) => formatDate(iso, { day: 'numeric' });
const month = (iso: string) => formatDate(iso, { month: 'short' }).replace('.', '');
const time = (iso: string) => formatDate(iso, { hour: '2-digit', minute: '2-digit' });
const roleLabel: Record<string, string> = { student: 'Apprenant', instructor: 'Formateur', organization: 'Organisation', staff: 'Équipe', 'super-admin': 'Administrateur' };
</script>

<template>
    <AppLayout space="admin" title="Tableau de bord" active="dash">
        <div class="mx-auto flex max-w-[1240px] flex-col gap-6">
            <!-- Bandeau d'accueil -->
            <section class="relative overflow-hidden rounded-[20px] bg-navy-900 px-6 py-6 text-white sm:px-8 sm:py-7" aria-label="Accueil">
                <span class="pointer-events-none absolute -right-16 -top-24 size-72 rounded-full bg-gold/15" aria-hidden="true"></span>
                <span class="pointer-events-none absolute -bottom-28 right-24 size-60 rounded-full bg-white/5" aria-hidden="true"></span>
                <div class="relative flex flex-wrap items-end justify-between gap-5">
                    <div>
                        <p class="m-0 text-sm text-[#9fb3d1] first-letter:uppercase">{{ today }}</p>
                        <h2 class="m-0 mt-1 text-[26px] font-semibold leading-tight !text-white">Bonjour {{ hello.name }}</h2>
                        <p class="m-0 mt-1 text-sm text-[#c9d5e6]">Voici l’état de la plateforme aujourd’hui.</p>
                    </div>
                    <div v-if="shortcuts.length" class="flex flex-wrap gap-2.5">
                        <Link v-for="(s, i) in shortcuts" :key="s.route" :href="route(s.route)" class="btn btn-sm" :class="i === 0 ? 'btn-gold' : 'border border-white/25 bg-white/10 text-white hover:bg-white/20'">
                            <Plus v-if="i === 0" class="size-4" aria-hidden="true" /><component :is="s.icon" v-else class="size-4" aria-hidden="true" /> {{ s.label }}
                        </Link>
                        <Link :href="route('home')" class="btn btn-sm border border-white/25 bg-white/10 text-white hover:bg-white/20" target="_blank"><Globe class="size-4" aria-hidden="true" /> Voir le site</Link>
                    </div>
                </div>
            </section>

            <!-- À traiter -->
            <section aria-label="À traiter">
                <div v-if="todo.length" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    <Link v-for="t in todo" :key="t.key" :href="t.href" class="group flex items-center gap-4 rounded-card border bg-white p-4 no-underline transition hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(6,30,58,.08)]" :class="t.tone === 'warn' ? 'border-[#f3d3a6]' : 'border-line'">
                        <span class="flex size-12 flex-none items-center justify-center rounded-xl text-[20px] font-bold" :class="t.tone === 'warn' ? 'bg-warn-bg text-warn' : 'bg-info-bg text-info'">{{ t.count }}</span>
                        <span class="min-w-0 flex-1 text-sm font-medium leading-snug text-ink">{{ t.label }}</span>
                        <ArrowRight class="size-4 flex-none text-muted transition group-hover:translate-x-0.5 group-hover:text-navy" aria-hidden="true" />
                    </Link>
                </div>
                <p v-else class="m-0 flex items-center gap-2.5 rounded-card border border-line bg-white px-5 py-3.5 text-sm text-muted"><CheckCircle2 class="size-5 text-ok" aria-hidden="true" /> Rien à traiter pour l’instant : devis, messages et paiements sont à jour.</p>
            </section>

            <!-- Chiffres clés -->
            <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Chiffres clés">
                <component :is="k.href ? Link : 'div'" v-for="k in kpis" :key="k.key" :href="k.href ?? undefined" class="kpi group relative gap-0 no-underline transition" :class="k.href ? 'hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(6,30,58,.08)]' : ''">
                    <span class="flex items-center justify-between">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-navy-50 text-navy"><component :is="icons[k.key] ?? Users" class="size-5" aria-hidden="true" /></span>
                        <ArrowUpRight v-if="k.href" class="size-4 text-muted opacity-0 transition group-hover:opacity-100" aria-hidden="true" />
                    </span>
                    <span class="mt-4 text-[13px] text-muted">{{ k.label }}</span>
                    <b class="mt-0.5 text-[28px] leading-tight tracking-tight">{{ value(k) }}</b>
                    <span class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[12px] text-muted">
                        <span v-if="k.delta !== null" class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-semibold" :class="k.delta >= 0 ? 'bg-ok-bg text-ok' : 'bg-err-bg text-err'">
                            <component :is="k.delta >= 0 ? TrendingUp : TrendingDown" class="size-3.5" aria-hidden="true" />{{ k.delta > 0 ? '+' : '' }}{{ k.delta }} %
                        </span>
                        <span>{{ k.delta !== null && k.deltaLabel ? k.deltaLabel : k.sub }}</span>
                    </span>
                    <span v-if="k.delta !== null" class="mt-0.5 text-[12px] text-muted">{{ k.sub }}</span>
                </component>
                <div v-for="e in extraKpis ?? []" :key="e.label" class="kpi">
                    <span class="text-[13px] text-muted">{{ e.label }}</span>
                    <b>{{ typeof e.value === 'number' ? formatNumber(e.value) : e.value }}</b>
                    <span v-if="e.hint" class="text-[12px] text-muted">{{ e.hint }}</span>
                </div>
            </section>

            <!-- Graphique + séances -->
            <div class="grid gap-6 xl:grid-cols-3">
                <section class="card p-5 xl:col-span-2" aria-label="Évolution">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="m-0 text-[16px] font-semibold">{{ tab === 'signups' ? 'Nouveaux comptes par semaine' : 'Chiffre d’affaires par mois' }}</h2>
                            <p class="m-0 mt-0.5 text-[13px] text-muted">{{ tab === 'signups' ? '8 dernières semaines' : '6 derniers mois, montants encaissés' }} · total {{ money ? formatFcfa(total) : formatNumber(total) }}</p>
                        </div>
                        <div class="tabs !p-1" role="tablist" aria-label="Choisir le graphique">
                            <button type="button" role="tab" class="!px-3.5 !py-1.5 text-[13px]" :class="{ on: tab === 'signups' }" :aria-selected="tab === 'signups'" @click="tab = 'signups'">Inscriptions</button>
                            <button v-if="revenue.length" type="button" role="tab" class="!px-3.5 !py-1.5 text-[13px]" :class="{ on: tab === 'revenue' }" :aria-selected="tab === 'revenue'" @click="tab = 'revenue'">Chiffre d’affaires</button>
                        </div>
                    </div>
                    <svg :viewBox="`0 0 ${W} ${H}`" class="h-auto w-full" role="img" :aria-label="chartSummary">
                        <g v-for="g in grid" :key="g.y">
                            <line :x1="PAD.l" :x2="W - PAD.r" :y1="g.y" :y2="g.y" stroke="#e2e8f0" stroke-dasharray="3 4" />
                            <text :x="PAD.l - 8" :y="g.y + 4" text-anchor="end" font-size="11" fill="#55627a">{{ g.label }}</text>
                        </g>
                        <g v-for="b in bars" :key="b.label">
                            <title>{{ b.label }} : {{ money ? formatFcfa(b.value) : formatNumber(b.value) }}</title>
                            <rect :x="b.x" :y="b.value ? b.y : H - PAD.b - 2" :width="b.w" :height="b.value ? b.h : 2" rx="4" :fill="b.value ? '#0a325d' : '#dce6f2'" />
                            <text v-if="b.value" :x="b.cx" :y="b.y - 6" text-anchor="middle" font-size="11" font-weight="600" fill="#13213a">{{ compact(b.value) }}</text>
                            <text :x="b.cx" :y="H - 8" text-anchor="middle" font-size="11" fill="#55627a">{{ b.label }}</text>
                        </g>
                    </svg>
                </section>

                <section class="card flex flex-col p-5" aria-label="Prochaines séances">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="m-0 text-[16px] font-semibold">Prochaines séances</h2>
                        <Link v-if="route().has('admin.live.index')" :href="route('admin.live.index')" class="text-[13px] font-medium">Tout voir</Link>
                    </div>
                    <p v-if="!sessions.length" class="m-0 flex flex-1 flex-col items-center justify-center gap-2 py-8 text-center text-sm text-muted"><Video class="size-7 text-navy-100" aria-hidden="true" /> Aucune séance planifiée.</p>
                    <ul v-else class="m-0 flex list-none flex-col gap-3 p-0">
                        <li v-for="(s, i) in sessions" :key="i" class="flex items-center gap-3.5">
                            <time :datetime="s.starts_at" class="flex size-12 flex-none flex-col items-center justify-center rounded-xl bg-navy-50 leading-none text-navy">
                                <b class="text-[17px]">{{ day(s.starts_at) }}</b><span class="mt-0.5 text-[10px] uppercase tracking-wide">{{ month(s.starts_at) }}</span>
                            </time>
                            <span class="min-w-0 flex-1">
                                <b class="block truncate text-sm">{{ s.title }}</b>
                                <span class="block truncate text-[12px] text-muted">{{ s.cohort }} · {{ time(s.starts_at) }}</span>
                            </span>
                        </li>
                    </ul>
                </section>
            </div>

            <!-- Cohortes + derniers inscrits -->
            <div class="grid gap-6 xl:grid-cols-3">
                <section class="card p-5 xl:col-span-2" aria-label="Cohortes en cours">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="m-0 text-[16px] font-semibold">Cohortes à suivre</h2>
                        <Link v-if="route().has('admin.programmes.index')" :href="route('admin.programmes.index')" class="text-[13px] font-medium">Programmes et cohortes</Link>
                    </div>
                    <p v-if="!cohorts.length" class="m-0 py-6 text-center text-sm text-muted">Aucune cohorte ouverte ou en cours.</p>
                    <ul v-else class="m-0 flex list-none flex-col gap-4 p-0">
                        <li v-for="c in cohorts" :key="c.name" class="flex flex-col gap-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="flex flex-wrap items-center gap-2.5">
                                    <b class="text-sm">{{ c.name }}</b>
                                    <span class="chip" :class="cohortStatus[c.status]?.tone ?? 'c-mute'">{{ cohortStatus[c.status]?.label ?? c.status }}</span>
                                </span>
                                <span class="text-[12px] text-muted">{{ c.starts_on ? formatDate(c.starts_on, { dateStyle: 'medium' }) : '' }}<template v-if="c.ends_on"> → {{ formatDate(c.ends_on, { dateStyle: 'medium' }) }}</template></span>
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-navy-50" role="progressbar" :aria-valuenow="fill(c)" aria-valuemin="0" aria-valuemax="100" :aria-label="`Remplissage de ${c.name}`"><div class="h-full rounded-full bg-gold" :style="{ width: fill(c) + '%' }"></div></div>
                                <span class="w-28 flex-none text-right text-[12px] font-medium text-ink">{{ c.enrolled }}<template v-if="c.capacity"> / {{ c.capacity }}</template> inscrit(s)</span>
                            </div>
                        </li>
                    </ul>
                </section>

                <section class="card p-5" aria-label="Derniers inscrits">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="m-0 text-[16px] font-semibold">Derniers inscrits</h2>
                        <Link v-if="route().has('admin.users.index')" :href="route('admin.users.index')" class="text-[13px] font-medium">Tout voir</Link>
                    </div>
                    <ul class="m-0 flex list-none flex-col gap-3 p-0">
                        <li v-for="(m, i) in members" :key="i" class="flex items-center gap-3">
                            <span class="av flex-none">{{ m.initials }}</span>
                            <span class="min-w-0 flex-1"><b class="block truncate text-sm">{{ m.name }}</b><span class="block text-[12px] text-muted">{{ roleLabel[m.role ?? ''] ?? 'Utilisateur' }} · {{ formatDate(m.at, { dateStyle: 'medium' }) }}</span></span>
                        </li>
                    </ul>
                </section>
            </div>

            <!-- Dernières commandes -->
            <section v-if="orders.length" class="card p-5" aria-label="Dernières commandes">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="m-0 text-[16px] font-semibold">Dernières commandes</h2>
                    <Link v-if="route().has('admin.orders.index')" :href="route('admin.orders.index')" class="text-[13px] font-medium">Commandes et paiements</Link>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl w-full text-sm">
                        <thead><tr><th scope="col">Référence</th><th scope="col">Client</th><th scope="col">Date</th><th scope="col" class="text-right">Montant</th><th scope="col">Statut</th></tr></thead>
                        <tbody>
                            <tr v-for="o in orders" :key="o.reference">
                                <td class="font-medium">{{ o.reference }}</td>
                                <td>{{ o.customer }}</td>
                                <td class="text-muted">{{ formatDate(o.at, { dateStyle: 'medium' }) }}</td>
                                <td class="text-right font-medium">{{ formatFcfa(o.total) }}</td>
                                <td><span class="chip" :class="orderStatus[o.status]?.tone ?? 'c-mute'">{{ orderStatus[o.status]?.label ?? o.status }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
