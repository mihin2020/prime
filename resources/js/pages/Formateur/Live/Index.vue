<script setup lang="ts">
import SessionTime from '@/components/programmes/SessionTime.vue';
import { formatDay, formatSessionDay } from '@/components/programmes/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { Film, Video } from 'lucide-vue-next';

/** Classes en direct (espace formateur) : séances de mes cohortes et classes en direct de mes cours. */
interface Row {
    key: string;
    kind: 'cohort' | 'course';
    title: string;
    context: string;
    starts_at: string;
    ends_at: string;
    meeting_url: string | null;
    recording_url: string | null;
    joinable: boolean;
    attendees: number | null;
    manage_url: string;
    manage_label: string;
    tracked: boolean;
    pending: { id: number; name: string | null; minutes: number }[];
    candidates: { ulid: string; name: string }[];
}
defineProps<{ upcoming: Row[]; past: Row[] }>();

/** Rapproche un participant non reconnu d'un apprenant inscrit (ou l'ignore si `user` est vide). */
const resolve = (id: number, user: string | null) => router.put(route('formateur.live.resolve', id), { user }, { preserveScroll: true });
</script>

<template>
    <AppLayout space="formateur" title="Classes en direct" active="live">
        <div class="flex flex-col gap-6">
            <section class="card flex flex-col gap-3 p-6">
                <h2 class="text-lg font-semibold">Séances à venir</h2>
                <p v-if="!upcoming.length" class="text-sm muted">Aucune séance à venir. Ajoutez une « Classe en direct » dans le programme d’un cours, ou planifiez les séances d’une cohorte.</p>
                <div v-for="(s, i) in upcoming" :key="s.key" class="flex flex-wrap items-center gap-3 p-3.5" :class="i === 0 ? 'goldsoft' : 'soft'">
                    <b class="min-w-12 text-center text-xl leading-tight" :class="i === 0 ? 'text-gold-700' : 'text-navy'">{{ formatSessionDay(s.starts_at, { day: 'numeric' }) }}<br /><span class="text-[11px] font-medium uppercase">{{ formatSessionDay(s.starts_at, { month: 'short' }) }}</span></b>
                    <span class="min-w-0 flex-1 text-sm">
                        <b>{{ s.title }}</b><span v-if="s.tracked" class="chip c-ok ml-2">Présence automatique</span><br />
                        <span class="text-xs muted">{{ s.context }} · <SessionTime :start="s.starts_at" :end="s.ends_at" /></span>
                    </span>
                    <a v-if="s.meeting_url" :href="s.meeting_url" target="_blank" rel="noopener" class="btn btn-sm" :class="s.joinable ? 'btn-navy' : 'btn-ghost'"><Video class="size-3.5" aria-hidden="true" /> Rejoindre</a>
                    <span v-else class="text-xs muted">Lien non défini</span>
                    <Link :href="s.manage_url" class="btn btn-ghost btn-sm">{{ s.manage_label }}</Link>
                </div>
            </section>

            <section v-if="past.length" class="card flex flex-col gap-3 p-6">
                <h2 class="text-lg font-semibold">Séances passées</h2>
                <div v-for="s in past" :key="s.key" class="soft flex flex-wrap items-center gap-3 p-3.5">
                    <span class="min-w-0 flex-1 text-sm">
                        <b>{{ s.title }}</b><span v-if="s.tracked" class="chip c-ok ml-2">Présence automatique</span><br />
                        <span class="text-xs muted">{{ s.context }} · {{ formatDay(s.starts_at.slice(0, 10), { day: 'numeric', month: 'long', year: 'numeric' }) }}<template v-if="s.attendees !== null"> · {{ s.attendees }} apprenant(s) validé(s)</template></span>
                    </span>
                    <a v-if="s.recording_url" :href="s.recording_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><Film class="size-3.5" aria-hidden="true" /> Replay</a>
                    <span v-else-if="s.kind === 'course'" class="text-xs muted">Replay à ajouter</span>
                    <Link :href="s.manage_url" class="btn btn-ghost btn-sm">{{ s.manage_label }}</Link>
                    <div v-if="s.pending.length" class="goldsoft flex w-full flex-col gap-2 p-3 text-sm">
                        <b>{{ s.pending.length }} participant(s) non reconnu(s)</b>
                        <span class="muted">Ces personnes étaient dans la réunion avec un nom ou une adresse différents de leur compte. Associez-les à un apprenant pour valider sa leçon.</span>
                        <div v-for="p in s.pending" :key="p.id" class="flex flex-wrap items-center gap-2">
                            <span class="min-w-40 flex-1">{{ p.name }} <span class="muted">· {{ p.minutes }} min</span></span>
                            <select class="select max-w-xs" :aria-label="`Apprenant correspondant à ${p.name}`" @change="resolve(p.id, ($event.target as HTMLSelectElement).value || null)">
                                <option value="">Associer à…</option>
                                <option v-for="c in s.candidates" :key="c.ulid" :value="c.ulid">{{ c.name }}</option>
                            </select>
                            <button type="button" class="btn btn-ghost btn-sm" @click="resolve(p.id, null)">Ignorer</button>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
