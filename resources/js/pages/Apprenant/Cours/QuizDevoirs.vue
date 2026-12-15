<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';

/** Quiz et devoirs de l'apprenant : tentatives, notes, statuts (QZ-04, ASG-03). */
defineProps<{
    attempts: { ulid: string; lesson: string; course: string; percent: number | null; passed: boolean | null; submitted_at: string | null; url: string }[];
    submissions: { ulid: string; lesson: string; course: string; status_label: string; status_tone: string; score: number | null; passed: boolean | null; grading: string; submitted_at: string; url: string }[];
}>();
</script>

<template>
    <AppLayout space="apprenant" title="Quiz et devoirs" active="quiz">
        <div class="flex flex-col gap-6">
            <section class="card overflow-x-auto p-5">
                <h2 class="mb-3 text-[17px]">Mes tentatives de quiz</h2>
                <table class="tbl min-w-[600px]">
                    <thead><tr><th scope="col">Quiz</th><th scope="col">Date</th><th scope="col">Note</th><th scope="col">Résultat</th><th scope="col"><span class="sr-only">Ouvrir</span></th></tr></thead>
                    <tbody>
                        <tr v-if="!attempts.length"><td colspan="5" class="text-center muted">Aucune tentative pour le moment.</td></tr>
                        <tr v-for="a in attempts" :key="a.ulid">
                            <td><b>{{ a.lesson }}</b><br /><span class="text-[12px] muted">{{ a.course }}</span></td>
                            <td>{{ formatDate(a.submitted_at) }}</td>
                            <td>{{ a.percent === null ? '—' : `${a.percent} %` }}</td>
                            <td><span class="chip" :class="a.passed === null ? 'c-warn' : a.passed ? 'c-ok' : 'c-err'">{{ a.passed === null ? 'À corriger' : a.passed ? 'Réussi' : 'Échoué' }}</span></td>
                            <td class="text-right"><Link :href="a.url" class="btn btn-ghost btn-sm">Ouvrir</Link></td>
                        </tr>
                    </tbody>
                </table>
            </section>
            <section class="card overflow-x-auto p-5">
                <h2 class="mb-3 text-[17px]">Mes devoirs</h2>
                <table class="tbl min-w-[600px]">
                    <thead><tr><th scope="col">Devoir</th><th scope="col">Remis le</th><th scope="col">Statut</th><th scope="col">Note</th><th scope="col"><span class="sr-only">Ouvrir</span></th></tr></thead>
                    <tbody>
                        <tr v-if="!submissions.length"><td colspan="5" class="text-center muted">Aucun devoir remis.</td></tr>
                        <tr v-for="s in submissions" :key="s.ulid">
                            <td><b>{{ s.lesson }}</b><br /><span class="text-[12px] muted">{{ s.course }}</span></td>
                            <td>{{ formatDate(s.submitted_at) }}</td>
                            <td><span class="chip" :class="s.status_tone">{{ s.status_label }}</span></td>
                            <td>{{ s.score !== null ? `${s.score}/20` : s.passed === null ? '—' : s.passed ? 'Validé' : 'Non validé' }}</td>
                            <td class="text-right"><Link :href="s.url" class="btn btn-ghost btn-sm">Ouvrir</Link></td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </AppLayout>
</template>
