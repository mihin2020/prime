<script setup lang="ts">
import AnswerInput from '@/components/quiz/AnswerInput.vue';
import { useContentGuard } from '@/lib/contentGuard';
import { blankAnswer, isAnswered, type Answer, type QuizQuestion } from '@/components/quiz/types';
import { videoEmbed } from '@/lib/video';
import LessonIcon from '@/components/cours/LessonIcon.vue';
import type { CurriculumChapter, CurriculumLesson } from '@/components/cours/types';
import { fileSize, minutesLabel } from '@/components/cours/types';
import FlashToasts from '@/components/ui/FlashToasts.vue';
import { formatDate } from '@/lib/format';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    ChevronDown,
    Circle,
    Clock,
    Download,
    ExternalLink, Video,
    FileText,
    Lock,
    PanelRightClose,
    PanelRightOpen,
    Paperclip,
    Timer,
    Upload,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';

/** Lecteur de cours plein écran (CDC §8.7, maquettes ApprenantLecteur et ApprenantQuiz). */
interface QuizResult {
    ulid: string;
    score: number | null;
    max_score: number | null;
    percent: number | null;
    passed: boolean | null;
    correction: { prompt: string; correct: boolean | null; given: string[]; expected: string[]; explanation: string | null; mark?: string | null }[] | null;
}
interface FileRef {
    name: string;
    size: number;
    url: string | null;
}
interface Lesson {
    ulid: string;
    title: string;
    type: string;
    type_label: string;
    summary: string | null;
    duration: string | null;
    completed: boolean;
    auto_complete: boolean;
    content: string | null;
    video_embed: string | null;
    video_file_url: string | null;
    document: FileRef | null;
    attachments: FileRef[];
    external_url: string | null;
    live_starts_at: string | null;
    live: { state: 'upcoming' | 'open' | 'ended'; starts_at: string; ends_at: string; can_join: boolean; join_url: string; replay_embed: string | null; recording_url: string | null; tracked: boolean; threshold: number | null; can_catch_up: boolean } | null;
    quiz: {
        instructions: string | null;
        pass_percent: number;
        layout: string;
        hide_previous: boolean;
        hide_question_number: boolean;
        max_attempts: number | null;
        attempts_used: number;
        attempts_left: number | null;
        time_limit_minutes: number | null;
        questions_count: number;
        passed: boolean;
        open_attempt: { ulid: string; expires_at: string | null; questions: QuizQuestion[] } | null;
        last_result: QuizResult | null;
    } | null;
    assignment: {
        instructions: string | null;
        due_at: string | null;
        grading: string;
        grading_label: string;
        pass_score: number;
        allow_text: boolean;
        max_files: number;
        attachments: FileRef[];
        submission: {
            status: string;
            status_label: string;
            status_tone: string;
            content: string | null;
            files: FileRef[];
            submitted_at: string;
            is_late: boolean;
            score: number | null;
            passed: boolean | null;
            feedback: string | null;
            attempt: number;
        } | null;
        can_submit: boolean;
    } | null;
}

const props = defineProps<{
    course: { ulid: string; slug: string; title: string; progress: number; completed: boolean; recognition: string; url: string };
    curriculum: CurriculumChapter[];
    lesson: Lesson;
    chapterTitle: string | null;
    neighbours: { prev: string | null; next: string | null };
    note: string | null;
    mode: 'learner' | 'preview' | 'staff';
    enrolled: boolean;
}>();

const sidebar = ref(true);
const tab = ref<'apercu' | 'ressources' | 'notes'>('apercu');
const openChapters = ref<string[]>(props.curriculum.filter((c) => c.lessons.some((l) => l.ulid === props.lesson.ulid)).map((c) => c.ulid));
const position = computed(() => props.curriculum.flatMap((c) => c.lessons).find((l) => l.ulid === props.lesson.ulid));
const resourcesCount = computed(() => (props.lesson.document ? 1 : 0) + props.lesson.attachments.length + (props.lesson.assignment?.attachments.length ?? 0));

function lessonHref(l: CurriculumLesson): string | null {
    if (props.mode === 'preview') return l.is_preview ? route('cours.preview', [props.course.slug, l.ulid]) : null;
    return l.state === 'open' ? route('apprenant.courses.learn', [props.course.ulid, l.ulid]) : null;
}
const navHref = (ulid: string | null) => (ulid && props.mode !== 'preview' ? route('apprenant.courses.learn', [props.course.ulid, ulid]) : null);
function toggleChapter(ulid: string) {
    openChapters.value = openChapters.value.includes(ulid) ? openChapters.value.filter((u) => u !== ulid) : [...openChapters.value, ulid];
}

const completing = ref(false);
/** Après « Rejoindre », la présence est enregistrée côté serveur : on rafraîchit l'état de la leçon. */
function refreshSoon() {
    setTimeout(() => router.reload({ only: ['lesson', 'course', 'curriculum'] }), 2000);
}

function complete() {
    completing.value = true;
    router.post(route('apprenant.courses.lessons.complete', [props.course.ulid, props.lesson.ulid]), {}, { preserveScroll: true, onFinish: () => (completing.value = false) });
}

// ---- Notes personnelles ----
const noteForm = useForm({ body: props.note ?? '' });
const saveNote = () => noteForm.put(route('apprenant.courses.lessons.note', [props.course.ulid, props.lesson.ulid]), { preserveScroll: true });

// ---- Protection du contenu (apprenants et aperçus, pas l'équipe) ----
const viewer = (usePage().props as unknown as { auth: { user: { name: string; email: string } | null } }).auth.user;
const guarded = computed(() => props.mode !== 'staff');
const { hidden, watermark } = useContentGuard(
    () => guarded.value,
    () => (viewer ? `${viewer.name} · ${viewer.email}` : null),
);

// ---- Quiz ----
const attempt = computed(() => props.lesson.quiz?.open_attempt ?? null);
const answers = reactive<Record<string, Answer>>({});
const current = ref(0);
const fullPage = computed(() => props.lesson.quiz?.layout === 'full');
const remaining = ref<number | null>(null);
let timer: ReturnType<typeof setInterval> | undefined;
const answered = (q: QuizQuestion) => isAnswered(q, answers[q.ulid] ?? null);

function startQuiz() {
    router.post(route('apprenant.courses.quiz.start', [props.course.ulid, props.lesson.ulid]), {}, { preserveScroll: true });
}
const submitting = ref(false);
function submitQuiz() {
    if (!attempt.value || submitting.value) return;
    submitting.value = true;
    router.post(route('apprenant.courses.quiz.submit', attempt.value.ulid), { answers: { ...answers } }, { preserveScroll: true, onFinish: () => (submitting.value = false) });
}
// À chaque nouvelle tentative : réponses vides, première question, chronomètre relancé.
watch(
    () => attempt.value?.ulid,
    () => {
        clearInterval(timer);
        remaining.value = null;
        current.value = 0;
        Object.keys(answers).forEach((k) => delete answers[k]);
        for (const q of attempt.value?.questions ?? []) answers[q.ulid] = blankAnswer(q);
        const exp = attempt.value?.expires_at;
        if (!exp) return;
        const tick = () => {
            remaining.value = Math.max(0, Math.floor((new Date(exp).getTime() - Date.now()) / 1000));
            if (remaining.value === 0) {
                clearInterval(timer);
                submitQuiz(); // Envoi automatique à échéance (le serveur revérifie le temps).
            }
        };
        timer = setInterval(tick, 1000);
        tick();
    },
    { immediate: true },
);
onBeforeUnmount(() => clearInterval(timer));
const clock = computed(() => (remaining.value === null ? '' : `${String(Math.floor(remaining.value / 60)).padStart(2, '0')}:${String(remaining.value % 60).padStart(2, '0')}`));

// ---- Devoir ----
const work = useForm({ content: props.lesson.assignment?.submission?.content ?? '', files: [] as File[] });
function onFiles(e: Event) {
    work.files = Array.from((e.target as HTMLInputElement).files ?? []);
}
function submitWork() {
    work.post(route('apprenant.courses.assignments.submit', [props.course.ulid, props.lesson.ulid]), { preserveScroll: true, forceFormData: true, onSuccess: () => (work.files = []) });
}
const workErrors = computed(() => Object.entries(work.errors as Record<string, string>).filter(([k]) => k.startsWith('files')).map(([, v]) => v));
</script>

<template>
    <Head :title="`${lesson.title} · ${course.title}`" />
    <div class="min-h-screen bg-white" :class="{ guarded, 'guarded-hidden': hidden }">
        <div v-if="watermark" class="watermark" :style="watermark" aria-hidden="true" />
        <header class="bg-navy-900 text-white">
            <div class="flex min-h-16 flex-wrap items-center gap-[18px] px-4 py-2 sm:px-6">
                <Link :href="mode === 'preview' ? course.url : route('apprenant.courses.index')" class="flex items-center gap-2 text-sm text-white no-underline hover:text-gold-100">
                    <ArrowLeft class="size-4" aria-hidden="true" /> {{ mode === 'preview' ? 'Fiche du cours' : 'Mes cours' }}
                </Link>
                <span class="hidden h-6 w-px bg-[#16375e] sm:block" aria-hidden="true" />
                <b class="min-w-0 flex-1 truncate text-[15px] text-white">{{ course.title }}</b>
                <span v-if="mode === 'learner'" class="flex items-center gap-2.5 text-[12px] text-[#c9d5e6]">
                    Progression {{ course.progress }} %
                    <span class="bar w-[140px] bg-[#16375e]" role="progressbar" :aria-valuenow="course.progress" aria-valuemin="0" aria-valuemax="100"><span class="bg-gold" :style="{ width: `${course.progress}%` }" /></span>
                </span>
                <span v-if="course.completed" class="chip c-gold">{{ course.recognition }} disponible</span>
                <span v-if="mode === 'staff'" class="chip c-info">Prévisualisation équipe</span>
                <button type="button" class="btn btn-sm border-[#2a5283] text-white" :aria-expanded="sidebar" aria-controls="curriculum" @click="sidebar = !sidebar">
                    <component :is="sidebar ? PanelRightClose : PanelRightOpen" class="size-4" aria-hidden="true" /> <span class="hidden sm:inline">Contenu du cours</span>
                </button>
            </div>
        </header>

        <div class="flex flex-wrap items-start">
            <main id="contenu" class="flex min-w-0 flex-[999_1_640px] flex-col gap-5 p-4 sm:p-6">
                <p v-if="mode === 'preview'" class="goldsoft p-3.5 text-sm">
                    Aperçu gratuit. <Link :href="course.url">Inscrivez-vous</Link> pour accéder à toutes les leçons.
                </p>

                <!-- Contenu principal selon le type -->
                <div v-if="lesson.video_embed" class="aspect-video overflow-hidden rounded-[18px] bg-[#0f2e52]">
                    <iframe :src="lesson.video_embed" :title="lesson.title" class="size-full" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen />
                </div>
                <video v-else-if="lesson.video_file_url" :src="lesson.video_file_url" controls controlslist="nodownload" preload="metadata" class="aspect-video w-full rounded-[18px] bg-[#0f2e52]" @contextmenu.prevent>
                    Votre navigateur ne lit pas cette vidéo.
                </video>
                <div v-else-if="lesson.type === 'video'" class="flex aspect-video items-center justify-center rounded-[18px] bg-[#0f2e52] p-6 text-center text-sm text-[#c9d5e6]">
                    Connectez-vous pour lire cette vidéo.
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <span class="text-[12px] muted">{{ chapterTitle }} · Leçon {{ position?.number }} · {{ lesson.type_label }}<template v-if="lesson.duration"> · {{ lesson.duration }}</template></span>
                        <h1 class="mt-1 text-[22px]">{{ lesson.title }}</h1>
                    </div>
                    <div class="flex flex-wrap gap-2.5">
                        <Link v-if="navHref(neighbours.prev)" :href="navHref(neighbours.prev)!" class="btn btn-ghost btn-sm"><ArrowLeft class="size-3.5" aria-hidden="true" /> Précédente</Link>
                        <template v-if="mode === 'learner'">
                            <span v-if="lesson.completed" class="btn btn-sm cursor-default border-ok text-ok"><CheckCircle2 class="size-3.5" aria-hidden="true" /> Terminée</span>
                            <button v-else-if="!lesson.auto_complete && (!lesson.live || (lesson.live.state === 'ended' && lesson.live.can_catch_up))" type="button" class="btn btn-navy btn-sm" :disabled="completing" @click="complete">
                                <CheckCircle2 class="size-3.5" aria-hidden="true" /> Marquer comme terminée
                            </button>
                        </template>
                        <Link v-if="navHref(neighbours.next)" :href="navHref(neighbours.next)!" class="btn btn-gold btn-sm">Suivante <ArrowRight class="size-3.5" aria-hidden="true" /></Link>
                    </div>
                </div>

                <!-- Lecture : contenu filtré par Purify côté serveur -->
                <article v-if="lesson.content" class="card p-6 text-[15px] leading-relaxed [&_h2]:mb-2 [&_h2]:text-lg [&_h3]:mb-2 [&_h3]:text-[17px] [&_h3]:font-semibold [&_img]:my-3 [&_img]:h-auto [&_img]:max-w-full [&_img]:rounded-xl [&_blockquote]:my-3 [&_blockquote]:border-l-[3px] [&_blockquote]:border-gold [&_blockquote]:bg-gold-50 [&_blockquote]:px-4 [&_blockquote]:py-2.5 [&_li]:mb-1 [&_ol]:list-decimal [&_ol]:pl-5 [&_p]:mb-3 [&_ul]:list-disc [&_ul]:pl-5" v-html="lesson.content" />

                <!-- Classe en direct : le lien ne part jamais au navigateur, on passe par « Rejoindre » (présence enregistrée) -->
                <section v-if="lesson.live" class="card flex flex-col gap-4 p-6 text-sm">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="grid size-12 flex-none place-items-center rounded-full bg-navy-100 text-navy"><Video class="size-6" aria-hidden="true" /></span>
                        <span class="min-w-0 flex-1">
                            <b class="block text-[16px]">Classe en direct</b>
                            <span class="muted">Le {{ formatDate(lesson.live.starts_at, { dateStyle: 'full' }) }}, de {{ formatDate(lesson.live.starts_at, { timeStyle: 'short' }) }} à {{ formatDate(lesson.live.ends_at, { timeStyle: 'short' }) }} (GMT)</span>
                        </span>
                        <span v-if="lesson.live.state === 'open'" class="chip c-ok">En cours</span>
                        <span v-else-if="lesson.live.state === 'upcoming'" class="chip c-gold">À venir</span>
                        <span v-else class="chip">Terminée</span>
                    </div>
                    <p v-if="lesson.live.state === 'upcoming'" class="m-0 muted">Le bouton « Rejoindre » apparaît 15 minutes avant le début.</p>
                    <div v-if="lesson.live.can_join" class="flex flex-wrap items-center gap-3">
                        <a :href="lesson.live.join_url" target="_blank" rel="noopener noreferrer" class="btn btn-navy" @click="refreshSoon"><ExternalLink class="size-4" aria-hidden="true" /> Rejoindre la séance</a>
                        <span class="muted">{{ lesson.live.tracked ? `Votre présence est relevée automatiquement : restez au moins ${lesson.live.threshold} % de la séance, avec le même nom que sur la plateforme.` : 'Votre présence est enregistrée quand vous rejoignez.' }}</span>
                    </div>
                    <template v-if="lesson.live.state === 'ended'">
                        <div v-if="lesson.live.replay_embed" class="aspect-video overflow-hidden rounded-[18px] bg-[#0f2e52]">
                            <iframe :src="lesson.live.replay_embed" :title="`Replay : ${lesson.title}`" class="size-full" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen />
                        </div>
                        <a v-else-if="lesson.live.recording_url" :href="lesson.live.recording_url" target="_blank" rel="noopener noreferrer" class="btn btn-ghost btn-sm self-start"><ExternalLink class="size-3.5" aria-hidden="true" /> Voir l’enregistrement</a>
                        <p v-else class="m-0 muted">La séance est terminée. Le replay sera ajouté ici dès qu’il est disponible.</p>
                        <p v-if="lesson.live.tracked && !lesson.completed" class="m-0 muted">{{ lesson.live.can_catch_up ? 'Si vous n’avez pas pu suivre la séance, revoyez le replay puis marquez la leçon comme terminée.' : 'Votre présence est relevée automatiquement après la séance.' }}</p>
                    </template>
                </section>

                <div v-if="videoEmbed(lesson.external_url)" class="media-embed !m-0">
                    <iframe :src="videoEmbed(lesson.external_url)!" :title="lesson.title" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen />
                </div>
                <div v-else-if="lesson.external_url" class="card flex flex-wrap items-center gap-3 p-5 text-sm">
                    <span class="flex-1">
                        <b class="block">{{ lesson.type === 'live' ? 'Séance en direct' : 'Ressource externe' }}</b>
                        <span v-if="lesson.live_starts_at" class="muted">Le {{ formatDate(lesson.live_starts_at, { dateStyle: 'full', timeStyle: 'short' }) }} (GMT)</span>
                    </span>
                    <a :href="lesson.external_url" target="_blank" rel="noopener noreferrer" class="btn btn-navy btn-sm"><ExternalLink class="size-3.5" aria-hidden="true" /> {{ lesson.type === 'live' ? 'Rejoindre la séance' : 'Ouvrir le lien' }}</a>
                </div>

                <div v-if="lesson.document" class="card flex flex-wrap items-center gap-3 p-5 text-sm">
                    <FileText class="size-5 text-navy" aria-hidden="true" />
                    <span class="flex-1"><b>{{ lesson.document.name }}</b> <span class="muted">· {{ fileSize(lesson.document.size) }}</span></span>
                    <a v-if="lesson.document.url" :href="lesson.document.url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><Download class="size-3.5" aria-hidden="true" /> Ouvrir</a>
                </div>

                <!-- Quiz (§9.1) -->
                <section v-if="lesson.quiz" class="flex flex-col gap-4">
                    <form v-if="attempt" class="card flex flex-col gap-5 p-6" @submit.prevent="submitQuiz">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span><span class="text-[12px] muted">Quiz · {{ lesson.title }}</span><br /><b v-if="!fullPage && !lesson.quiz.hide_question_number">Question {{ current + 1 }} sur {{ attempt.questions.length }}</b><b v-else>{{ attempt.questions.length }} questions</b></span>
                            <span v-if="remaining !== null" class="chip c-warn" role="timer" aria-live="off"><Timer class="size-3.5" aria-hidden="true" /> {{ clock }} restantes</span>
                        </div>
                        <div v-if="!fullPage" class="bar"><span :style="{ width: `${(100 * (current + 1)) / attempt.questions.length}%` }" /></div>
                        <template v-for="(q, i) in attempt.questions" :key="q.ulid">
                            <fieldset v-show="fullPage || i === current" class="flex flex-col gap-3 border-0 p-0" :class="{ 'border-b border-line pb-5': fullPage && i < attempt.questions.length - 1 }">
                                <legend class="mb-2 text-[16px] font-semibold"><template v-if="fullPage && !lesson.quiz.hide_question_number">{{ i + 1 }}. </template>{{ q.prompt }}</legend>
                                <span class="tag self-start">{{ q.type_label }} · {{ q.points }} point(s)</span>
                                <AnswerInput v-if="answers[q.ulid] !== undefined" v-model="answers[q.ulid]" :q="q" />
                            </fieldset>
                        </template>
                        <div v-if="fullPage" class="flex justify-end">
                            <button type="submit" class="btn btn-gold btn-sm" :disabled="submitting">Terminer le quiz</button>
                        </div>
                        <div v-else class="flex flex-wrap gap-2.5" :class="lesson.quiz.hide_previous ? 'justify-end' : 'justify-between'">
                            <button v-if="!lesson.quiz.hide_previous" type="button" class="btn btn-ghost btn-sm" :disabled="current === 0" @click="current--"><ArrowLeft class="size-3.5" aria-hidden="true" /> Précédente</button>
                            <button v-if="current < attempt.questions.length - 1" type="button" class="btn btn-navy btn-sm" @click="current++">Suivante <ArrowRight class="size-3.5" aria-hidden="true" /></button>
                            <button v-else type="submit" class="btn btn-gold btn-sm" :disabled="submitting">Terminer le quiz</button>
                        </div>
                        <nav v-if="!fullPage && !lesson.quiz.hide_previous && !lesson.quiz.hide_question_number" class="flex flex-wrap gap-2" aria-label="Navigation dans le quiz">
                            <button v-for="(q, i) in attempt.questions" :key="q.ulid" type="button" class="stepdot" :class="{ on: i === current, done: i !== current && answered(q) }" :aria-label="`Question ${i + 1}`" @click="current = i">{{ i + 1 }}</button>
                        </nav>
                    </form>

                    <div v-else class="card flex flex-col gap-3 p-6">
                        <div v-if="lesson.quiz.instructions" class="text-sm" v-html="lesson.quiz.instructions" />
                        <ul class="m-0 flex list-none flex-wrap gap-x-6 gap-y-1 p-0 text-sm muted">
                            <li>{{ lesson.quiz.questions_count }} questions</li>
                            <li>Note de passage {{ lesson.quiz.pass_percent }} %</li>
                            <li v-if="lesson.quiz.time_limit_minutes"><Clock class="inline size-3.5" aria-hidden="true" /> {{ lesson.quiz.time_limit_minutes }} min</li>
                            <li>Tentatives : {{ lesson.quiz.attempts_used }}{{ lesson.quiz.max_attempts ? ` sur ${lesson.quiz.max_attempts}` : ' (illimitées)' }}</li>
                        </ul>
                        <button v-if="mode === 'learner' && lesson.quiz.attempts_left !== 0" type="button" class="btn btn-navy btn-sm self-start" @click="startQuiz">
                            {{ lesson.quiz.attempts_used ? 'Nouvelle tentative' : 'Commencer le quiz' }}
                        </button>
                        <p v-else-if="mode === 'learner'" class="text-sm muted">Vous avez utilisé toutes vos tentatives.</p>
                    </div>

                    <section v-if="!attempt && lesson.quiz.last_result" class="card flex flex-col gap-3.5 p-6">
                        <span class="tag self-start">Dernier résultat</span>
                        <div class="flex items-baseline gap-3">
                            <template v-if="lesson.quiz.last_result.passed !== null">
                                <b class="text-[33px]" :class="lesson.quiz.last_result.passed ? 'text-ok' : 'text-err'">{{ lesson.quiz.last_result.percent }} %</b>
                                <span class="muted">{{ lesson.quiz.last_result.score }}/{{ lesson.quiz.last_result.max_score }} pts</span>
                            </template>
                        </div>
                        <h2 class="text-[19px]">{{ lesson.quiz.last_result.passed === null ? 'En attente de correction par votre formateur' : lesson.quiz.last_result.passed ? 'Quiz réussi !' : 'Quiz non réussi' }}</h2>
                        <div v-for="(c, i) in lesson.quiz.last_result.correction ?? []" :key="i" class="soft flex gap-3 p-3.5 text-sm">
                            <CheckCircle2 v-if="c.correct" class="size-4 flex-none text-ok" aria-label="Bonne réponse" />
                            <Clock v-else-if="c.correct === null" class="size-4 flex-none text-muted" aria-label="En attente de correction" />
                            <Circle v-else class="size-4 flex-none text-err" aria-label="Réponse incorrecte" />
                            <span>
                                <b>{{ c.prompt }}</b><br />
                                Votre réponse : « {{ c.given.join(', ') || '—' }} »<template v-if="c.correct === false && c.expected.length"> · Bonne réponse : « {{ c.expected.join(', ') }} »</template><template v-if="c.mark"> · {{ c.mark }} point(s)</template>
                                <span v-if="c.explanation" class="block muted">{{ c.explanation }}</span>
                            </span>
                        </div>
                    </section>
                </section>

                <!-- Devoir (§9.2) -->
                <section v-if="lesson.assignment" class="flex flex-col gap-4">
                    <div class="card flex flex-col gap-3 p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-[19px]">Consignes</h2>
                            <span v-if="lesson.assignment.due_at" class="chip c-warn">À rendre le {{ formatDate(lesson.assignment.due_at) }}</span>
                        </div>
                        <div v-if="lesson.assignment.instructions" class="text-sm [&_p]:mb-2" v-html="lesson.assignment.instructions" />
                        <p class="text-[12px] muted">{{ lesson.assignment.grading_label }}<template v-if="lesson.assignment.grading === 'score'">, réussite à {{ lesson.assignment.pass_score }}/20</template>.</p>
                    </div>

                    <div v-if="lesson.assignment.submission" class="card flex flex-col gap-2.5 p-6 text-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <b>Ma remise n° {{ lesson.assignment.submission.attempt }}</b>
                            <span class="chip" :class="lesson.assignment.submission.status_tone">{{ lesson.assignment.submission.status_label }}</span>
                        </div>
                        <span class="muted">Remise le {{ formatDate(lesson.assignment.submission.submitted_at, { dateStyle: 'long', timeStyle: 'short' }) }}<template v-if="lesson.assignment.submission.is_late"> · en retard</template></span>
                        <p v-if="lesson.assignment.submission.content" class="soft p-3.5 whitespace-pre-line">{{ lesson.assignment.submission.content }}</p>
                        <a v-for="f in lesson.assignment.submission.files" :key="f.name" :href="f.url ?? '#'" class="flex items-center gap-2"><Paperclip class="size-3.5" aria-hidden="true" /> {{ f.name }} · {{ fileSize(f.size) }}</a>
                        <div v-if="lesson.assignment.submission.status !== 'submitted'" class="goldsoft p-3.5">
                            <b v-if="lesson.assignment.submission.score !== null">Note : {{ lesson.assignment.submission.score }}/20 · </b>
                            <b v-if="lesson.assignment.submission.passed !== null">{{ lesson.assignment.submission.passed ? 'Validé' : 'Non validé' }}</b>
                            <p v-if="lesson.assignment.submission.feedback" class="mt-1 whitespace-pre-line">{{ lesson.assignment.submission.feedback }}</p>
                        </div>
                    </div>

                    <form v-if="lesson.assignment.can_submit" class="card flex flex-col gap-4 p-6" @submit.prevent="submitWork">
                        <h2 class="text-[19px]">{{ lesson.assignment.submission ? 'Remettre une nouvelle version' : 'Remettre le devoir' }}</h2>
                        <div v-if="lesson.assignment.allow_text" class="field">
                            <label for="work-content">Votre réponse</label>
                            <textarea id="work-content" v-model="work.content" class="textarea min-h-36" maxlength="20000" placeholder="Saisissez votre réponse…" />
                            <span v-if="work.errors.content" class="err-t">{{ work.errors.content }}</span>
                        </div>
                        <div class="field">
                            <label for="work-files">Fichiers</label>
                            <label for="work-files" class="flex cursor-pointer flex-col items-center gap-1.5 rounded-[14px] border-2 border-dashed border-navy-100 p-6 text-center text-sm">
                                <Upload class="size-5 text-navy" aria-hidden="true" />
                                <b class="font-medium">Choisissez vos fichiers</b>
                                <span class="help">PDF, DOCX, JPG ou PNG · 10 Mo max · {{ lesson.assignment.max_files }} fichier(s)</span>
                            </label>
                            <input id="work-files" type="file" multiple accept=".pdf,.docx,.jpg,.jpeg,.png" class="sr-only" @change="onFiles" />
                            <span v-for="f in work.files" :key="f.name" class="soft flex items-center gap-2 px-3.5 py-2 text-[12px]"><Paperclip class="size-3.5" aria-hidden="true" /> {{ f.name }} · {{ fileSize(f.size) }}</span>
                            <span v-for="e in workErrors" :key="e" class="err-t">{{ e }}</span>
                        </div>
                        <button type="submit" class="btn btn-navy self-start" :disabled="work.processing">Remettre le devoir</button>
                    </form>
                </section>

                <nav class="tabs self-start" aria-label="Onglets de la leçon">
                    <button type="button" :class="{ on: tab === 'apercu' }" @click="tab = 'apercu'">Aperçu</button>
                    <button type="button" :class="{ on: tab === 'ressources' }" @click="tab = 'ressources'">Ressources ({{ resourcesCount }})</button>
                    <button v-if="mode === 'learner'" type="button" :class="{ on: tab === 'notes' }" @click="tab = 'notes'">Mes notes</button>
                </nav>
                <section v-if="tab === 'apercu'" class="text-sm">
                    <p v-if="lesson.summary">{{ lesson.summary }}</p>
                    <p v-else class="muted">Aucun résumé pour cette leçon.</p>
                </section>
                <section v-else-if="tab === 'ressources'" class="flex flex-col gap-2 text-sm">
                    <p v-if="!resourcesCount" class="muted">Aucune ressource jointe.</p>
                    <a v-if="lesson.document?.url" :href="lesson.document.url" target="_blank" rel="noopener" class="flex items-center gap-2"><Download class="size-3.5" aria-hidden="true" /> {{ lesson.document.name }}</a>
                    <a v-for="f in [...lesson.attachments, ...(lesson.assignment?.attachments ?? [])]" :key="f.name" :href="f.url ?? '#'" class="flex items-center gap-2"><Download class="size-3.5" aria-hidden="true" /> {{ f.name }} · {{ fileSize(f.size) }}</a>
                </section>
                <form v-else class="flex flex-col gap-2.5" @submit.prevent="saveNote">
                    <label for="note" class="lbl">Ma note personnelle sur cette leçon (visible par moi seul)</label>
                    <textarea id="note" v-model="noteForm.body" class="textarea min-h-32" maxlength="5000" />
                    <button type="submit" class="btn btn-navy btn-sm self-start" :disabled="noteForm.processing">Enregistrer la note</button>
                </form>
            </main>

            <aside v-show="sidebar" id="curriculum" class="flex min-h-[calc(100vh-64px)] flex-[1_1_340px] flex-col gap-3 border-l border-line bg-soft p-4 sm:p-6" aria-label="Contenu du cours">
                <h2 class="text-[19px]">Contenu du cours</h2>
                <div v-for="c in curriculum" :key="c.ulid" class="card overflow-hidden" :class="{ 'border-navy': openChapters.includes(c.ulid) }">
                    <button type="button" class="flex w-full items-center justify-between gap-2 bg-transparent px-4 py-3.5 text-left" :class="{ 'bg-navy-50': openChapters.includes(c.ulid) }" :aria-expanded="openChapters.includes(c.ulid)" @click="toggleChapter(c.ulid)">
                        <span><b class="text-sm" :class="{ 'text-navy': openChapters.includes(c.ulid) }">{{ c.number }}. {{ c.title }}</b><br /><span class="text-[12px] muted">{{ c.done }}/{{ c.lessons.length }}{{ c.minutes ? ` · ${minutesLabel(c.minutes)}` : '' }}</span></span>
                        <CheckCircle2 v-if="c.lessons.length && c.done === c.lessons.length" class="size-4 text-ok" aria-label="Chapitre terminé" />
                        <ChevronDown v-else class="size-4" :class="{ 'rotate-180': openChapters.includes(c.ulid) }" aria-hidden="true" />
                    </button>
                    <ul v-if="openChapters.includes(c.ulid)" class="m-0 list-none p-0 text-[13px]">
                        <li v-for="l in c.lessons" :key="l.ulid" class="border-t border-line" :class="{ 'bg-gold-50 font-semibold': l.ulid === lesson.ulid }">
                            <component :is="lessonHref(l) ? Link : 'span'" :href="lessonHref(l) ?? undefined" class="flex items-center gap-2.5 px-4 py-3 text-ink no-underline" :aria-current="l.ulid === lesson.ulid ? 'page' : undefined">
                                <CheckCircle2 v-if="l.completed" class="size-4 flex-none text-ok" aria-label="Terminée" />
                                <Lock v-else-if="!lessonHref(l)" class="size-4 flex-none text-muted" :aria-label="l.state === 'drip' && l.available_at ? `Disponible le ${formatDate(l.available_at)}` : l.state === 'sequence' ? 'À ouvrir après les leçons précédentes' : 'Verrouillée'" />
                                <LessonIcon v-else :type="l.type" :class="l.ulid === lesson.ulid ? 'text-gold-700' : 'text-muted'" />
                                <span class="flex-1">{{ l.number }}. {{ l.title }}</span>
                                <span v-if="l.state === 'drip' && l.available_at" class="text-[11px] muted">le {{ formatDate(l.available_at, { day: 'numeric', month: 'short' }) }}</span>
                                <span v-else-if="l.duration" class="muted">{{ l.duration }}</span>
                            </component>
                        </li>
                    </ul>
                </div>
            </aside>
        </div>
        <FlashToasts />
    </div>
</template>
