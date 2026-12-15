<script setup lang="ts">
import { videoEmbed } from '@/lib/video';
import BuilderHeader from '@/components/cours/BuilderHeader.vue';
import LessonIcon from '@/components/cours/LessonIcon.vue';
import RichText from '@/components/ui/RichText.vue';
import type { Option } from '@/components/cours/types';
import { minutesLabel } from '@/components/cours/types';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Space } from '@/lib/navigation';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowLeft, ArrowRight, ArrowUp, ChevronDown, Copy, GripVertical, Paperclip, Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';

/** Programme du cours : modules, leçons, quiz et devoirs, réordonnés par glisser-déposer (CDC §8.3). */
interface LessonRow {
    ulid: string;
    title: string;
    type: string;
    type_label: string;
    summary: string | null;
    content: string | null;
    video_source: string | null;
    video_url: string | null;
    file_name: string | null;
    external_url: string | null;
    live_starts_at: string | null;
    auto_meeting: boolean;
    duration_minutes: number | null;
    duration: string | null;
    is_preview: boolean;
    is_required: boolean;
    drip_days: number | null;
    available_on: string | null;
    attachments: string[];
    questions_count: number | null;
    assignment: { instructions: string | null; due_at: string | null; grading: string; pass_score: number; allow_text: boolean; max_files: number; attachments: string[] } | null;
    quiz_url: string | null;
}
interface ChapterRow {
    ulid: string;
    title: string;
    summary: string | null;
    lessons: LessonRow[];
}
const props = defineProps<{
    space: Space;
    course: { ulid: string; title: string; status: string; status_label: string; status_tone: string; public_url: string };
    canPublish: boolean;
    types: Option[];
    liveProvider: string | null;
    chapters: ChapterRow[];
    totals: { chapters: number; lessons: number; minutes: number };
}>();

// ---- Chapitres ----
const chapterForm = useForm({ title: '', summary: '' });
const editingChapter = ref<string | null>(null);
function saveChapter() {
    if (!editingChapter.value) return;
    chapterForm.put(route('formateur.courses.chapters.update', editingChapter.value), { preserveScroll: true, onSuccess: () => { chapterForm.reset(); editingChapter.value = null; } });
}
function editChapter(c: ChapterRow) {
    editingChapter.value = c.ulid;
    chapterForm.title = c.title;
    chapterForm.summary = c.summary ?? '';
}
function deleteChapter(c: ChapterRow) {
    if (confirm(`Supprimer définitivement le module « ${c.title} » avec ses ${c.lessons.length} leçon(s), quiz et remises ?`)) {
        router.delete(route('formateur.courses.chapters.destroy', c.ulid), { preserveScroll: true });
    }
}
const move = (name: string, ulid: string, direction: 'up' | 'down') => router.post(route(name, ulid), { direction }, { preserveScroll: true });

// ---- Leçons ----
const panel = ref<{ chapter: string; lesson: LessonRow | null; type: string } | null>(null);
const blankLesson = () => ({
    type: 'video', title: '', summary: '', content: '', video_source: 'youtube', video_url: '', file: null as File | null, external_url: '',
    live_starts_at: '', auto_meeting: false, duration_minutes: null as number | null, is_preview: false, is_required: true, drip_days: null as number | null, available_on: '', remove_attachments: [] as number[],
    instructions: '', due_at: '', grading: 'score', pass_score: 10, allow_text: true, max_files: 3, attachments: [] as File[],
});
const lessonForm = useForm(blankLesson());
const err = (k: string) => (lessonForm.errors as Record<string, string>)[k];

// Fenêtre de la leçon : contenu à gauche, média et options à droite.
const dialog = ref<HTMLDialogElement | null>(null);
const snapshot = () => JSON.stringify({ ...lessonForm.data(), type: '', file: lessonForm.file?.name, attachments: lessonForm.attachments.map((f) => f.name) });
let opened = '';
function showDialog() {
    opened = snapshot();
    nextTick(() => {
        if (!dialog.value?.open) dialog.value?.showModal();
        document.getElementById('l-title')?.focus();
    });
}
function close() {
    dialog.value?.close();
    panel.value = null;
}
/** Échap, croix ou Annuler : on prévient si une saisie serait perdue. */
function cancel() {
    if (snapshot() === opened || confirm('Fermer sans enregistrer ?')) close();
}
const chapterTitle = computed(() => props.chapters.find((c) => c.ulid === panel.value?.chapter)?.title ?? '');
/** Coller un lien YouTube ou Vimeo choisit la bonne source et affiche la vidéo. */
const preview = computed(() => (lessonForm.video_source === 'file' ? null : videoEmbed(lessonForm.video_url)));
watch(preview, (src) => src && (lessonForm.video_source = src.includes('vimeo') ? 'vimeo' : 'youtube'));
const images = route('formateur.courses.images', props.course.ulid);
const medias = route('formateur.courses.media', props.course.ulid);
function pickFiles(e: Event) {
    const input = e.target as HTMLInputElement;
    lessonForm.attachments = [...lessonForm.attachments, ...Array.from(input.files ?? [])].slice(0, 5);
    input.value = '';
}

function openNew(chapter: string, type: string) {
    lessonForm.defaults(blankLesson());
    lessonForm.reset();
    lessonForm.clearErrors();
    lessonForm.type = type;
    if (type === 'live') {
        lessonForm.duration_minutes = 60;
        lessonForm.auto_meeting = !!props.liveProvider;
    }
    panel.value = { chapter, lesson: null, type };
    showDialog();
}
function openEdit(chapter: string, l: LessonRow) {
    lessonForm.clearErrors();
    Object.assign(lessonForm, {
        ...blankLesson(), type: l.type, title: l.title, summary: l.summary ?? '', content: l.content ?? '', video_source: l.video_source ?? 'youtube',
        video_url: l.video_url ?? '', external_url: l.external_url ?? '', live_starts_at: l.live_starts_at ?? '', auto_meeting: l.auto_meeting, duration_minutes: l.duration_minutes,
        is_preview: l.is_preview, is_required: l.is_required, drip_days: l.drip_days, available_on: l.available_on ?? '',
        ...(l.assignment ? { instructions: l.assignment.instructions ?? '', due_at: l.assignment.due_at ?? '', grading: l.assignment.grading, pass_score: l.assignment.pass_score, allow_text: l.assignment.allow_text, max_files: l.assignment.max_files } : {}),
    });
    panel.value = { chapter, lesson: l, type: l.type };
    showDialog();
}
function saveLesson() {
    if (!panel.value) return;
    const editing = panel.value.lesson;
    lessonForm
        .transform((d) => ({
            ...d,
            is_preview: d.is_preview ? 1 : 0,
            is_required: d.is_required ? 1 : 0,
            allow_text: d.allow_text ? 1 : 0,
            due_at: d.due_at || null,
            available_on: d.available_on || null,
            live_starts_at: d.live_starts_at || null,
            auto_meeting: d.auto_meeting ? 1 : 0,
            drip_days: d.drip_days === null || (d.drip_days as unknown) === '' ? null : d.drip_days,
            duration_minutes: d.duration_minutes === null || (d.duration_minutes as unknown) === '' ? null : d.duration_minutes,
            ...(editing ? { _method: 'put' } : {}),
        }))
        .post(editing ? route('formateur.courses.lessons.update', editing.ulid) : route('formateur.courses.lessons.store', panel.value.chapter), {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                const chapter = panel.value?.chapter;
                const newQuiz = !editing && panel.value?.type === 'quiz';
                close();
                const url = newQuiz ? props.chapters.find((c) => c.ulid === chapter)?.lessons.at(-1)?.quiz_url : null;
                if (url) router.visit(url);
            },
        });
}
const duplicateLesson = (l: LessonRow) => router.post(route('formateur.courses.lessons.duplicate', l.ulid), {}, { preserveScroll: true });
function deleteLesson(l: LessonRow) {
    if (confirm(`Supprimer définitivement la leçon « ${l.title} » ?`)) router.delete(route('formateur.courses.lessons.destroy', l.ulid), { preserveScroll: true });
}
const typeLabel = (t: string) => props.types.find((o) => o.value === t)?.label ?? t;
const lessonTypes = computed(() => props.types.filter((t) => t.value !== 'quiz' && t.value !== 'assignment').sort((a, b) => Number(b.value === 'text') - Number(a.value === 'text')));

/** Un quiz se crée avec son titre seul, puis on passe directement à ses questions. */
function setType(type: string) {
    if (!panel.value) return;
    panel.value.type = type;
    lessonForm.type = type;
}
const adding = ref(false);
const newChapter = useForm({ title: '', summary: '' });
function addChapter() {
    newChapter.post(route('formateur.courses.chapters.store', props.course.ulid), {
        preserveScroll: true,
        onSuccess: () => {
            newChapter.reset();
            adding.value = false;
        },
    });
}

// ---- Modules repliables ----
const closed = ref<string[]>([]);
const toggle = (ulid: string) => (closed.value = closed.value.includes(ulid) ? closed.value.filter((u) => u !== ulid) : [...closed.value, ulid]);
const allClosed = computed(() => props.chapters.length > 0 && props.chapters.every((c) => closed.value.includes(c.ulid)));
const toggleAll = () => (closed.value = allClosed.value ? [] : props.chapters.map((c) => c.ulid));

// ---- Glisser-déposer ----
const list = ref<ChapterRow[]>([]);
watch(() => props.chapters, (v) => (list.value = v.map((c) => ({ ...c, lessons: [...c.lessons] }))), { immediate: true });
const drag = ref<{ kind: 'chapter' | 'lesson'; chapter: number; lesson: number } | null>(null);
function start(kind: 'chapter' | 'lesson', chapter: number, lesson = 0, e?: DragEvent) {
    drag.value = { kind, chapter, lesson };
    e?.dataTransfer?.setData('text/plain', ''); // requis par Firefox
}
function drop(chapter: number, lesson?: number) {
    const d = drag.value;
    drag.value = null;
    if (!d) return;
    if (d.kind === 'chapter') {
        if (d.chapter === chapter) return;
        const [moved] = list.value.splice(d.chapter, 1);
        list.value.splice(chapter, 0, moved);
    } else {
        const [moved] = list.value[d.chapter].lessons.splice(d.lesson, 1);
        list.value[chapter].lessons.splice(lesson ?? list.value[chapter].lessons.length, 0, moved);
    }
    router.put(
        route('formateur.courses.curriculum.reorder', props.course.ulid),
        { chapters: list.value.map((c) => ({ ulid: c.ulid, lessons: c.lessons.map((l) => l.ulid) })) },
        { preserveScroll: true },
    );
}
</script>

<template>
    <AppLayout :space="space" title="Programme du cours" active="courses">
        <div class="flex flex-col gap-5">
            <BuilderHeader :space="space" active="programme" :course="course" :can-publish="canPublish" />

            <div class="mx-auto flex w-full max-w-[1000px] flex-col gap-4">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm muted">{{ totals.chapters }} module(s) · {{ totals.lessons }} contenu(s){{ totals.minutes ? ` · ${minutesLabel(totals.minutes)}` : '' }}</span>
                    <button v-if="list.length > 1" type="button" class="btn btn-ghost btn-sm" @click="toggleAll">{{ allClosed ? 'Tout déplier' : 'Tout replier' }}</button>
                </div>

                <section v-for="(c, ci) in list" :key="c.ulid" class="card overflow-hidden" @dragover.prevent @drop="drop(ci)">
                    <header class="flex items-center gap-2 border-l-4 border-l-gold bg-navy-100 px-3 py-3" :class="{ 'border-b border-line': !closed.includes(c.ulid) }" draggable="true" @dragstart="start('chapter', ci, 0, $event)">
                        <GripVertical class="size-4 flex-none cursor-grab text-muted" aria-hidden="true" />
                        <button type="button" class="min-w-0 flex-1 cursor-pointer bg-transparent p-0 text-left" :aria-expanded="!closed.includes(c.ulid)" @click="toggle(c.ulid)">
                            <b class="block text-sm">{{ c.title }}</b>
                            <span class="block truncate text-[12px] muted">{{ c.summary || `${c.lessons.length} contenu(s)` }}</span>
                        </button>
                        <button type="button" class="icon-btn size-8 md:sr-only md:focus:not-sr-only" :disabled="ci === 0" :aria-label="`Monter le module ${c.title}`" @click="move('formateur.courses.chapters.move', c.ulid, 'up')"><ArrowUp class="size-3.5" aria-hidden="true" /></button>
                        <button type="button" class="icon-btn size-8 md:sr-only md:focus:not-sr-only" :disabled="ci === list.length - 1" :aria-label="`Descendre le module ${c.title}`" @click="move('formateur.courses.chapters.move', c.ulid, 'down')"><ArrowDown class="size-3.5" aria-hidden="true" /></button>
                        <button type="button" class="icon-btn size-8" title="Modifier le module" :aria-label="`Modifier le module ${c.title}`" @click="editChapter(c)"><Pencil class="size-3.5" aria-hidden="true" /></button>
                        <button type="button" class="icon-btn size-8" title="Supprimer le module" :aria-label="`Supprimer le module ${c.title}`" @click="deleteChapter(c)"><Trash2 class="size-3.5" aria-hidden="true" /></button>
                        <ChevronDown class="hidden size-4 flex-none text-muted transition-transform sm:block" :class="{ 'rotate-180': !closed.includes(c.ulid) }" aria-hidden="true" />
                    </header>

                    <form v-if="editingChapter === c.ulid" class="flex flex-col gap-2 border-b border-line p-3" @submit.prevent="saveChapter">
                        <input v-model="chapterForm.title" class="input" maxlength="150" aria-label="Titre du module" />
                        <textarea v-model="chapterForm.summary" class="textarea min-h-16" maxlength="500" placeholder="Résumé du module (facultatif)" aria-label="Résumé du module" />
                        <span v-if="chapterForm.errors.title" class="err-t">{{ chapterForm.errors.title }}</span>
                        <span class="flex justify-end gap-2">
                            <button type="button" class="btn btn-ghost btn-sm" @click="editingChapter = null; chapterForm.reset()">Annuler</button>
                            <button type="submit" class="btn btn-navy btn-sm" :disabled="chapterForm.processing">Enregistrer</button>
                        </span>
                    </form>

                    <template v-if="!closed.includes(c.ulid)">
                        <div
                            v-for="(l, li) in c.lessons"
                            :key="l.ulid"
                            class="flex flex-wrap items-center gap-2 border-b border-line bg-white px-3 py-2 text-sm hover:bg-navy-50"
                            draggable="true"
                            @dragstart.stop="start('lesson', ci, li, $event)"
                            @dragover.prevent
                            @drop.stop="drop(ci, li)"
                        >
                            <GripVertical class="size-4 flex-none cursor-grab text-muted" aria-hidden="true" />
                            <LessonIcon :type="l.type" class="text-navy" />
                            <Link v-if="l.quiz_url" :href="l.quiz_url" class="min-w-0 flex-1 basis-40 text-ink no-underline">{{ l.title }} <span class="muted">({{ l.questions_count }} question(s))</span></Link>
                            <button v-else type="button" class="min-w-0 flex-1 basis-40 cursor-pointer bg-transparent p-0 text-left" @click="openEdit(c.ulid, l)">{{ l.title }}</button>
                            <span v-if="l.attachments.length" class="flex items-center gap-1 text-[12px] muted"><Paperclip class="size-3" aria-hidden="true" />{{ l.attachments.length }}<span class="sr-only"> fichier(s) joint(s)</span></span>
                            <span v-if="l.is_preview" class="chip c-gold">Gratuit</span>
                            <span v-if="l.drip_days || l.available_on" class="chip c-info">{{ l.available_on ? `Le ${l.available_on.slice(8, 10)}/${l.available_on.slice(5, 7)}` : `J+${l.drip_days}` }}</span>
                            <span v-if="l.duration" class="text-[12px] muted">{{ l.duration }}</span>
                            <span class="flex gap-1">
                                <button type="button" class="icon-btn size-8 md:sr-only md:focus:not-sr-only" :disabled="li === 0" :aria-label="`Monter ${l.title}`" @click="move('formateur.courses.lessons.move', l.ulid, 'up')"><ArrowUp class="size-3.5" aria-hidden="true" /></button>
                                <button type="button" class="icon-btn size-8 md:sr-only md:focus:not-sr-only" :disabled="li === c.lessons.length - 1" :aria-label="`Descendre ${l.title}`" @click="move('formateur.courses.lessons.move', l.ulid, 'down')"><ArrowDown class="size-3.5" aria-hidden="true" /></button>
                                <button type="button" class="icon-btn size-8" title="Modifier" :aria-label="`Modifier ${l.title}`" @click="openEdit(c.ulid, l)"><Pencil class="size-3.5" aria-hidden="true" /></button>
                                <button type="button" class="icon-btn size-8" title="Dupliquer" :aria-label="`Dupliquer ${l.title}`" @click="duplicateLesson(l)"><Copy class="size-3.5" aria-hidden="true" /></button>
                                <button type="button" class="icon-btn size-8" title="Supprimer" :aria-label="`Supprimer ${l.title}`" @click="deleteLesson(l)"><Trash2 class="size-3.5" aria-hidden="true" /></button>
                            </span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 px-3 py-3">
                            <button type="button" class="btn btn-ghost btn-sm" @click="openNew(c.ulid, 'text')"><Plus class="size-3.5" aria-hidden="true" /> Leçon</button>
                            <button type="button" class="btn btn-ghost btn-sm" @click="openNew(c.ulid, 'quiz')"><Plus class="size-3.5" aria-hidden="true" /> Quiz</button>
                            <button type="button" class="btn btn-ghost btn-sm" @click="openNew(c.ulid, 'assignment')"><Plus class="size-3.5" aria-hidden="true" /> Devoir</button>
                            <button type="button" class="btn btn-ghost btn-sm" @click="openNew(c.ulid, 'live')"><Plus class="size-3.5" aria-hidden="true" /> Classe en direct</button>
                        </div>
                    </template>
                </section>

                <form v-if="adding || !list.length" class="card flex flex-col gap-2 p-4" @submit.prevent="addChapter">
                    <b class="text-sm">{{ list.length ? 'Nouveau module' : 'Commencez par un premier module' }}</b>
                    <input v-model="newChapter.title" class="input" maxlength="150" placeholder="Titre, ex. Semaine 1 : les bases de la mutualité" aria-label="Titre du nouveau module" />
                    <textarea v-model="newChapter.summary" class="textarea min-h-16" maxlength="500" placeholder="Résumé (facultatif)" aria-label="Résumé du nouveau module" />
                    <span v-if="newChapter.errors.title" class="err-t" role="alert">{{ newChapter.errors.title }}</span>
                    <span class="flex justify-end gap-2">
                        <button v-if="list.length" type="button" class="btn btn-ghost btn-sm" @click="adding = false; newChapter.reset()">Annuler</button>
                        <button type="submit" class="btn btn-navy btn-sm" :disabled="newChapter.processing">Ajouter le module</button>
                    </span>
                </form>
                <button v-else type="button" class="btn btn-navy self-start" @click="newChapter.clearErrors(); adding = true"><Plus class="size-4" aria-hidden="true" /> Ajouter un module</button>

                <div class="flex justify-between gap-2.5 pt-2">
                    <Link :href="route('formateur.courses.edit', course.ulid)" class="btn btn-ghost btn-sm"><ArrowLeft class="size-3.5" aria-hidden="true" /> Informations</Link>
                    <Link :href="route('formateur.courses.edit', { course: course.ulid, onglet: 'reglages' })" class="btn btn-navy btn-sm">Suivant : compléments <ArrowRight class="size-3.5" aria-hidden="true" /></Link>
                </div>
            </div>
        </div>

        <dialog ref="dialog" class="m-auto w-[min(1080px,96vw)] max-w-none overflow-hidden rounded-2xl p-0 shadow-2xl backdrop:bg-navy-900/60" aria-labelledby="l-head" @cancel.prevent="cancel">
            <form v-if="panel" class="flex max-h-[92vh] flex-col" novalidate @submit.prevent="saveLesson">
                <header class="flex items-center gap-3 border-b border-line px-5 py-3.5">
                    <LessonIcon :type="panel.type" class="text-navy" />
                    <h2 id="l-head" class="text-[17px]">{{ panel.type === 'quiz' || panel.type === 'assignment' || panel.type === 'live' ? typeLabel(panel.type) : 'Leçon' }}</h2>
                    <span class="min-w-0 flex-1 truncate border-l border-line pl-3 text-[12px] muted">{{ chapterTitle }}</span>
                    <button type="button" class="icon-btn" aria-label="Fermer" @click="cancel"><X class="size-4" aria-hidden="true" /></button>
                </header>

                <div class="flex flex-1 flex-col overflow-y-auto md:flex-row">
                    <div class="flex min-w-0 flex-col gap-4 p-5 md:flex-[2]">
                        <div v-if="panel.type !== 'quiz' && panel.type !== 'assignment'" class="flex flex-wrap gap-2" role="group" aria-label="Type de leçon">
                            <button v-for="t in lessonTypes" :key="t.value" type="button" class="flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1.5 text-[12px]" :class="panel.type === t.value ? 'border-navy bg-navy-50 font-semibold' : 'border-line bg-white'" :aria-pressed="panel.type === t.value" @click="setType(t.value)">
                                <LessonIcon :type="t.value" class="text-navy" /> {{ t.label }}
                            </button>
                        </div>
                        <div class="field"><label for="l-title">Titre</label><input id="l-title" v-model="lessonForm.title" class="input" :class="{ 'is-err': err('title') }" maxlength="150" autocomplete="off" /><span v-if="err('title')" class="err-t">{{ err('title') }}</span></div>
                        <RichText v-if="panel.type === 'assignment'" id="l-ins" :key="`i-${panel.lesson?.ulid ?? 'new'}`" v-model="lessonForm.instructions" label="Consignes" :upload-url="images" :list-url="medias" />
                        <RichText v-else-if="panel.type !== 'quiz'" id="l-content" :key="`c-${panel.lesson?.ulid ?? 'new'}`" v-model="lessonForm.content" label="Contenu" :upload-url="images" :list-url="medias" />
                        <div class="field"><label for="l-sum">Résumé</label><textarea id="l-sum" v-model="lessonForm.summary" class="textarea min-h-16" maxlength="500" placeholder="Facultatif" /></div>
                    </div>

                    <aside class="flex min-w-0 flex-col gap-4 border-t border-line bg-soft p-5 md:flex-1 md:border-t-0 md:border-l">
                        <div v-if="panel.type === 'video'" class="field">
                            <label for="l-vs">Vidéo</label>
                            <select id="l-vs" v-model="lessonForm.video_source" class="select"><option value="youtube">YouTube</option><option value="vimeo">Vimeo</option><option value="file">Fichier MP4 (500 Mo max)</option></select>
                            <input v-if="lessonForm.video_source !== 'file'" v-model="lessonForm.video_url" type="url" class="input" :class="{ 'is-err': err('video_url') }" placeholder="https://…" aria-label="Adresse de la vidéo" />
                            <template v-else>
                                <input type="file" accept="video/mp4" class="input py-2" aria-label="Fichier vidéo" @change="lessonForm.file = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                                <span v-if="panel.lesson?.file_name" class="help">Actuel : {{ panel.lesson.file_name }}</span>
                            </template>
                            <span v-if="err('video_url') || err('file')" class="err-t">{{ err('video_url') ?? err('file') }}</span>
                            <iframe v-if="preview" :src="preview" title="Aperçu de la vidéo" class="aspect-video w-full rounded-xl border-0" allowfullscreen />
                        </div>
                        <div v-if="panel.type === 'document'" class="field">
                            <label for="l-doc">Document principal</label>
                            <input id="l-doc" type="file" accept=".pdf,.docx,.pptx,.xlsx" class="input py-2" @change="lessonForm.file = ($event.target as HTMLInputElement).files?.[0] ?? null" />
                            <span class="help">{{ panel.lesson?.file_name ? `Actuel : ${panel.lesson.file_name}` : 'PDF, DOCX, PPTX, XLSX · 50 Mo max' }}</span>
                            <span v-if="err('file')" class="err-t">{{ err('file') }}</span>
                        </div>
                        <label v-if="panel.type === 'live' && liveProvider" class="check items-start">
                            <input v-model="lessonForm.auto_meeting" type="checkbox" />
                            <span>Créer la réunion automatiquement ({{ liveProvider }})<span class="help block">Le lien est créé pour vous et la présence des apprenants est relevée automatiquement après la séance (leçon validée à partir du seuil de présence).</span></span>
                        </label>
                        <div v-if="panel.type === 'link' || (panel.type === 'live' && !lessonForm.auto_meeting)" class="field">
                            <label for="l-url">{{ panel.type === 'live' ? 'Lien de la visioconférence' : 'Adresse du lien' }}</label>
                            <input id="l-url" v-model="lessonForm.external_url" type="url" class="input" :class="{ 'is-err': err('external_url') }" :placeholder="panel.type === 'live' ? 'https://zoom.us/j/… ou https://meet.google.com/…' : 'https://…'" />
                            <span v-if="panel.type === 'live'" class="help">Zoom, Google Meet, Teams… Le lien n’est montré aux apprenants que 15 minutes avant le début. Avec un lien collé à la main, la présence est celle du clic sur « Rejoindre ».</span>
                            <span v-if="err('external_url')" class="err-t">{{ err('external_url') }}</span>
                        </div>
                        <div v-if="panel.type === 'live'" class="field">
                            <label for="l-live">Date et heure de début (GMT)</label>
                            <input id="l-live" v-model="lessonForm.live_starts_at" type="datetime-local" class="input" :class="{ 'is-err': err('live_starts_at') }" />
                            <span class="help">La durée ci-dessous fixe l’heure de fin. {{ lessonForm.auto_meeting ? 'La présence est relevée par la visioconférence après la séance.' : 'Rejoindre la séance pendant qu’elle a lieu valide la leçon (présence).' }}</span>
                            <span v-if="err('live_starts_at')" class="err-t">{{ err('live_starts_at') }}</span>
                        </div>
                        <div v-if="panel.type === 'live'" class="field">
                            <label for="l-replay">Replay (facultatif)</label>
                            <input id="l-replay" v-model="lessonForm.video_url" type="url" class="input" :class="{ 'is-err': err('video_url') }" placeholder="Lien YouTube ou Vimeo, à ajouter après la séance" />
                            <span v-if="err('video_url')" class="err-t">{{ err('video_url') }}</span>
                        </div>

                        <template v-if="panel.type === 'assignment'">
                            <div class="field"><label for="l-due">Date limite</label><input id="l-due" v-model="lessonForm.due_at" type="datetime-local" class="input" /></div>
                            <div class="field"><label for="l-gr">Notation</label><select id="l-gr" v-model="lessonForm.grading" class="select"><option value="score">Note sur 20</option><option value="pass_fail">Réussite / échec</option></select></div>
                            <div class="grid grid-cols-2 gap-3">
                                <div v-if="lessonForm.grading === 'score'" class="field"><label for="l-ps">Passage (/20)</label><input id="l-ps" v-model.number="lessonForm.pass_score" type="number" min="0" max="20" class="input" /></div>
                                <div class="field"><label for="l-mf">Fichiers max.</label><input id="l-mf" v-model.number="lessonForm.max_files" type="number" min="0" max="5" class="input" /></div>
                            </div>
                            <label class="check"><input v-model="lessonForm.allow_text" type="checkbox" /> Réponse texte autorisée</label>
                        </template>

                        <div v-if="panel.type !== 'quiz' && panel.type !== 'assignment'" class="field"><label for="l-dur">Durée (minutes)</label><input id="l-dur" v-model.number="lessonForm.duration_minutes" type="number" min="1" class="input" /></div>

                        <div v-if="panel.type !== 'quiz'" class="field">
                            <span class="lbl">Fichiers à télécharger</span>
                            <template v-if="panel.type === 'assignment'">
                                <span v-for="n in panel.lesson?.assignment?.attachments ?? []" :key="n" class="truncate text-[12px]">{{ n }}</span>
                            </template>
                            <template v-for="(n, i) in panel.lesson?.attachments ?? []" v-else :key="n + i">
                                <span v-if="!lessonForm.remove_attachments.includes(i)" class="flex items-center gap-2 rounded-lg bg-white px-2.5 py-1.5 text-[12px]">
                                    <span class="min-w-0 flex-1 truncate">{{ n }}</span>
                                    <button type="button" class="cursor-pointer bg-transparent p-0" :aria-label="`Retirer ${n}`" @click="lessonForm.remove_attachments.push(i)"><X class="size-3.5" aria-hidden="true" /></button>
                                </span>
                            </template>
                            <span v-for="(f, i) in lessonForm.attachments" :key="f.name + i" class="flex items-center gap-2 rounded-lg bg-white px-2.5 py-1.5 text-[12px]">
                                <span class="min-w-0 flex-1 truncate">{{ f.name }}</span>
                                <button type="button" class="cursor-pointer bg-transparent p-0" :aria-label="`Retirer ${f.name}`" @click="lessonForm.attachments.splice(i, 1)"><X class="size-3.5" aria-hidden="true" /></button>
                            </span>
                            <label class="btn btn-ghost btn-sm cursor-pointer bg-white">
                                <Paperclip class="size-3.5" aria-hidden="true" /> Joindre des fichiers
                                <input type="file" multiple accept=".pdf,.docx,.pptx,.xlsx,.jpg,.jpeg,.png" class="sr-only" @change="pickFiles" />
                            </label>
                        </div>

                        <div class="field"><label for="l-on">Ouvrir à partir du (GMT)</label><input id="l-on" v-model="lessonForm.available_on" type="datetime-local" class="input" /></div>
                        <div class="field"><label for="l-drip">ou X jours après l’inscription</label><input id="l-drip" v-model.number="lessonForm.drip_days" type="number" min="0" class="input" placeholder="Immédiat" /></div>
                        <label class="check"><input v-model="lessonForm.is_preview" type="checkbox" /> Aperçu gratuit</label>
                        <label class="check"><input v-model="lessonForm.is_required" type="checkbox" /> Obligatoire</label>
                    </aside>
                </div>

                <footer class="flex flex-wrap items-center justify-end gap-2.5 border-t border-line px-5 py-3.5">
                    <span v-if="lessonForm.hasErrors" class="err-t mr-auto" role="alert">{{ Object.values(lessonForm.errors)[0] }}</span>
                    <span v-else-if="lessonForm.progress" class="mr-auto text-[12px] muted">Envoi : {{ lessonForm.progress.percentage }} %</span>
                    <button type="button" class="btn btn-ghost btn-sm" @click="cancel">Annuler</button>
                    <button type="submit" class="btn btn-navy btn-sm" :disabled="lessonForm.processing">{{ panel.type === 'quiz' && !panel.lesson ? 'Créer et ajouter les questions' : 'Enregistrer' }}</button>
                </footer>
            </form>
        </dialog>
    </AppLayout>
</template>
