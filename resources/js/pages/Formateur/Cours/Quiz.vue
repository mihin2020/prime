<script setup lang="ts">
import type { Option } from '@/components/cours/types';
import QuestionFields from '@/components/quiz/QuestionFields.vue';
import { blankData, type QuestionData } from '@/components/quiz/questionData';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Space } from '@/lib/navigation';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUp, GripVertical, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

/** Quiz d'une leçon : questions tirées de la banque du cours et réglages (CDC §9.1, maquette FormateurQuiz). */
interface BankQuestion {
    ulid: string;
    type: string;
    type_label: string;
    prompt: string;
    points: number;
    options: { key: string; text: string }[];
    correct: string[];
    explanation: string | null;
    data: Partial<QuestionData> | null;
}
const props = defineProps<{
    space: Space;
    course: { ulid: string; title: string };
    lesson: { ulid: string; title: string };
    quiz: {
        ulid: string;
        instructions: string | null;
        pass_percent: number;
        max_attempts: number | null;
        time_limit_minutes: number | null;
        question_order: string;
        layout: string;
        hide_previous: boolean;
        hide_question_number: boolean;
        shuffle_answers: boolean;
        draw_count: number | null;
        show_answers: string;
        selected: string[];
    };
    stats: { attempts: number; pass_rate: number | null };
    bank: BankQuestion[];
    types: (Option & { group: string })[];
    showAnswersOptions: Option[];
}>();

// ---- Questions du quiz (ordre) ----
const tab = ref<'questions' | 'reglages'>('questions');
const selected = ref<string[]>([...props.quiz.selected]);
watch(() => props.quiz.selected, (v) => (selected.value = [...v]));
const byUlid = computed(() => Object.fromEntries(props.bank.map((q) => [q.ulid, q])));
const unused = computed(() => props.bank.filter((q) => !selected.value.includes(q.ulid)));
function moveQ(i: number, d: -1 | 1) {
    const s = [...selected.value];
    [s[i], s[i + d]] = [s[i + d], s[i]];
    selected.value = s;
    saveSelection();
}
/** L'ordre et le choix des questions s'enregistrent tout seuls. */
function saveSelection() {
    router.put(route('formateur.courses.quiz.sync', props.quiz.ulid), { questions: selected.value }, { preserveScroll: true, preserveState: true });
}
const dragFrom = ref<number | null>(null);
function dropAt(i: number) {
    if (dragFrom.value === null || dragFrom.value === i) return;
    const [moved] = selected.value.splice(dragFrom.value, 1);
    selected.value.splice(i, 0, moved);
    dragFrom.value = null;
    saveSelection();
}
function removeAt(i: number) {
    if (editing.value === selected.value[i]) newQuestion();
    selected.value.splice(i, 1);
    saveSelection();
}
function add(ulid: string) {
    selected.value.push(ulid);
    saveSelection();
}

// ---- Réglages ----
const settings = useForm({
    instructions: props.quiz.instructions ?? '',
    pass_percent: props.quiz.pass_percent,
    max_attempts: props.quiz.max_attempts,
    time_limit_minutes: props.quiz.time_limit_minutes,
    question_order: props.quiz.question_order,
    layout: props.quiz.layout,
    hide_previous: props.quiz.hide_previous,
    hide_question_number: props.quiz.hide_question_number,
    shuffle_answers: props.quiz.shuffle_answers,
    draw_count: props.quiz.draw_count,
    show_answers: props.quiz.show_answers,
});
const LAYOUTS = [
    { value: 'single', label: 'Question unique', help: 'Une question à la fois.' },
    { value: 'full', label: 'Page complète', help: 'Toutes les questions sur la même page.' },
];
const nul = (v: unknown) => (v === '' || v === undefined ? null : v);
const saveSettings = () =>
    settings.transform((d) => ({ ...d, max_attempts: nul(d.max_attempts), time_limit_minutes: nul(d.time_limit_minutes), draw_count: nul(d.draw_count) }))
        .put(route('formateur.courses.quiz.settings', props.quiz.ulid), { preserveScroll: true });

// ---- Éditeur de question ----
const BASIC = ['single', 'multiple', 'true_false', 'short'];
const GROUPS = ['Classique', 'Interactif'];
const editing = ref<string | null>(null);
const blank = () => ({ type: 'single', prompt: '', points: 1, options: ['', '', '', ''], correct: [] as number[], answers: [''], true_answer: true, explanation: '', details: blankData('single'), attach_to: props.quiz.ulid });
const q = useForm(blank());
const qErr = (k: string) => (q.errors as Record<string, string>)[k];
function edit(b: BankQuestion) {
    editing.value = b.ulid;
    q.clearErrors();
    // Seuls les types classiques ont une liste de réponses ; les autres ont leurs propres champs.
    const basic = BASIC.includes(b.type);
    const options = basic ? b.options : [];
    const correct = basic ? b.correct : [];
    Object.assign(q, {
        ...blank(),
        type: b.type,
        prompt: b.prompt,
        points: b.points,
        options: b.type === 'single' || b.type === 'multiple' ? options.map((o) => o.text) : ['', '', '', ''],
        correct: options.map((o, i) => (correct.includes(o.key) ? i : -1)).filter((i) => i >= 0),
        answers: b.type === 'short' ? [...correct] : [''],
        true_answer: correct[0] !== 'faux',
        explanation: b.explanation ?? '',
        details: { ...blankData(b.type), ...(b.data ?? {}) },
    });
}
const promptBox = ref<HTMLTextAreaElement | null>(null);
function newQuestion() {
    editing.value = null;
    nextTick(() => promptBox.value?.focus());
    q.defaults(blank());
    q.reset();
    q.clearErrors();
}
function setType(type: string) {
    if (q.type === type) return;
    q.type = type;
    q.correct = [];
    q.details = blankData(type);
    q.clearErrors();
}
function removeOption(i: number) {
    q.options.splice(i, 1);
    q.correct = q.correct.filter((x) => x !== i).map((x) => (x > i ? x - 1 : x));
}
function toggleCorrect(i: number) {
    if (q.type === 'single') q.correct = [i];
    else q.correct = q.correct.includes(i) ? q.correct.filter((x) => x !== i) : [...q.correct, i];
}
function saveQuestion() {
    const opts = { preserveScroll: true, onSuccess: () => newQuestion() };
    if (editing.value) q.put(route('formateur.courses.questions.update', editing.value), opts);
    else q.post(route('formateur.courses.questions.store', props.course.ulid), opts);
}
function remove(b: BankQuestion) {
    if (confirm('Supprimer définitivement cette question de la banque (et de tous les quiz) ?')) router.delete(route('formateur.courses.questions.destroy', b.ulid), { preserveScroll: true });
}
</script>

<template>
    <AppLayout :space="space" :title="`Quiz · ${lesson.title}`" active="courses">
        <div class="flex flex-col gap-5">
            <div class="card flex flex-wrap items-center gap-3 p-3.5">
                <Link :href="route('formateur.courses.curriculum', course.ulid)" class="icon-btn" aria-label="Retour au programme du cours"><ArrowLeft class="size-4" aria-hidden="true" /></Link>
                <span class="min-w-0 flex-1 basis-40"><b class="block truncate text-[15px]">{{ lesson.title }}</b><span class="block truncate text-[12px] muted">Quiz · {{ course.title }}</span></span>
                <nav class="tabs" aria-label="Sections du quiz">
                    <button type="button" :class="{ on: tab === 'questions' }" :aria-pressed="tab === 'questions'" @click="tab = 'questions'">Questions ({{ selected.length }})</button>
                    <button type="button" :class="{ on: tab === 'reglages' }" :aria-pressed="tab === 'reglages'" @click="tab = 'reglages'">Réglages</button>
                </nav>
                <span v-if="stats.attempts" class="text-[12px] muted">{{ stats.attempts }} tentative(s){{ stats.pass_rate !== null ? ` · ${stats.pass_rate} % de réussite` : '' }}</span>
                <Link :href="route('formateur.courses.curriculum', course.ulid)" class="btn btn-navy btn-sm">Terminé</Link>
            </div>

            <div v-if="tab === 'questions'" class="grid items-start gap-5 lg:grid-cols-[300px_minmax(0,1fr)]">
                <section class="card overflow-hidden" aria-label="Questions du quiz">
                    <header class="flex items-center justify-between gap-2 border-b border-line bg-soft px-4 py-3">
                        <b class="text-sm">Questions</b>
                        <button type="button" class="btn btn-navy btn-sm" @click="newQuestion"><Plus class="size-3.5" aria-hidden="true" /> Ajouter</button>
                    </header>
                    <p v-if="!selected.length" class="px-4 py-5 text-sm muted">Écrivez votre première question.</p>
                    <ol class="m-0 list-none p-0">
                        <li v-for="(u, i) in selected" :key="u" class="flex items-center gap-2 border-b border-line px-3 py-2" :class="{ 'bg-navy-50': editing === u }" draggable="true" @dragstart="dragFrom = i" @dragover.prevent @drop="dropAt(i)">
                            <GripVertical class="size-4 flex-none cursor-grab text-muted" aria-hidden="true" />
                            <button type="button" class="min-w-0 flex-1 cursor-pointer bg-transparent p-0 text-left text-[13px]" :aria-current="editing === u ? 'true' : undefined" @click="edit(byUlid[u])">
                                <b>{{ i + 1 }}.</b> {{ byUlid[u]?.prompt }}<span class="block text-[11px] muted">{{ byUlid[u]?.type_label }} · {{ byUlid[u]?.points }} pt</span>
                            </button>
                            <button type="button" class="icon-btn size-7 lg:sr-only lg:focus:not-sr-only" :disabled="i === 0" :aria-label="`Monter la question ${i + 1}`" @click="moveQ(i, -1)"><ArrowUp class="size-3" aria-hidden="true" /></button>
                            <button type="button" class="icon-btn size-7" title="Retirer du quiz" :aria-label="`Retirer la question ${i + 1} du quiz`" @click="removeAt(i)"><X class="size-3.5" aria-hidden="true" /></button>
                        </li>
                    </ol>
                    <details v-if="unused.length" class="px-4 py-3 text-sm">
                        <summary class="cursor-pointer font-medium">Réutiliser une question ({{ unused.length }})</summary>
                        <div v-for="b in unused" :key="b.ulid" class="flex items-center gap-1.5 border-b border-line py-2 text-[12px]">
                            <span class="min-w-0 flex-1">{{ b.prompt }}</span>
                            <button type="button" class="icon-btn size-7" title="Ajouter au quiz" :aria-label="`Ajouter au quiz : ${b.prompt}`" @click="add(b.ulid)"><Plus class="size-3.5" aria-hidden="true" /></button>
                            <button type="button" class="icon-btn size-7" title="Supprimer définitivement" :aria-label="`Supprimer définitivement : ${b.prompt}`" @click="remove(b)"><Trash2 class="size-3.5" aria-hidden="true" /></button>
                        </div>
                    </details>
                </section>

                <form class="card grid overflow-hidden md:grid-cols-[minmax(0,1fr)_230px]" novalidate @submit.prevent="saveQuestion">
                    <div class="flex min-w-0 flex-col gap-4 p-5 md:p-6">
                        <div class="field">
                            <label for="q-prompt">{{ editing ? `Question ${selected.indexOf(editing) + 1 || ''}` : 'Nouvelle question' }}</label>
                            <textarea id="q-prompt" ref="promptBox" v-model="q.prompt" class="textarea min-h-20 text-[16px]" :class="{ 'is-err': qErr('prompt') }" placeholder="Écrivez la question…" />
                            <span v-if="qErr('prompt')" class="err-t">{{ qErr('prompt') }}</span>
                        </div>

                        <fieldset v-if="q.type === 'single' || q.type === 'multiple'" class="flex flex-col gap-2">
                            <legend class="lbl mb-1.5">Réponses : cochez {{ q.type === 'single' ? 'la bonne' : 'les bonnes' }}</legend>
                            <div v-for="(_, i) in q.options" :key="i" class="flex items-center gap-2.5 rounded-xl border px-3 py-1.5" :class="q.correct.includes(i) ? 'border-ok bg-ok/10' : 'border-line'">
                                <input :type="q.type === 'single' ? 'radio' : 'checkbox'" name="q-ok" class="size-4 flex-none" :checked="q.correct.includes(i)" :aria-label="`Réponse ${i + 1} correcte`" @change="toggleCorrect(i)" />
                                <input v-model="q.options[i]" class="min-h-9 min-w-0 flex-1 border-0 bg-transparent text-sm outline-none" :aria-label="`Réponse ${i + 1}`" :placeholder="`Réponse ${i + 1}`" maxlength="500" />
                                <button v-if="q.options.length > 2" type="button" class="cursor-pointer bg-transparent p-1 text-muted" :aria-label="`Retirer la réponse ${i + 1}`" @click="removeOption(i)"><X class="size-3.5" aria-hidden="true" /></button>
                            </div>
                            <button v-if="q.options.length < 8" type="button" class="btn btn-ghost btn-sm self-start" @click="q.options.push('')"><Plus class="size-3.5" aria-hidden="true" /> Ajouter une réponse</button>
                        </fieldset>
                        <fieldset v-else-if="q.type === 'true_false'" class="flex flex-col gap-2">
                            <legend class="lbl mb-1.5">Bonne réponse</legend>
                            <label v-for="v in [true, false]" :key="String(v)" class="flex cursor-pointer items-center gap-2.5 rounded-xl border px-3 py-3 text-sm" :class="q.true_answer === v ? 'border-ok bg-ok/10' : 'border-line'"><input v-model="q.true_answer" type="radio" class="size-4" :value="v" /> {{ v ? 'Vrai' : 'Faux' }}</label>
                        </fieldset>
                        <fieldset v-else-if="q.type === 'short'" class="flex flex-col gap-2">
                            <legend class="lbl mb-1.5">Réponses acceptées (majuscules et accents ignorés)</legend>
                            <input v-for="(_, i) in q.answers" :key="i" v-model="q.answers[i]" class="input" :aria-label="`Réponse acceptée ${i + 1}`" maxlength="255" />
                            <button type="button" class="btn btn-ghost btn-sm self-start" @click="q.answers.push('')"><Plus class="size-3.5" aria-hidden="true" /> Ajouter une variante</button>
                        </fieldset>
                        <QuestionFields v-else v-model="q.details" :type="q.type" :errors="q.errors as Record<string, string>" :upload-url="route('formateur.courses.images', course.ulid)" :list-url="route('formateur.courses.media', course.ulid)" />
                        <span v-if="qErr('correct') || qErr('options')" class="err-t" role="alert">{{ qErr('correct') ?? qErr('options') }}</span>
                        <div class="field"><label for="q-exp">Explication après correction</label><textarea id="q-exp" v-model="q.explanation" class="textarea min-h-16" placeholder="Facultatif" /></div>
                    </div>
                    <aside class="flex flex-col gap-4 border-t border-line bg-soft p-5 md:border-t-0 md:border-l">
                        <div class="flex flex-col gap-1.5" role="group" aria-label="Type de question">
                            <template v-for="g in GROUPS" :key="g">
                                <span class="lbl mt-1">{{ g }}</span>
                                <button v-for="t in types.filter((x) => x.group === g)" :key="t.value" type="button" class="cursor-pointer rounded-lg border px-3 py-1.5 text-left text-[13px]" :class="q.type === t.value ? 'border-navy bg-white font-semibold' : 'border-transparent bg-transparent'" :aria-pressed="q.type === t.value" @click="setType(t.value)">{{ t.label }}</button>
                            </template>
                        </div>
                        <div class="field"><label for="q-pts">Points</label><input id="q-pts" v-model.number="q.points" type="number" min="1" max="20" class="input" /></div>
                        <button type="submit" class="btn btn-navy mt-auto" :disabled="q.processing">{{ editing ? 'Enregistrer' : 'Ajouter la question' }}</button>
                    </aside>
                </form>
            </div>

            <form v-else class="card mx-auto flex w-full max-w-[820px] flex-col divide-y divide-line" novalidate @submit.prevent="saveSettings">
                <section class="flex flex-col gap-3 p-6">
                    <h2 class="text-[15px] font-semibold text-navy">Périmètre du quiz</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="field"><label for="s6">Nombre de questions par tentative</label><input id="s6" v-model.number="settings.draw_count" type="number" min="1" class="input" placeholder="Toutes les questions" /></div>
                        <div class="field"><label for="s3">Tentatives autorisées</label><input id="s3" v-model.number="settings.max_attempts" type="number" min="1" class="input" placeholder="Illimitées" /></div>
                    </div>
                </section>
                <section class="flex flex-col gap-3 p-6">
                    <h2 class="text-[15px] font-semibold text-navy">Ordre des questions</h2>
                    <div class="field max-w-sm">
                        <label for="s7">Ordre</label>
                        <select id="s7" v-model="settings.question_order" class="select">
                            <option value="random">Aléatoire</option>
                            <option value="defined">Ordre défini dans le quiz</option>
                            <option value="ascending">Des plus anciennes aux plus récentes</option>
                            <option value="descending">Des plus récentes aux plus anciennes</option>
                        </select>
                    </div>
                    <label class="check"><input v-model="settings.shuffle_answers" type="checkbox" /> Mélanger les réponses</label>
                </section>
                <section class="flex flex-col gap-3 p-6">
                    <h2 class="text-[15px] font-semibold text-navy">Notation</h2>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="field"><label for="s2">Note de passage (%)</label><input id="s2" v-model.number="settings.pass_percent" type="number" min="0" max="100" class="input" /></div>
                        <div class="field"><label for="s4">Afficher la correction</label><select id="s4" v-model="settings.show_answers" class="select"><option v-for="o in showAnswersOptions" :key="o.value" :value="o.value">{{ o.label }}</option></select></div>
                    </div>
                </section>
                <section class="flex flex-col gap-3 p-6">
                    <h2 class="text-[15px] font-semibold text-navy">Durée</h2>
                    <div class="field max-w-sm"><label for="s1">Durée limite (minutes)</label><input id="s1" v-model.number="settings.time_limit_minutes" type="number" min="1" class="input" placeholder="Aucune limite" /></div>
                </section>
                <section class="flex flex-col gap-3 p-6">
                    <h2 class="text-[15px] font-semibold text-navy">Navigation et affichage</h2>
                    <fieldset class="m-0 border-0 p-0">
                        <legend class="lbl mb-1">Mise en page</legend>
                        <p class="mb-2 text-[13px] muted">Choisissez comment les apprenants répondent aux questions.</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <label v-for="l in LAYOUTS" :key="l.value" class="flex cursor-pointer items-start gap-3 rounded-xl border p-4" :class="settings.layout === l.value ? 'border-navy bg-navy-50' : 'border-line'">
                                <input v-model="settings.layout" type="radio" :value="l.value" class="mt-1 size-4 flex-none" />
                                <span><b class="block text-sm">{{ l.label }}</b><span class="text-[12px] muted">{{ l.help }}</span></span>
                            </label>
                        </div>
                    </fieldset>
                    <label v-if="settings.layout === 'single'" class="check"><input v-model="settings.hide_previous" type="checkbox" /> Masquer le bouton « Précédent »</label>
                    <label class="check"><input v-model="settings.hide_question_number" type="checkbox" /> Masquer le numéro de la question</label>
                </section>
                <section class="flex flex-col gap-3 p-6">
                    <div class="field"><label for="s5">Consignes avant de commencer</label><textarea id="s5" v-model="settings.instructions" class="textarea min-h-16" placeholder="Facultatif" /></div>
                    <span v-if="settings.hasErrors" class="err-t" role="alert">{{ Object.values(settings.errors)[0] }}</span>
                    <button type="submit" class="btn btn-navy self-end" :disabled="settings.processing">Enregistrer les réglages</button>
                </section>
            </form>
        </div>
    </AppLayout>
</template>
