<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { useForm } from '@inertiajs/vue3';

export interface PendingQuiz {
    ulid: string;
    student: string;
    lesson: string;
    course: string;
    submitted_at: string | null;
    questions: { ulid: string; prompt: string; points: number; answer: string; guide: string | null }[];
}

/** Réponses rédigées d'un quiz, à noter par le formateur. */
const props = defineProps<{ attempt: PendingQuiz }>();
const form = useForm({
    marks: Object.fromEntries(props.attempt.questions.map((q) => [q.ulid, { points: null as number | null, comment: '' }])),
});
const save = () => form.put(route('formateur.quiz.review', props.attempt.ulid), { preserveScroll: true });
</script>

<template>
    <form class="card flex flex-col gap-4 p-5" novalidate @submit.prevent="save">
        <div class="flex flex-wrap justify-between gap-2">
            <span><b>Quiz à corriger : {{ attempt.student }}</b><br /><span class="text-[12px] muted">{{ attempt.course }} · {{ attempt.lesson }}</span></span>
            <span class="text-[12px] muted">{{ formatDate(attempt.submitted_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</span>
        </div>
        <div v-for="q in attempt.questions" :key="q.ulid" class="flex flex-col gap-2 border-t border-line pt-4">
            <b class="text-sm">{{ q.prompt }}</b>
            <p class="soft p-3.5 text-sm whitespace-pre-line">{{ q.answer || 'Aucune réponse.' }}</p>
            <p v-if="q.guide" class="text-[12px] muted">Indications : {{ q.guide }}</p>
            <div class="grid gap-3 sm:grid-cols-[160px_1fr]">
                <div class="field"><label :for="`pts-${attempt.ulid}-${q.ulid}`">Points (sur {{ q.points }})</label><input :id="`pts-${attempt.ulid}-${q.ulid}`" v-model.number="form.marks[q.ulid].points" type="number" min="0" :max="q.points" class="input" /></div>
                <div class="field"><label :for="`com-${attempt.ulid}-${q.ulid}`">Commentaire</label><textarea :id="`com-${attempt.ulid}-${q.ulid}`" v-model="form.marks[q.ulid].comment" class="textarea min-h-16" maxlength="2000" /></div>
            </div>
        </div>
        <span v-if="form.hasErrors" class="err-t" role="alert">{{ Object.values(form.errors)[0] }}</span>
        <button type="submit" class="btn btn-navy self-end" :disabled="form.processing">Publier la note du quiz</button>
    </form>
</template>
