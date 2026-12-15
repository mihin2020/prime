<script setup lang="ts">
import SessionTime from '@/components/programmes/SessionTime.vue';
import { formatDay, formatSessionDay } from '@/components/programmes/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';
import { Film, Video } from 'lucide-vue-next';

/** Classes en direct (espace formateur) : séances des cohortes dont je suis formateur. */
interface Row {
    ulid: string;
    number: number;
    title: string | null;
    starts_at: string;
    ends_at: string;
    programme: string;
    cohort: string;
    cohort_ulid: string;
    meeting_url: string | null;
    recording_url: string | null;
    joinable: boolean;
}
defineProps<{ upcoming: Row[]; past: Row[] }>();
</script>

<template>
    <AppLayout space="formateur" title="Classes en direct" active="live">
        <div class="flex flex-col gap-6">
            <section class="card flex flex-col gap-3 p-6">
                <h2 class="text-lg font-semibold">Séances à venir</h2>
                <p v-if="!upcoming.length" class="text-sm muted">Aucune séance à venir. Les séances sont créées avec les cohortes, dans l’administration.</p>
                <div v-for="(s, i) in upcoming" :key="s.ulid" class="flex flex-wrap items-center gap-3 p-3.5" :class="i === 0 ? 'goldsoft' : 'soft'">
                    <b class="min-w-12 text-center text-xl leading-tight" :class="i === 0 ? 'text-gold-700' : 'text-navy'">{{ formatSessionDay(s.starts_at, { day: 'numeric' }) }}<br /><span class="text-[11px] font-medium uppercase">{{ formatSessionDay(s.starts_at, { month: 'short' }) }}</span></b>
                    <span class="min-w-0 flex-1 text-sm">
                        <b>{{ s.programme }} · séance {{ s.number }}<template v-if="s.title"> · {{ s.title }}</template></b><br />
                        <span class="text-xs muted">{{ s.cohort }} · <SessionTime :start="s.starts_at" :end="s.ends_at" /></span>
                    </span>
                    <a v-if="s.meeting_url" :href="s.meeting_url" target="_blank" rel="noopener" class="btn btn-sm" :class="s.joinable ? 'btn-navy' : 'btn-ghost'"><Video class="size-3.5" aria-hidden="true" /> Rejoindre</a>
                    <span v-else class="text-xs muted">Lien non défini</span>
                    <Link :href="route('formateur.cohorts.show', { cohort: s.cohort_ulid, seance: s.ulid })" class="btn btn-ghost btn-sm">Présence</Link>
                </div>
            </section>

            <section v-if="past.length" class="card flex flex-col gap-3 p-6">
                <h2 class="text-lg font-semibold">Séances passées</h2>
                <div v-for="s in past" :key="s.ulid" class="soft flex flex-wrap items-center gap-3 p-3.5">
                    <span class="min-w-0 flex-1 text-sm">
                        <b>{{ s.programme }} · séance {{ s.number }}</b><br />
                        <span class="text-xs muted">{{ s.cohort }} · {{ formatDay(s.starts_at.slice(0, 10), { day: 'numeric', month: 'long', year: 'numeric' }) }}</span>
                    </span>
                    <a v-if="s.recording_url" :href="s.recording_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><Film class="size-3.5" aria-hidden="true" /> Enregistrement</a>
                    <Link :href="route('formateur.cohorts.show', { cohort: s.cohort_ulid, seance: s.ulid })" class="btn btn-ghost btn-sm">Présence</Link>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
