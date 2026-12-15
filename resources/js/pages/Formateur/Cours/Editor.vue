<script setup lang="ts">
import BuilderHeader from '@/components/cours/BuilderHeader.vue';
import type { Option } from '@/components/cours/types';
import RichText from '@/components/ui/RichText.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { Space } from '@/lib/navigation';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, CheckCircle2, Circle, ImagePlus, Plus, Save, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Étapes « Informations » et « Compléments » du constructeur de cours (CDC §8.2). */
interface CourseData {
    ulid: string;
    title: string;
    slug: string;
    subtitle: string | null;
    description: string | null;
    objectives: string[];
    prerequisites: string | null;
    audience: string | null;
    category_ulid: string | null;
    level: string;
    language: string;
    duration_minutes: number | null;
    price: number;
    compare_at_price: number | null;
    intro_video_url: string | null;
    visual_url: string | null;
    access_days: number | null;
    cohort_ulid: string | null;
    require_all_lessons: boolean;
    require_quizzes: boolean;
    require_assignments: boolean;
    recognition: string;
    is_featured: boolean;
    instructors: string[];
    status: string;
    status_label: string;
    status_tone: string;
    review_note: string | null;
    public_url: string;
    checks: { label: string; ok: boolean }[];
    can_submit: boolean;
    certificate_template_ulid: string | null;
    is_sequential: boolean;
    faq: { question: string; answer: string }[];
}
const props = defineProps<{
    space: Space;
    isStaff: boolean;
    course: CourseData | null;
    categories: Option[];
    levels: Option[];
    languages: Option[];
    recognitions: Option[];
    instructorOptions: Option[];
    cohortOptions: Option[];
    templateOptions: (Option & { kind: string })[];
    canPublish: boolean;
}>();
const c = props.course;

const settings = typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('onglet') === 'reglages';
const tab = c && settings ? 'reglages' : 'infos';

const form = useForm({
    title: c?.title ?? '',
    slug: c?.slug ?? '',
    subtitle: c?.subtitle ?? '',
    description: c?.description ?? '',
    objectives: c?.objectives.length ? [...c.objectives] : [''],
    prerequisites: c?.prerequisites ?? '',
    audience: c?.audience ?? '',
    category_ulid: c?.category_ulid ?? '',
    level: c?.level ?? 'beginner',
    language: c?.language ?? 'fr',
    duration_minutes: c?.duration_minutes ?? (null as number | null),
    price: c?.price ?? 0,
    compare_at_price: c?.compare_at_price ?? (null as number | null),
    intro_video_url: c?.intro_video_url ?? '',
    visual: null as File | null,
    access_days: c?.access_days ?? (null as number | null),
    cohort_ulid: c?.cohort_ulid ?? '',
    require_all_lessons: c?.require_all_lessons ?? true,
    require_quizzes: c?.require_quizzes ?? true,
    require_assignments: c?.require_assignments ?? true,
    recognition: c?.recognition ?? 'certificate',
    is_featured: c?.is_featured ?? false,
    instructors: [...(c?.instructors ?? [])],
    certificate_template_ulid: c?.certificate_template_ulid ?? '',
    is_sequential: c?.is_sequential ?? false,
    faq: (c?.faq ?? []).map((f) => ({ ...f })),
});
const err = (k: string) => (form.errors as Record<string, string>)[k];
const blank = (v: unknown) => (v === '' || v === undefined ? null : v);

function save(then?: () => void) {
    form.transform((d) => ({
        ...d,
        category_ulid: blank(d.category_ulid),
        cohort_ulid: blank(d.cohort_ulid),
        certificate_template_ulid: blank(d.certificate_template_ulid),
        intro_video_url: blank(d.intro_video_url),
        compare_at_price: blank(d.compare_at_price),
        duration_minutes: blank(d.duration_minutes),
        access_days: blank(d.access_days),
        objectives: d.objectives.filter((o) => o.trim() !== ''),
        ...(c ? { _method: 'put' } : {}),
    })).post(c ? route('formateur.courses.update', c.ulid) : route('formateur.courses.store'), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => {
            form.visual = null;
            form.defaults();
            then?.();
        },
        onError: () => window.scrollTo({ top: 0, behavior: 'smooth' }),
    });
}
const next = () => save(() => c && router.visit(route('formateur.courses.curriculum', c.ulid)));
const images = c ? route('formateur.courses.images', c.ulid) : undefined;
const medias = c ? route('formateur.courses.media', c.ulid) : undefined;
const templates = computed(() => props.templateOptions.filter((t) => t.kind === form.recognition));
const preview = ref<string | null>(c?.visual_url ?? null);
function pickImage(e: Event) {
    form.visual = (e.target as HTMLInputElement).files?.[0] ?? null;
    preview.value = form.visual ? URL.createObjectURL(form.visual) : (c?.visual_url ?? null);
}
/** Ajout rapide d'une catégorie (équipe) sans quitter l'éditeur ; la nouvelle catégorie est sélectionnée. */
const newCategory = ref('');
const addingCategory = ref(false);
function addCategory() {
    const name = newCategory.value.trim();
    if (!name || addingCategory.value) return;
    addingCategory.value = true;
    router.post(route('admin.courses.categories.store'), { name, description: '', parent: null, position: 0, is_active: true }, {
        preserveState: true,
        preserveScroll: true,
        only: ['categories', 'flash'],
        onSuccess: () => {
            const found = props.categories.find((o) => o.label === name);
            if (found) form.category_ulid = found.value;
            newCategory.value = '';
        },
        onFinish: () => (addingCategory.value = false),
    });
}
const errorList = computed(() => Object.values(form.errors));
</script>

<template>
    <AppLayout :space="space" :title="c ? (tab === 'infos' ? 'Informations du cours' : 'Compléments du cours') : 'Nouveau cours'" active="courses">
        <form class="flex flex-col gap-5" novalidate @submit.prevent="save()">
            <BuilderHeader v-if="c" :space="space" :active="tab" :course="c" :can-publish="canPublish" :save="save" :dirty="form.isDirty" :saving="form.processing" />
            <Link v-else :href="route('formateur.courses.index')" class="flex items-center gap-2 text-sm no-underline"><ArrowLeft class="size-4" aria-hidden="true" /> Mes cours</Link>
            <p v-if="c?.review_note" class="goldsoft p-4 text-sm"><b>Motif du refus :</b> {{ c.review_note }}</p>
            <ul v-if="errorList.length" class="m-0 rounded-xl border border-err/40 p-4 pl-8 text-sm text-err" role="alert"><li v-for="e in errorList" :key="e">{{ e }}</li></ul>

            <div class="flex flex-wrap items-start gap-6">
                <div class="flex min-w-0 flex-[3_1_560px] flex-col gap-5">
                    <section v-if="tab === 'infos'" class="card flex flex-col gap-5 p-6">
                        <div class="field">
                            <label for="t">Titre du cours</label>
                            <input id="t" v-model="form.title" class="input" :class="{ 'is-err': err('title') }" maxlength="150" />
                        </div>
                        <div class="field"><label for="sub">Résumé en une phrase</label><textarea id="sub" v-model="form.subtitle" class="textarea min-h-20" maxlength="250" rows="3" /></div>
                        <RichText id="desc" v-model="form.description" label="Description" :upload-url="images" :list-url="medias" />
                    </section>

                    <template v-else>
                        <section class="card flex flex-col gap-5 p-6">
                            <fieldset class="flex flex-col gap-2.5">
                                <legend class="lbl mb-1.5">Que vais-je apprendre ?</legend>
                                <div v-for="(o, i) in form.objectives" :key="i" class="flex items-center gap-2">
                                    <input v-model="form.objectives[i]" class="input flex-1" maxlength="250" :aria-label="`Objectif ${i + 1}`" placeholder="Ex. Rédiger les statuts d’une mutuelle" />
                                    <button type="button" class="icon-btn" :aria-label="`Retirer l’objectif ${i + 1}`" @click="form.objectives.splice(i, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
                                </div>
                                <button type="button" class="btn btn-ghost btn-sm self-start" @click="form.objectives.push('')"><Plus class="size-3.5" aria-hidden="true" /> Ajouter un objectif</button>
                            </fieldset>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div class="field"><label for="aud">Public visé</label><textarea id="aud" v-model="form.audience" class="textarea" /></div>
                                <div class="field"><label for="pre">Prérequis</label><textarea id="pre" v-model="form.prerequisites" class="textarea" /></div>
                            </div>
                        </section>
                        <section class="card flex flex-col gap-3 p-6">
                            <h2 class="text-[17px]">Questions fréquentes</h2>
                            <div v-for="(f, i) in form.faq" :key="i" class="soft flex items-start gap-2 p-3">
                                <span class="flex min-w-0 flex-1 flex-col gap-2">
                                    <input v-model="f.question" class="input" maxlength="250" placeholder="Question" :aria-label="`Question ${i + 1}`" />
                                    <textarea v-model="f.answer" class="textarea min-h-16" maxlength="2000" placeholder="Réponse" :aria-label="`Réponse ${i + 1}`" />
                                </span>
                                <button type="button" class="icon-btn" :aria-label="`Retirer la question ${i + 1}`" @click="form.faq.splice(i, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
                            </div>
                            <button v-if="form.faq.length < 20" type="button" class="btn btn-ghost btn-sm self-start" @click="form.faq.push({ question: '', answer: '' })"><Plus class="size-3.5" aria-hidden="true" /> Ajouter une question</button>
                        </section>
                    </template>

                    <div class="flex justify-end gap-2.5">
                        <button v-if="!c" type="submit" class="btn btn-navy" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Créer le cours</button>
                        <button v-else-if="tab === 'infos'" type="button" class="btn btn-navy" :disabled="form.processing" @click="next">Suivant : le programme <ArrowRight class="size-4" aria-hidden="true" /></button>
                        <button v-else type="submit" class="btn btn-navy" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer</button>
                    </div>
                </div>

                <aside class="flex flex-[1_1_300px] flex-col gap-5">
                    <section v-if="tab === 'infos'" class="card flex flex-col gap-4 p-5">
                        <div class="field">
                            <span class="lbl">Image du cours</span>
                            <label class="flex aspect-video cursor-pointer flex-col items-center justify-center gap-2 overflow-hidden rounded-xl border-2 border-dashed border-line bg-soft text-sm muted">
                                <img v-if="preview" :src="preview" alt="Vignette du cours" class="size-full object-cover" />
                                <template v-else><ImagePlus class="size-7" aria-hidden="true" /> Ajouter une image (2 Mo)</template>
                                <input type="file" accept="image/jpeg,image/png,image/webp" class="sr-only" @change="pickImage" />
                            </label>
                        </div>
                        <div class="field"><label for="vid">Vidéo de présentation</label><input id="vid" v-model="form.intro_video_url" type="url" class="input" placeholder="Lien YouTube ou Vimeo" /></div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="field"><label for="price">Prix (FCFA)</label><input id="price" v-model.number="form.price" type="number" min="0" step="500" class="input" /><span class="help">0 = gratuit</span></div>
                            <div class="field"><label for="old">Prix barré</label><input id="old" v-model.number="form.compare_at_price" type="number" min="0" step="500" class="input" placeholder="Aucun" /></div>
                        </div>
                        <div class="field"><label for="cat">Catégorie</label><select id="cat" v-model="form.category_ulid" class="select"><option value="">Aucune</option><option v-for="o in categories" :key="o.value" :value="o.value">{{ o.label }}</option></select>
                            <div v-if="isStaff" class="flex gap-2">
                                <input v-model="newCategory" class="input min-w-0 flex-1" maxlength="100" placeholder="Nouvelle catégorie" aria-label="Nom de la nouvelle catégorie" @keydown.enter.prevent="addCategory" />
                                <button type="button" class="btn btn-ghost btn-sm" :disabled="!newCategory.trim() || addingCategory" @click="addCategory"><Plus class="size-3.5" aria-hidden="true" /> Ajouter</button>
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="field"><label for="lvl">Niveau</label><select id="lvl" v-model="form.level" class="select"><option v-for="o in levels" :key="o.value" :value="o.value">{{ o.label }}</option></select></div>
                            <div class="field"><label for="lng">Langue</label><select id="lng" v-model="form.language" class="select"><option v-for="o in languages" :key="o.value" :value="o.value">{{ o.label }}</option></select></div>
                        </div>
                        <fieldset v-if="instructorOptions.length" class="flex flex-col gap-2">
                            <legend class="lbl mb-1.5">Formateurs</legend>
                            <label v-for="o in instructorOptions" :key="o.value" class="check"><input v-model="form.instructors" type="checkbox" :value="o.value" /> {{ o.label }}</label>
                        </fieldset>
                    </section>

                    <template v-else-if="c">
                        <section class="card flex flex-col gap-3.5 p-5">
                            <h2 class="text-[15px]">Certificat</h2>
                            <div class="field"><label for="rec">Document délivré</label><select id="rec" v-model="form.recognition" class="select" @change="form.certificate_template_ulid = ''"><option v-for="o in recognitions" :key="o.value" :value="o.value">{{ o.label }}</option></select></div>
                            <div class="field"><label for="tpl">Modèle</label><select id="tpl" v-model="form.certificate_template_ulid" class="select"><option value="">Modèle par défaut</option><option v-for="o in templates" :key="o.value" :value="o.value">{{ o.label }}</option></select></div>
                        </section>
                        <section class="card flex flex-col gap-3 p-5">
                            <h2 class="text-[15px]">Déroulement</h2>
                            <label class="check"><input v-model="form.is_sequential" type="checkbox" /> Suivre les leçons dans l’ordre</label>
                            <span class="lbl mt-1">Pour terminer, il faut</span>
                            <label class="check"><input v-model="form.require_all_lessons" type="checkbox" /> toutes les leçons obligatoires</label>
                            <label class="check"><input v-model="form.require_quizzes" type="checkbox" /> réussir les quiz</label>
                            <label class="check"><input v-model="form.require_assignments" type="checkbox" /> valider les devoirs</label>
                        </section>
                        <section class="card flex flex-col gap-3.5 p-5">
                            <h2 class="text-[15px]">Accès</h2>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="field"><label for="acc">Jours d’accès</label><input id="acc" v-model.number="form.access_days" type="number" min="1" class="input" placeholder="Illimité" /></div>
                                <div class="field"><label for="dur">Durée (min)</label><input id="dur" v-model.number="form.duration_minutes" type="number" min="1" class="input" /></div>
                            </div>
                            <div v-if="isStaff" class="field">
                                <label for="coh">Réservé à une cohorte</label>
                                <select id="coh" v-model="form.cohort_ulid" class="select"><option value="">Ouvert à tous</option><option v-for="o in cohortOptions" :key="o.value" :value="o.value">{{ o.label }}</option></select>
                            </div>
                            <label v-if="isStaff" class="check"><input v-model="form.is_featured" type="checkbox" /> Mettre en avant sur le site</label>
                        </section>
                        <section class="card flex flex-col gap-2 p-5 text-sm">
                            <b>Avant de publier</b>
                            <span v-for="k in c.checks" :key="k.label" class="flex items-center gap-2">
                                <CheckCircle2 v-if="k.ok" class="size-4 text-ok" aria-hidden="true" /><Circle v-else class="size-4 text-muted" aria-hidden="true" />
                                {{ k.label }}<span class="sr-only">{{ k.ok ? ' : fait' : ' : à faire' }}</span>
                            </span>
                        </section>
                    </template>
                </aside>
            </div>
        </form>
    </AppLayout>
</template>
