<script setup lang="ts">
import { formatDay } from '@/components/programmes/types';
import AppLayout from '@/layouts/AppLayout.vue';

/** Coaching (espace formateur) : programmes dont je suis le coach. */
interface Program {
    ulid: string;
    title: string;
    coachee: string | null;
    status: string;
    starts_on: string | null;
    planned: number;
    held: number;
    objectives: string | null;
    last_summary: string | null;
    last_on: string | null;
}
defineProps<{ programs: Program[] }>();
const statuses: Record<string, string> = { active: 'En cours', done: 'Terminé', paused: 'En pause', closed: 'Clôturé' };
</script>

<template>
    <AppLayout space="formateur" title="Coaching" active="coaching">
        <div class="flex flex-col gap-4">
            <p v-if="!programs.length" class="soft p-6 text-sm">Aucun programme de coaching ne vous est attribué pour le moment. L’équipe PRIME RISE vous désigne comme coach depuis l’administration.</p>
            <article v-for="p in programs" :key="p.ulid" class="card flex flex-col gap-3 p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <span><b class="block text-[16px]">{{ p.title }}</b><span v-if="p.coachee" class="text-sm muted">{{ p.coachee }}</span></span>
                    <span class="chip">{{ statuses[p.status] ?? p.status }}</span>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-sm muted">
                    <span v-if="p.starts_on">Début : {{ formatDay(p.starts_on, { day: 'numeric', month: 'long', year: 'numeric' }) }}</span>
                    <span>Séances : {{ p.held }} sur {{ p.planned }}</span>
                    <span class="bar w-40" role="progressbar" :aria-valuenow="Math.min(100, Math.round((p.held / Math.max(1, p.planned)) * 100))" aria-valuemin="0" aria-valuemax="100"><span :style="{ width: Math.min(100, Math.round((p.held / Math.max(1, p.planned)) * 100)) + '%' }" /></span>
                </div>
                <p v-if="p.objectives" class="m-0 text-sm"><b>Objectifs :</b> {{ p.objectives }}</p>
                <p v-if="p.last_summary" class="soft m-0 p-3 text-sm"><b>Dernière séance<template v-if="p.last_on"> ({{ formatDay(p.last_on, { day: 'numeric', month: 'short' }) }})</template> :</b> {{ p.last_summary }}</p>
            </article>
        </div>
    </AppLayout>
</template>
