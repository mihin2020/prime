<script setup lang="ts">
import AttendanceSheet from '@/components/programmes/AttendanceSheet.vue';
import SessionTime from '@/components/programmes/SessionTime.vue';
import type { CohortDashboardData, ManagedSession } from '@/components/programmes/types';
import { formatDay, formatSessionDay } from '@/components/programmes/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatTimeGmt } from '@/lib/format';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, CalendarPlus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Fiche d'une de mes cohortes (COH-13) : calendrier, inscrits, feuille de présence. */
const props = defineProps<{ dashboard: CohortDashboardData; slotsShort: string }>();
const c = computed(() => props.dashboard.cohort);
const hasSeance = typeof window !== 'undefined' && new URLSearchParams(window.location.search).has('seance');
const tab = ref<'calendar' | 'enrollments' | 'attendance'>(hasSeance ? 'attendance' : 'calendar');
const selected = computed(() => props.dashboard.sessions.find((s) => s.ulid === props.dashboard.selected_session) ?? null);
const active = computed(() => props.dashboard.enrollments.filter((e) => e.status === 'active'));

function selectSession(ev: Event) {
    router.get(route('formateur.cohorts.show', c.value.ulid), { seance: (ev.target as HTMLSelectElement).value }, { preserveScroll: true, preserveState: true, only: ['dashboard'] });
}
function openAttendance(s: ManagedSession) {
    tab.value = 'attendance';
    router.get(route('formateur.cohorts.show', c.value.ulid), { seance: s.ulid }, { preserveScroll: true, preserveState: true, only: ['dashboard'] });
}
</script>

<template>
    <AppLayout space="formateur" :title="c.programme.title" active="cohorts">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link :href="route('formateur.cohorts.index')" class="inline-flex items-center gap-1.5 text-sm"><ArrowLeft class="size-4" aria-hidden="true" /> Mes cohortes</Link>
                <span class="chip" :class="c.status_tone">{{ c.status_label }}</span>
            </div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="kpi"><span class="text-[12px] muted">Cohorte</span><b class="text-lg!">{{ c.name }}</b></div>
                <div class="kpi"><span class="text-[12px] muted">Période</span><b class="text-lg!">{{ formatDay(c.starts_on, { day: 'numeric', month: 'short' }) }} – {{ formatDay(c.ends_on, { day: 'numeric', month: 'short' }) }}</b></div>
                <div class="kpi"><span class="text-[12px] muted">Rythme (GMT)</span><b class="text-lg!">{{ slotsShort }}</b></div>
                <div class="kpi"><span class="text-[12px] muted">Inscrits actifs</span><b>{{ active.length }}</b></div>
            </div>

            <nav class="tabs self-start" aria-label="Sections de la cohorte">
                <button type="button" :class="{ on: tab === 'calendar' }" :aria-pressed="tab === 'calendar'" @click="tab = 'calendar'">Calendrier ({{ dashboard.counted_sessions }})</button>
                <button type="button" :class="{ on: tab === 'enrollments' }" :aria-pressed="tab === 'enrollments'" @click="tab = 'enrollments'">Inscrits ({{ active.length }})</button>
                <button type="button" :class="{ on: tab === 'attendance' }" :aria-pressed="tab === 'attendance'" @click="tab = 'attendance'">Feuille de présence</button>
            </nav>

            <section v-if="tab === 'calendar'" class="card flex flex-col gap-4 p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold">Calendrier de la cohorte</h2>
                    <a :href="c.ics_url" class="btn btn-ghost btn-sm"><CalendarPlus class="size-3.5" aria-hidden="true" /> Ajouter à mon agenda (.ics)</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[640px]">
                        <thead><tr><th scope="col" class="w-16">N°</th><th scope="col">Date</th><th scope="col">Heure</th><th scope="col">Statut</th><th scope="col">Présents</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            <tr v-for="s in dashboard.sessions" :key="s.ulid">
                                <td>{{ s.number || '—' }}</td>
                                <td>{{ formatSessionDay(s.starts_at, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) }}<span v-if="s.title" class="block text-xs muted">{{ s.title }}</span></td>
                                <td><SessionTime :start="s.starts_at" :end="s.ends_at" /></td>
                                <td><span class="chip" :class="s.status_tone">{{ s.status_label }}</span></td>
                                <td>{{ s.present_count }}/{{ active.length }}</td>
                                <td class="text-right">
                                    <a v-if="s.meeting_url || c.meeting_url" :href="s.meeting_url ?? c.meeting_url ?? '#'" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Animer</a>
                                    <button type="button" class="btn btn-ghost btn-sm" @click="openAttendance(s)">Présence</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section v-if="tab === 'enrollments'" class="card flex flex-col gap-4 p-6">
                <h2 class="text-xl font-semibold">Inscrits</h2>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[600px]">
                        <thead><tr><th scope="col">Inscrit</th><th scope="col">Statut</th><th scope="col">Présence</th><th scope="col">Certificat</th></tr></thead>
                        <tbody>
                            <tr v-if="!dashboard.enrollments.length"><td colspan="4" class="text-center muted">Aucun inscrit pour le moment.</td></tr>
                            <tr v-for="e in dashboard.enrollments" :key="e.ulid">
                                <td><span class="flex items-center gap-2.5"><span class="av size-8 text-xs">{{ e.user.initials }}</span><span><b class="block font-medium">{{ e.user.name }}</b><span class="text-xs muted">{{ e.user.email }}</span></span></span></td>
                                <td><span class="chip" :class="e.status_tone">{{ e.status_label }}</span></td>
                                <td>{{ e.attended }}/{{ dashboard.counted_sessions }} · {{ String(e.rate).replace('.', ',') }} %</td>
                                <td><span class="chip" :class="e.eligible ? 'c-ok' : 'c-mute'">{{ e.eligible ? 'Éligible' : `Seuil ${c.rules.min_attendance_percent} %` }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section v-if="tab === 'attendance'" class="card flex flex-col gap-4 p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold">Feuille de présence</h2>
                    <select v-if="dashboard.sessions.length" class="select w-full sm:w-80" aria-label="Séance" :value="dashboard.selected_session ?? ''" @change="selectSession">
                        <option v-for="s in dashboard.sessions" :key="s.ulid" :value="s.ulid">Séance {{ s.number || '—' }} · {{ formatSessionDay(s.starts_at) }} · {{ formatTimeGmt(s.starts_at) }}</option>
                    </select>
                </div>
                <AttendanceSheet v-if="selected" :key="selected.ulid" :rows="dashboard.attendance" :action="route('formateur.cohorts.attendance', selected.ulid)" />
                <p v-else class="soft p-4 text-sm">Aucune séance générée.</p>
            </section>
        </div>
    </AppLayout>
</template>
