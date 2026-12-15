<script setup lang="ts">
import { fileSize } from '@/components/cours/types';
import QuizReview, { type PendingQuiz } from '@/components/quiz/QuizReview.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import type { Space } from '@/lib/navigation';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Download, Paperclip } from 'lucide-vue-next';

/** Devoirs à corriger (CDC §9.2, maquette FormateurCorrections). */
interface Sub {
    ulid: string;
    student: string;
    initials: string;
    submitted_at: string;
    status_label: string;
    status_tone: string;
    attempt: number;
}
const props = defineProps<{
    space: Space;
    quizAttempts: PendingQuiz[];
    tab: string;
    assignments: { ulid: string; label: string; count: number }[];
    current: { ulid: string; title: string; course: string; grading: string; pass_score: number; due_at: string | null; not_submitted: number } | null;
    counts: Record<string, number>;
    submissions: Sub[];
    selected: {
        ulid: string;
        student: string;
        content: string | null;
        files: { name: string; size: number; url: string }[];
        submitted_at: string;
        attempt: number;
        status: string;
        score: number | null;
        passed: boolean | null;
        feedback: string | null;
    } | null;
}>();

const go = (params: Record<string, string>) =>
    router.get(route('formateur.assignments.index'), { devoir: props.current?.ulid ?? '', statut: props.tab, ...params }, { preserveScroll: true });

const grade = useForm({ action: 'grade', score: props.selected?.score ?? (null as number | null), passed: props.selected?.passed ?? true, feedback: props.selected?.feedback ?? '' });
function send(action: 'grade' | 'resubmit') {
    if (!props.selected) return;
    grade.action = action;
    grade.put(route('formateur.assignments.grade', props.selected.ulid), { preserveScroll: true });
}
</script>

<template>
    <AppLayout :space="space" title="Devoirs à corriger" active="grading">
        <div class="flex flex-col gap-5">
            <QuizReview v-for="a in quizAttempts" :key="a.ulid" :attempt="a" />
            <p v-if="!assignments.length" class="card p-6 text-sm muted">Aucun devoir dans vos cours pour le moment.</p>
            <template v-else>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="sr-only" for="dv">Devoir</label>
                    <select id="dv" class="select max-w-[480px]" :value="current?.ulid" @change="go({ devoir: ($event.target as HTMLSelectElement).value, copie: '' })">
                        <option v-for="a in assignments" :key="a.ulid" :value="a.ulid">{{ a.label }} ({{ a.count }} remis)</option>
                    </select>
                    <nav class="tabs" aria-label="Statut">
                        <button type="button" :class="{ on: tab === 'a-corriger' }" @click="go({ statut: 'a-corriger', copie: '' })">À corriger ({{ counts['a-corriger'] }})</button>
                        <button type="button" :class="{ on: tab === 'corriges' }" @click="go({ statut: 'corriges', copie: '' })">Corrigés ({{ counts.corriges }})</button>
                        <span class="px-3 py-2 text-sm muted">Non remis ({{ current?.not_submitted ?? 0 }})</span>
                    </nav>
                </div>

                <div class="flex flex-wrap items-start gap-6">
                    <section class="card flex flex-[1_1_280px] flex-col overflow-hidden" aria-label="Copies">
                        <p v-if="!submissions.length" class="p-5 text-sm muted">Aucune copie dans cet onglet.</p>
                        <Link
                            v-for="s in submissions"
                            :key="s.ulid"
                            :href="route('formateur.assignments.index', { devoir: current?.ulid, statut: tab, copie: s.ulid })"
                            class="flex items-center gap-3 border-b border-line px-4 py-3 text-ink no-underline"
                            :class="{ 'bg-navy-50': selected?.ulid === s.ulid }"
                            preserve-scroll
                        >
                            <span class="av">{{ s.initials }}</span>
                            <span class="flex-1 text-sm"><b>{{ s.student }}</b><br /><span class="text-[12px] muted">Remis le {{ formatDate(s.submitted_at, { dateStyle: 'medium', timeStyle: 'short' }) }}<template v-if="s.attempt > 1"> · remise {{ s.attempt }}</template></span></span>
                            <span class="chip" :class="s.status_tone">{{ s.status_label }}</span>
                        </Link>
                    </section>

                    <div v-if="selected && current" :key="selected.ulid" class="flex min-w-0 flex-[2_1_520px] flex-col gap-4">
                        <section class="card flex flex-col gap-3 p-5">
                            <div class="flex flex-wrap justify-between gap-2"><span><b>Copie de {{ selected.student }}</b><br /><span class="text-[12px] muted">{{ current.course }} · {{ current.title }}</span></span><span class="text-[12px] muted">Remise n° {{ selected.attempt }}</span></div>
                            <p v-if="selected.content" class="soft p-4 text-sm whitespace-pre-line">{{ selected.content }}</p>
                            <div v-for="f in selected.files" :key="f.url" class="flex flex-wrap items-center gap-3 text-sm">
                                <Paperclip class="size-4 text-navy" aria-hidden="true" /><span class="flex-1"><b>{{ f.name }}</b> · {{ fileSize(f.size) }}</span>
                                <a :href="f.url" class="btn btn-ghost btn-sm"><Download class="size-3.5" aria-hidden="true" /> Télécharger</a>
                            </div>
                        </section>
                        <form class="card flex flex-col gap-4 p-5" @submit.prevent="send('grade')">
                            <h2 class="text-[17px]">Correction</h2>
                            <div v-if="current.grading === 'score'" class="field max-w-[200px]">
                                <label for="g-score">Note sur 20 (réussite à {{ current.pass_score }})</label>
                                <input id="g-score" v-model.number="grade.score" type="number" min="0" max="20" class="input" />
                                <span v-if="grade.errors.score" class="err-t">{{ grade.errors.score }}</span>
                            </div>
                            <fieldset v-else class="flex gap-4">
                                <legend class="lbl mb-1.5">Résultat</legend>
                                <label class="check"><input v-model="grade.passed" type="radio" :value="true" /> Réussi</label>
                                <label class="check"><input v-model="grade.passed" type="radio" :value="false" /> Non réussi</label>
                            </fieldset>
                            <div class="field"><label for="g-fb">Commentaire pour l’apprenant</label><textarea id="g-fb" v-model="grade.feedback" class="textarea min-h-28" maxlength="5000" /></div>
                            <div class="flex flex-wrap justify-between gap-2.5">
                                <button type="button" class="btn btn-ghost" :disabled="grade.processing" @click="send('resubmit')">Demander une nouvelle remise</button>
                                <button type="submit" class="btn btn-navy" :disabled="grade.processing">Publier la note</button>
                            </div>
                        </form>
                    </div>
                </div>
            </template>
        </div>
    </AppLayout>
</template>
