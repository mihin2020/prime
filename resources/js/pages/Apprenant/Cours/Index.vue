<script setup lang="ts">
import CourseCard from '@/components/cours/CourseCard.vue';
import type { CourseCard as Card } from '@/components/cours/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { Clock, Search } from 'lucide-vue-next';

/** Mes cours en ligne : en cours, terminés, liste de souhaits, historique (LMS-PLY-01, maquette ApprenantFormations). */
interface Row {
    ulid: string;
    title: string;
    progress: number;
    lessons_count: number;
    completed: boolean;
    completed_at: string | null;
    expires_at: string | null;
    usable: boolean;
    status: string;
    source_label: string;
    source_tone: string;
    enrolled_at: string;
    learn_url: string;
}
defineProps<{ tab: string; counts: Record<string, number>; items: Row[]; wishlist: Card[]; history: Row[] }>();
const tabs = [
    { key: 'en-cours', label: 'En cours' },
    { key: 'terminees', label: 'Terminés' },
    { key: 'souhaits', label: 'Liste de souhaits' },
];
const colors = ['#0A325D', '#1F4E5F', '#6E5013', '#0F4479'];
</script>

<template>
    <AppLayout space="apprenant" title="Mes cours en ligne" active="mycourses">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="tabs" aria-label="Filtrer">
                    <Link v-for="t in tabs" :key="t.key" :href="route('apprenant.courses.index', { onglet: t.key })" :class="{ on: tab === t.key }" :aria-current="tab === t.key ? 'page' : undefined" preserve-scroll>
                        {{ t.label }} ({{ counts[t.key] ?? 0 }})
                    </Link>
                </nav>
                <Link :href="route('cours.index')" class="btn btn-gold btn-sm"><Search class="size-3.5" aria-hidden="true" /> Trouver une formation</Link>
            </div>

            <template v-if="tab === 'souhaits'">
                <p v-if="!wishlist.length" class="card p-6 text-sm muted">Votre liste de souhaits est vide. Ajoutez des cours depuis le catalogue.</p>
                <div class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-5"><CourseCard v-for="c in wishlist" :key="c.ulid" :course="c" /></div>
            </template>
            <template v-else>
                <p v-if="!items.length" class="card p-6 text-sm muted">
                    {{ tab === 'terminees' ? 'Aucun cours terminé pour le moment.' : 'Vous ne suivez aucun cours en ligne pour le moment.' }}
                </p>
                <div class="grid grid-cols-[repeat(auto-fill,minmax(280px,1fr))] gap-5">
                    <article v-for="(c, i) in items" :key="c.ulid" class="card flex flex-col gap-3 p-4">
                        <div class="flex h-24 flex-col justify-end gap-1 rounded-xl p-3.5 text-white" :style="{ background: colors[i % colors.length] }">
                            <span class="chip self-start bg-white/15 text-white">En ligne</span>
                        </div>
                        <b class="text-sm leading-snug">{{ c.title }}</b>
                        <div class="flex justify-between text-[12px] muted"><span>{{ c.lessons_count }} leçon(s)</span><span>{{ c.progress }} %</span></div>
                        <div class="bar" role="progressbar" :aria-valuenow="c.progress" aria-valuemin="0" aria-valuemax="100" :aria-label="`Progression : ${c.title}`"><span :style="{ width: `${c.progress}%` }" /></div>
                        <div class="mt-auto flex items-center justify-between gap-2 text-[12px] muted">
                            <span class="flex items-center gap-1"><Clock class="size-3.5" aria-hidden="true" /> {{ c.expires_at ? `Accès jusqu’au ${formatDate(c.expires_at)}` : 'Accès illimité' }}</span>
                            <Link v-if="c.usable" :href="c.learn_url" class="btn btn-navy btn-sm">{{ c.completed ? 'Revoir' : c.progress ? 'Continuer' : 'Commencer' }}</Link>
                            <span v-else class="chip c-mute">Expiré</span>
                        </div>
                    </article>
                </div>
            </template>

            <section class="card overflow-x-auto p-5">
                <h2 class="mb-3 text-[17px]">Historique des inscriptions</h2>
                <table class="tbl min-w-[620px]">
                    <thead><tr><th scope="col">Formation</th><th scope="col">Date</th><th scope="col">Source</th><th scope="col">Accès jusqu’au</th><th scope="col">Statut</th></tr></thead>
                    <tbody>
                        <tr v-if="!history.length"><td colspan="5" class="text-center muted">Aucune inscription.</td></tr>
                        <tr v-for="h in history" :key="h.ulid">
                            <td>{{ h.title }}</td>
                            <td>{{ formatDate(h.enrolled_at) }}</td>
                            <td><span class="chip" :class="h.source_tone">{{ h.source_label }}</span></td>
                            <td>{{ h.expires_at ? formatDate(h.expires_at) : 'Illimité' }}</td>
                            <td>{{ h.status === 'active' ? (h.completed ? 'Terminé' : 'Actif') : 'Annulé' }}</td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </AppLayout>
</template>
