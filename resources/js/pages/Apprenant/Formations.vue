<script setup lang="ts">
import { formatDay, formatSessionDay } from '@/components/programmes/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatTimeGmt } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { CalendarDays, Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Mes formations (maquette ApprenantFormations) : cohortes suivies et progression en séances. */
interface Formation {
    ulid: string;
    title: string;
    badge: string | null;
    color: string | null;
    cohort: string;
    status: string;
    status_label: string;
    phase: 'running' | 'upcoming' | 'done';
    starts_on: string;
    ends_on: string;
    slots_label: string;
    attended: number;
    held: number;
    total: number;
    rate: number;
    threshold: number;
    next_session: string | null;
    url: string;
}
const props = defineProps<{
    formations: Formation[];
    history: { ulid: string; title: string; enrolled_at: string | null; source_label: string; status_label: string; status_tone: string; access_until: string | null }[];
}>();

const tabs = [
    { key: 'running', label: 'En cours' },
    { key: 'upcoming', label: 'À venir' },
    { key: 'done', label: 'Terminées' },
] as const;
const counts = computed(() => Object.fromEntries(tabs.map((t) => [t.key, props.formations.filter((f) => f.phase === t.key).length])));
const tab = ref<(typeof tabs)[number]['key']>(counts.value.running ? 'running' : counts.value.upcoming ? 'upcoming' : 'running');
const list = computed(() => props.formations.filter((f) => f.phase === tab.value));
const pct = (f: Formation) => (f.total ? Math.round((f.attended / f.total) * 100) : 0);
const catalogue = route().has('programmes.index') ? route('programmes.index') : '#';
</script>

<template>
    <AppLayout space="apprenant" title="Mes formations" active="courses">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3.5">
                <nav class="tabs" aria-label="Filtrer">
                    <button v-for="t in tabs" :key="t.key" type="button" :class="{ on: tab === t.key }" :aria-pressed="tab === t.key" @click="tab = t.key">{{ t.label }} ({{ counts[t.key] }})</button>
                </nav>
                <Link :href="catalogue" class="btn btn-gold btn-sm"><Plus class="size-3.5" aria-hidden="true" /> Trouver une formation</Link>
            </div>

            <p v-if="!list.length" class="soft p-6 text-sm">Aucune formation dans cet onglet.</p>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(min(300px,100%),1fr))] gap-5">
                <article v-for="f in list" :key="f.ulid" class="card flex flex-col gap-3 p-3.5">
                    <div class="flex h-[130px] flex-col justify-between rounded-xl p-4 text-white" :style="{ background: f.color ?? '#6E5013' }">
                        <span class="chip self-start bg-white/15 text-white">En direct</span>
                        <b class="text-lg">{{ f.badge && f.badge !== 'UEMOA' ? `Certificat ${f.badge}` : 'Certificat' }}</b>
                    </div>
                    <b class="text-[14px] leading-[1.35]">Certificat « {{ f.title }} »</b>
                    <span class="text-xs muted">{{ f.cohort }} · {{ f.slots_label }}</span>
                    <div class="flex justify-between text-xs muted">
                        <span>{{ f.attended }} séance{{ f.attended > 1 ? 's' : '' }} suivie{{ f.attended > 1 ? 's' : '' }} sur {{ f.total }}</span><span>{{ pct(f) }} %</span>
                    </div>
                    <div class="bar" role="progressbar" :aria-valuenow="pct(f)" aria-valuemin="0" aria-valuemax="100" :aria-label="`Progression : ${pct(f)} %`"><span class="bg-gold!" :style="{ width: `${pct(f)}%` }" /></div>
                    <span v-if="f.held" class="text-xs muted">Présence : {{ String(f.rate).replace('.', ',') }} % (seuil du certificat : {{ f.threshold }} %)</span>
                    <span v-if="f.status === 'pending'" class="chip c-warn self-start">Inscription en attente de confirmation</span>
                    <div class="mt-auto flex flex-wrap items-center justify-between gap-2 text-xs muted">
                        <span class="flex items-center gap-1.5"><CalendarDays class="size-3.5" aria-hidden="true" />
                            <template v-if="f.next_session">Prochaine séance le {{ formatSessionDay(f.next_session, { day: 'numeric', month: 'short' }) }}, {{ formatTimeGmt(f.next_session) }}</template>
                            <template v-else>Du {{ formatDay(f.starts_on, { day: 'numeric', month: 'short' }) }} au {{ formatDay(f.ends_on, { day: 'numeric', month: 'short', year: 'numeric' }) }}</template>
                        </span>
                        <Link :href="route('apprenant.sessions')" class="btn btn-navy btn-sm">Ouvrir</Link>
                    </div>
                </article>
            </div>

            <section class="card flex flex-col gap-3 p-[22px]">
                <h2 class="text-[16px] font-semibold">Historique des inscriptions</h2>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[620px]">
                        <thead><tr><th scope="col" class="w-[40%]">Formation</th><th scope="col">Date</th><th scope="col">Source</th><th scope="col">Statut</th><th scope="col">Replays jusqu’au</th></tr></thead>
                        <tbody>
                            <tr v-if="!history.length"><td colspan="5" class="text-center muted">Aucune inscription pour le moment.</td></tr>
                            <tr v-for="h in history" :key="h.ulid">
                                <td>{{ h.title }}</td>
                                <td>{{ formatDate(h.enrolled_at, { dateStyle: 'medium' }) }}</td>
                                <td><span class="chip c-info">{{ h.source_label }}</span></td>
                                <td><span class="chip" :class="h.status_tone">{{ h.status_label }}</span></td>
                                <td>{{ h.access_until ? formatDay(h.access_until, { day: 'numeric', month: 'short', year: 'numeric' }) : 'Illimité' }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
