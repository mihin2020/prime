<script setup lang="ts">
import SessionTime from '@/components/programmes/SessionTime.vue';
import { formatDay, formatSessionDay } from '@/components/programmes/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';
import { CalendarDays, Users } from 'lucide-vue-next';

/** Mes cohortes (espace formateur, COH-13) : uniquement les programmes dont je suis formateur. */
defineProps<{
    cohorts: {
        ulid: string;
        name: string;
        programme: string;
        starts_on: string;
        ends_on: string;
        slots_label: string;
        seats_taken: number;
        sessions_count: number;
        status_label: string;
        status_tone: string;
    }[];
    nextSessions: { ulid: string; number: number; starts_at: string; programme: string; cohort: string; total: number | null; seats_taken: number | null }[];
}>();
</script>

<template>
    <AppLayout space="formateur" title="Mes cohortes" active="cohorts">
        <div class="flex flex-wrap items-start gap-6">
            <section class="flex min-w-0 flex-[2_1_520px] flex-col gap-4">
                <p v-if="!cohorts.length" class="soft p-6 text-sm">Aucune cohorte ne vous est encore attribuée. L’équipe PRIME RISE vous ajoute comme formateur d’un programme depuis l’administration.</p>
                <article v-for="c in cohorts" :key="c.ulid" class="card flex flex-col gap-3 p-5">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <span><b class="block text-[16px]">{{ c.programme }}</b><span class="text-sm muted">{{ c.name }}</span></span>
                        <span class="chip" :class="c.status_tone">{{ c.status_label }}</span>
                    </div>
                    <div class="flex flex-wrap gap-4 text-sm muted">
                        <span class="inline-flex items-center gap-1.5"><CalendarDays class="size-4" aria-hidden="true" /> {{ formatDay(c.starts_on, { day: 'numeric', month: 'short' }) }} – {{ formatDay(c.ends_on, { day: 'numeric', month: 'short', year: 'numeric' }) }} · {{ c.slots_label }}</span>
                        <span class="inline-flex items-center gap-1.5"><Users class="size-4" aria-hidden="true" /> {{ c.seats_taken }} inscrit(s) · {{ c.sessions_count }} séances</span>
                    </div>
                    <Link :href="route('formateur.cohorts.show', c.ulid)" class="btn btn-navy btn-sm self-start">Ouvrir la cohorte</Link>
                </article>
            </section>
            <section class="card flex flex-[1_1_320px] flex-col gap-3 p-6">
                <h2 class="text-lg font-semibold">Prochaines séances</h2>
                <p v-if="!nextSessions.length" class="text-sm muted">Aucune séance à venir.</p>
                <div v-for="(s, i) in nextSessions" :key="s.ulid" class="flex items-center gap-3 p-3.5" :class="i === 0 ? 'goldsoft' : 'soft'">
                    <b class="min-w-9 text-center text-xl leading-tight" :class="i === 0 ? 'text-gold-700' : 'text-navy'">{{ formatSessionDay(s.starts_at, { day: 'numeric' }) }}<br /><span class="text-[11px] font-medium uppercase">{{ formatSessionDay(s.starts_at, { month: 'short' }) }}</span></b>
                    <span class="flex-1 text-sm">
                        <b>{{ s.programme }} · séance {{ s.number }}/{{ s.total }}</b><br />
                        <span class="text-xs muted"><SessionTime :start="s.starts_at" /> · {{ s.seats_taken }} inscrit(s)</span>
                    </span>
                    <Link :href="route('formateur.cohorts.show', { cohort: s.cohort, seance: s.ulid })" class="btn btn-ghost btn-sm">Présence</Link>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
