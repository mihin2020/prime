<script setup lang="ts">
import SessionTime from '@/components/programmes/SessionTime.vue';
import type { CohortData, SessionData } from '@/components/programmes/types';
import { formatDay, formatSessionDay } from '@/components/programmes/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatTimeGmt } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Clock, User, Video } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Agenda public des cohortes et séances en direct (maquette Agenda, CDC §5.1). */
type AgendaCohort = CohortData & {
    programme: { ulid: string; title: string; slug: string; badge: string | null; instructors: string[] };
    url: string;
    sessions_count: number;
};
type AgendaEvent = SessionData & { cohort: string; programme: string; badge: string | null; url: string };

const props = defineProps<{ cohorts: AgendaCohort[]; events: AgendaEvent[] }>();

const programmeFilter = ref('');
const view = ref<'month' | 'list'>('month');
const programmes = computed(() => [...new Map(props.cohorts.map((c) => [c.programme.ulid, c.programme])).values()]);
const filteredCohorts = computed(() => props.cohorts.filter((c) => !programmeFilter.value || c.programme.ulid === programmeFilter.value));
const cohortIds = computed(() => new Set(filteredCohorts.value.map((c) => c.ulid)));
const filteredEvents = computed(() => props.events.filter((e) => cohortIds.value.has(e.cohort)));

// Mois affiché : celui de la première séance à venir, sinon le mois courant (en GMT).
const now = new Date();
const firstUpcoming = props.events.find((e) => Date.parse(e.ends_at) >= now.getTime());
const startRef = firstUpcoming ? new Date(firstUpcoming.starts_at) : now;
const month = ref({ y: startRef.getUTCFullYear(), m: startRef.getUTCMonth() });

const monthLabel = computed(() => {
    const label = new Intl.DateTimeFormat('fr-FR', { timeZone: 'UTC', month: 'long', year: 'numeric' }).format(Date.UTC(month.value.y, month.value.m, 1));
    return label.charAt(0).toUpperCase() + label.slice(1);
});

function shift(delta: number) {
    const d = new Date(Date.UTC(month.value.y, month.value.m + delta, 1));
    month.value = { y: d.getUTCFullYear(), m: d.getUTCMonth() };
}

const ymd = (d: Date) => d.toISOString().slice(0, 10);
const eventsByDay = computed(() => {
    const map = new Map<string, AgendaEvent[]>();
    for (const e of filteredEvents.value) {
        const key = e.starts_at.slice(0, 10);
        map.set(key, [...(map.get(key) ?? []), e]);
    }
    return map;
});

const weeks = computed(() => {
    const first = new Date(Date.UTC(month.value.y, month.value.m, 1));
    const offset = (first.getUTCDay() + 6) % 7; // lundi = 0
    const start = new Date(first.getTime() - offset * 86_400_000);
    const rows: { date: Date; inMonth: boolean; key: string }[][] = [];
    let cursor = start;
    do {
        const row = [];
        for (let i = 0; i < 7; i++) {
            row.push({ date: cursor, inMonth: cursor.getUTCMonth() === month.value.m, key: ymd(cursor) });
            cursor = new Date(cursor.getTime() + 86_400_000);
        }
        rows.push(row);
    } while (cursor.getUTCMonth() === month.value.m);
    return rows;
});

const monthEvents = computed(() => filteredEvents.value.filter((e) => {
    const d = new Date(e.starts_at);
    return d.getUTCFullYear() === month.value.y && d.getUTCMonth() === month.value.m;
}));

function shortName(e: AgendaEvent) {
    return e.badge && e.badge !== 'UEMOA' ? e.badge : e.programme.split(/[:(]/)[0].split(' ').slice(0, 3).join(' ');
}

function fillPct(c: AgendaCohort) {
    if (!c.capacity) return null;
    return Math.min(100, Math.round((c.seats_taken / c.capacity) * 100));
}
</script>

<template>
    <Head title="Agenda des sessions" />
    <PublicLayout active="agenda" whatsapp-message="Bonjour PRIME RISE ACADEMY, je souhaite m’inscrire à une prochaine session de l’agenda.">
        <section class="pagehead">
            <span aria-hidden="true" class="absolute -top-20 -right-15 size-80 rounded-full border-[44px] border-navy-100" />
            <span aria-hidden="true" class="absolute bottom-7 left-[6%] size-[18px] rotate-45 bg-gold" />
            <div class="wrap relative flex flex-wrap items-end justify-between gap-5 pt-16">
                <h1 class="pb-10 text-[31px] font-bold md:text-[42px]">Agenda des sessions</h1>
                <nav aria-label="Fil d’Ariane" class="flex gap-2 pb-10 text-sm">
                    <Link :href="route('home')" class="text-muted no-underline">Accueil</Link><span class="text-gold" aria-hidden="true">•</span><span class="font-medium text-navy">Agenda</span>
                </nav>
            </div>
        </section>

        <section class="sec">
            <div class="wrap flex flex-col gap-6">
                <div class="flex flex-wrap items-center justify-between gap-3.5">
                    <div class="flex items-center gap-2.5">
                        <button type="button" class="icon-btn" aria-label="Mois précédent" @click="shift(-1)"><ArrowLeft class="size-4" aria-hidden="true" /></button>
                        <b class="min-w-[180px] text-center text-[20px]" aria-live="polite">{{ monthLabel }}</b>
                        <button type="button" class="icon-btn" aria-label="Mois suivant" @click="shift(1)"><ArrowRight class="size-4" aria-hidden="true" /></button>
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <select v-model="programmeFilter" class="select min-h-10 w-full rounded-full sm:w-64" aria-label="Programme">
                            <option value="">Tous les programmes</option>
                            <option v-for="p in programmes" :key="p.ulid" :value="p.ulid">{{ p.title }}</option>
                        </select>
                        <div class="tabs p-1" role="group" aria-label="Affichage">
                            <button type="button" :class="{ on: view === 'month' }" :aria-pressed="view === 'month'" @click="view = 'month'">Mois</button>
                            <button type="button" :class="{ on: view === 'list' }" :aria-pressed="view === 'list'" @click="view = 'list'">Liste</button>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap gap-4 text-[12px]">
                    <span class="flex items-center gap-1.5"><span class="size-3 rounded-[3px] bg-gold-100" aria-hidden="true" /> Certificat en direct (Zoom)</span>
                    <span class="muted">Heures en GMT ; votre heure locale est indiquée dans la liste.</span>
                </div>

                <div v-if="view === 'month'" class="overflow-x-auto">
                    <table class="w-full min-w-[900px] border-separate border-spacing-0 overflow-clip rounded-card border border-line">
                        <thead>
                            <tr><th v-for="d in ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim']" :key="d" scope="col" class="w-[14.28%] border-b border-line p-2.5 text-xs font-semibold text-muted">{{ d }}</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, i) in weeks" :key="i">
                                <td v-for="day in row" :key="day.key" class="h-[92px] border-r border-b border-line p-2 align-top text-[12px] last:border-r-0" :class="{ 'text-muted': !day.inMonth }">
                                    {{ day.date.getUTCDate() }}
                                    <Link v-for="e in eventsByDay.get(day.key) ?? []" :key="e.ulid" :href="e.url" class="mt-1 block rounded-md bg-gold-100 px-1.5 py-[3px] text-[11px] font-medium text-gold-700 no-underline" :class="{ 'line-through opacity-70': e.status === 'cancelled' }">
                                        {{ shortName(e) }} · S{{ e.number }} · {{ formatTimeGmt(e.starts_at).replace(' 00', '') }}
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="flex flex-col gap-2.5">
                    <p v-if="!monthEvents.length" class="soft p-4 text-sm">Aucune séance ce mois-ci.</p>
                    <Link v-for="e in monthEvents" :key="e.ulid" :href="e.url" class="card flex flex-wrap items-center gap-4 px-5 py-3.5 text-ink no-underline">
                        <span class="min-w-14 text-center"><b class="block text-2xl leading-none text-navy">{{ formatSessionDay(e.starts_at, { day: 'numeric' }) }}</b><span class="text-xs uppercase muted">{{ formatSessionDay(e.starts_at, { month: 'short' }) }}</span></span>
                        <span class="min-w-[220px] flex-1"><b>{{ e.programme }}</b><br /><span class="text-[12px] muted">Séance {{ e.number }} · <SessionTime :start="e.starts_at" :end="e.ends_at" /></span></span>
                        <span v-if="e.status !== 'scheduled'" class="chip" :class="e.status_tone">{{ e.status_label }}</span>
                    </Link>
                </div>

                <h2 class="mt-4 text-2xl font-semibold">Prochaines cohortes</h2>
                <p v-if="!filteredCohorts.length" class="soft p-4 text-sm">Aucune cohorte programmée pour le moment.</p>
                <article v-for="(c, i) in filteredCohorts" :key="c.ulid" class="card flex flex-wrap items-center gap-6 p-6" :class="{ 'border-2 border-navy': i === 0 }">
                    <div class="min-w-[72px] text-center"><b class="block text-4xl leading-none text-navy">{{ formatDay(c.starts_on, { day: 'numeric' }) }}</b><span class="text-xs uppercase muted">{{ formatDay(c.starts_on, { month: 'short', year: 'numeric' }) }}</span></div>
                    <div class="flex min-w-[260px] flex-1 flex-col gap-1.5">
                        <span class="chip c-gold self-start">Certificat · démarrage de cohorte</span>
                        <h3 class="text-[17px] font-semibold">{{ c.programme.title }}</h3>
                        <span class="flex flex-wrap gap-4 text-sm muted">
                            <span class="inline-flex items-center gap-1.5"><Video class="size-3.5" aria-hidden="true" /> En direct sur Zoom, séances enregistrées</span>
                            <span class="inline-flex items-center gap-1.5"><Clock class="size-3.5" aria-hidden="true" /> {{ c.slots_label }}, jusqu’au {{ formatDay(c.ends_on, { day: 'numeric', month: 'long' }) }}</span>
                            <span v-if="c.programme.instructors.length" class="inline-flex items-center gap-1.5"><User class="size-3.5" aria-hidden="true" /> {{ c.programme.instructors.join(', ') }}</span>
                        </span>
                        <span v-if="c.slots[0]" class="text-[12px] muted">Première séance : <SessionTime :start="c.slots[0].sample_start_iso" :end="c.slots[0].sample_end_iso" /></span>
                    </div>
                    <div class="flex min-w-[220px] flex-col gap-2">
                        <span class="text-[12px] muted">{{ c.seats_taken }} inscrit{{ c.seats_taken > 1 ? 's' : '' }} · {{ c.capacity === null ? 'places illimitées' : `${c.seats_left} place${(c.seats_left ?? 0) > 1 ? 's' : ''} restante${(c.seats_left ?? 0) > 1 ? 's' : ''}` }}</span>
                        <div v-if="fillPct(c) !== null" class="bar" role="img" :aria-label="`Remplissage : ${fillPct(c)} %`"><span class="bg-gold!" :style="{ width: `${fillPct(c)}%` }" /></div>
                        <span class="chip self-start" :class="c.status_tone">{{ c.status_label }}</span>
                        <Link :href="c.url" class="btn btn-navy btn-sm">{{ c.purchasable ? 'S’inscrire à la cohorte' : 'Voir la cohorte' }}</Link>
                    </div>
                </article>
            </div>
        </section>
    </PublicLayout>
</template>
