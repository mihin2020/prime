<script setup lang="ts">
import Pager from '@/components/ui/Pager.vue';
import { usePager } from '@/composables/usePager';
import NewCourseButton from '@/components/cours/NewCourseButton.vue';
import type { Option } from '@/components/cours/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Check, Eye, Pencil, RotateCcw, Star, Trash2, Users, X } from 'lucide-vue-next';
import { ref } from 'vue';

/** Administration des cours : validation, statuts, packs, référentiels, avis, corbeille (CDC §8, §11). */
interface CourseRow {
    ulid: string;
    title: string;
    slug: string;
    category: string | null;
    instructors: string;
    lessons_count: number;
    students_count: number;
    price_label: string;
    status: string;
    status_label: string;
    status_tone: string;
    is_featured: boolean;
    cohort_only: boolean;
    submitted_at: string | null;
    deleted_at: string | null;
    url: string;
}
interface Category {
    ulid: string;
    name: string;
    slug: string;
    description: string | null;
    parent: string | null;
    parent_name: string | null;
    position: number;
    is_active: boolean;
    courses_count: number;
}
interface Bundle {
    ulid: string;
    title: string;
    slug: string;
    description: string | null;
    price: number;
    status: string;
    status_label: string;
    courses: string[];
    course_titles: string[];
    total: number;
    url: string;
}
const props = defineProps<{
    tab: string;
    counts: Record<string, number>;
    courses: CourseRow[];
    categories: Category[];
    bundles: Bundle[];
    courseOptions: Option[];
    reviews: { ulid: string; rating: number; comment: string | null; author: string; course: string | null; status: string; status_label: string; status_tone: string; date: string | null }[];
}>();

const tabs = [
    { key: 'tous', label: 'Tous les cours' },
    { key: 'validation', label: 'À valider' },
    { key: 'packs', label: 'Packs' },
    { key: 'referentiels', label: 'Catégories' },
    { key: 'avis', label: 'Avis à modérer' },
    { key: 'corbeille', label: 'Corbeille' },
];
const keep = { preserveScroll: true };

// ---- Cours ----
const approve = (c: CourseRow) => router.post(route('admin.courses.approve', c.ulid), {}, keep);
function reject(c: CourseRow) {
    const reason = prompt(`Motif du refus de « ${c.title} » (transmis au formateur) :`);
    if (reason) router.post(route('admin.courses.reject', c.ulid), { reason }, keep);
}
const setStatus = (c: CourseRow, status: string) => router.post(route('admin.courses.status', c.ulid), { status }, keep);
const toggleFeatured = (c: CourseRow) => router.post(route('admin.courses.status', c.ulid), { is_featured: !c.is_featured }, keep);
const trash = (c: CourseRow) => confirm(`Mettre « ${c.title} » à la corbeille ? Il pourra être restauré.`) && router.delete(route('admin.courses.destroy', c.ulid), keep);
const restore = (c: CourseRow) => router.post(route('admin.courses.restore', c.ulid), {}, keep);
const purge = (c: CourseRow) =>
    confirm(`Supprimer DÉFINITIVEMENT « ${c.title} », ses leçons, fichiers et inscriptions ? Cette action est irréversible.`) && router.delete(route('admin.courses.force-delete', c.ulid), keep);

// ---- Catégories ----
const cat = useForm({ name: '', description: '', parent: '', position: 0, is_active: true });
const editingCat = ref<string | null>(null);
function editCategory(c: Category) {
    editingCat.value = c.ulid;
    Object.assign(cat, { name: c.name, description: c.description ?? '', parent: c.parent ?? '', position: c.position, is_active: c.is_active });
}
function saveCategory() {
    const opts = { ...keep, onSuccess: () => { cat.reset(); editingCat.value = null; } };
    const t = cat.transform((d) => ({ ...d, parent: d.parent || null }));
    if (editingCat.value) t.put(route('admin.courses.categories.update', editingCat.value), opts);
    else t.post(route('admin.courses.categories.store'), opts);
}
const deleteCategory = (c: Category) => confirm(`Supprimer la catégorie « ${c.name} » ?`) && router.delete(route('admin.courses.categories.destroy', c.ulid), keep);

// ---- Packs ----
const bundle = useForm({ title: '', description: '', price: 0, status: 'draft', courses: [] as string[] });
const editingBundle = ref<string | null>(null);
function editBundle(b: Bundle) {
    editingBundle.value = b.ulid;
    Object.assign(bundle, { title: b.title, description: b.description ?? '', price: b.price, status: b.status, courses: [...b.courses] });
}
function saveBundle() {
    const opts = { ...keep, onSuccess: () => { bundle.reset(); editingBundle.value = null; } };
    if (editingBundle.value) bundle.put(route('admin.courses.bundles.update', editingBundle.value), opts);
    else bundle.post(route('admin.courses.bundles.store'), opts);
}
const deleteBundle = (b: Bundle) => confirm(`Supprimer le pack « ${b.title} » ?`) && router.delete(route('admin.courses.bundles.destroy', b.ulid), keep);

const moderate = (ulid: string, status: 'approved' | 'rejected') => router.put(route('admin.courses.reviews.moderate', ulid), { status }, keep);
const parents = () => props.categories.filter((c) => !c.parent && c.ulid !== editingCat.value);
const pager = usePager(() => props.courses);
</script>

<template>
    <AppLayout space="admin" title="Cours et packs" active="courses">
        <div class="flex flex-col gap-5">
            <div class="flex justify-end"><NewCourseButton /></div>
            <nav class="tabs self-start" aria-label="Sections">
                <Link v-for="t in tabs" :key="t.key" :href="route('admin.courses.index', { onglet: t.key })" :class="{ on: tab === t.key }" :aria-current="tab === t.key ? 'page' : undefined" preserve-scroll>
                    {{ t.label }} ({{ counts[t.key] ?? 0 }})
                </Link>
            </nav>

            <!-- Cours : tous, à valider, corbeille -->
            <div v-if="['tous', 'validation', 'corbeille'].includes(tab)" class="overflow-x-auto">
                <table class="tbl min-w-[960px] bg-white">
                    <thead><tr><th scope="col">Cours</th><th scope="col">Formateurs</th><th scope="col">Inscrits</th><th scope="col">Prix</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-if="!courses.length"><td colspan="6" class="text-center muted">Aucun cours dans cette section.</td></tr>
                        <tr v-for="c in pager.rows.value" :key="c.ulid">
                            <td>
                                <b>{{ c.title }}</b> <span v-if="c.is_featured" class="chip c-gold">Mis en avant</span> <span v-if="c.cohort_only" class="chip c-info">Cohorte</span><br />
                                <span class="text-[12px] muted">{{ c.category ?? 'Sans catégorie' }} · {{ c.lessons_count }} leçon(s)<template v-if="c.submitted_at"> · soumis le {{ formatDate(c.submitted_at) }}</template></span>
                            </td>
                            <td class="text-[12px]">{{ c.instructors || '—' }}</td>
                            <td>{{ c.students_count }}</td>
                            <td>{{ c.price_label }}</td>
                            <td>
                                <span v-if="tab === 'corbeille'" class="chip c-mute">Supprimé le {{ formatDate(c.deleted_at) }}</span>
                                <template v-else>
                                    <label class="sr-only" :for="`st-${c.ulid}`">Statut de {{ c.title }}</label>
                                    <select :id="`st-${c.ulid}`" class="select min-h-8 w-36 text-[12px]" :value="c.status" @change="setStatus(c, ($event.target as HTMLSelectElement).value)">
                                        <option value="draft">Brouillon</option><option value="review">En validation</option><option value="published">Publié</option><option value="archived">Archivé</option>
                                    </select>
                                </template>
                            </td>
                            <td>
                                <span class="flex justify-end gap-1.5">
                                    <template v-if="tab === 'corbeille'">
                                        <button type="button" class="icon-btn" :aria-label="`Restaurer ${c.title}`" @click="restore(c)"><RotateCcw class="size-4" aria-hidden="true" /></button>
                                        <button type="button" class="icon-btn" :aria-label="`Supprimer définitivement ${c.title}`" @click="purge(c)"><Trash2 class="size-4 text-err" aria-hidden="true" /></button>
                                    </template>
                                    <template v-else>
                                        <template v-if="c.status === 'review'">
                                            <button type="button" class="btn btn-navy btn-sm" @click="approve(c)"><Check class="size-3.5" aria-hidden="true" /> Publier</button>
                                            <button type="button" class="btn btn-ghost btn-sm" @click="reject(c)"><X class="size-3.5" aria-hidden="true" /> Refuser</button>
                                        </template>
                                        <button type="button" class="icon-btn" :aria-pressed="c.is_featured" :aria-label="`Mettre en avant ${c.title}`" @click="toggleFeatured(c)"><Star class="size-4" :class="{ 'fill-gold text-gold': c.is_featured }" aria-hidden="true" /></button>
                                        <Link :href="route('formateur.courses.edit', c.ulid)" class="icon-btn" :aria-label="`Modifier ${c.title}`"><Pencil class="size-4" aria-hidden="true" /></Link>
                                        <Link :href="route('admin.courses.enrollments', c.ulid)" class="icon-btn" :aria-label="`Inscrits de ${c.title}`"><Users class="size-4" aria-hidden="true" /></Link>
                                        <a :href="c.url" target="_blank" rel="noopener" class="icon-btn" :aria-label="`Voir ${c.title}`"><Eye class="size-4" aria-hidden="true" /></a>
                                        <button type="button" class="icon-btn" :aria-label="`Mettre ${c.title} à la corbeille`" @click="trash(c)"><Trash2 class="size-4" aria-hidden="true" /></button>
                                    </template>
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <Pager :page="pager.page.value" :pages="pager.pages.value" :total="pager.total.value" label="cours" @go="pager.go" />
            </div>

            <!-- Packs -->
            <div v-else-if="tab === 'packs'" class="flex flex-wrap items-start gap-6">
                <div class="flex min-w-0 flex-[2_1_520px] flex-col gap-3">
                    <p v-if="!bundles.length" class="card p-6 text-sm muted">Aucun pack.</p>
                    <article v-for="b in bundles" :key="b.ulid" class="card flex flex-wrap items-center gap-3 p-4 text-sm">
                        <span class="min-w-0 flex-1">
                            <b>{{ b.title }}</b> <span class="chip c-mute">{{ b.status_label }}</span><br />
                            <span class="text-[12px] muted">{{ b.course_titles.join(' · ') }}</span><br />
                            <span class="text-[12px]">{{ formatFcfa(b.price) }} au lieu de {{ formatFcfa(b.total) }}</span>
                        </span>
                        <a :href="b.url" target="_blank" rel="noopener" class="icon-btn" :aria-label="`Voir ${b.title}`"><Eye class="size-4" aria-hidden="true" /></a>
                        <button type="button" class="icon-btn" :aria-label="`Modifier ${b.title}`" @click="editBundle(b)"><Pencil class="size-4" aria-hidden="true" /></button>
                        <button type="button" class="icon-btn" :aria-label="`Supprimer ${b.title}`" @click="deleteBundle(b)"><Trash2 class="size-4" aria-hidden="true" /></button>
                    </article>
                </div>
                <form class="card flex flex-[1_1_340px] flex-col gap-3 p-5" @submit.prevent="saveBundle">
                    <b>{{ editingBundle ? 'Modifier le pack' : 'Nouveau pack' }}</b>
                    <div class="field"><label for="b-t">Titre *</label><input id="b-t" v-model="bundle.title" class="input" /><span v-if="bundle.errors.title" class="err-t">{{ bundle.errors.title }}</span></div>
                    <div class="field"><label for="b-d">Description</label><textarea id="b-d" v-model="bundle.description" class="textarea" /></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field"><label for="b-p">Prix (FCFA) *</label><input id="b-p" v-model.number="bundle.price" type="number" min="1" class="input" /></div>
                        <div class="field"><label for="b-s">Statut</label><select id="b-s" v-model="bundle.status" class="select"><option value="draft">Brouillon</option><option value="published">Publié</option></select></div>
                    </div>
                    <span v-if="bundle.errors.price" class="err-t">{{ bundle.errors.price }}</span>
                    <fieldset class="flex max-h-60 flex-col gap-1.5 overflow-y-auto">
                        <legend class="lbl mb-1.5">Cours inclus (2 minimum, cours payants publiés)</legend>
                        <label v-for="o in courseOptions" :key="o.value" class="check text-[13px]"><input v-model="bundle.courses" type="checkbox" :value="o.value" /> {{ o.label }}</label>
                    </fieldset>
                    <span v-if="bundle.errors.courses" class="err-t">{{ bundle.errors.courses }}</span>
                    <span class="flex gap-2">
                        <button type="submit" class="btn btn-navy btn-sm" :disabled="bundle.processing">Enregistrer</button>
                        <button v-if="editingBundle" type="button" class="btn btn-ghost btn-sm" @click="editingBundle = null; bundle.reset()">Annuler</button>
                    </span>
                </form>
            </div>

            <!-- Catégories -->
            <div v-else-if="tab === 'referentiels'" class="flex flex-wrap items-start gap-6">
                <div class="min-w-0 flex-[2_1_520px] overflow-x-auto">
                    <table class="tbl bg-white">
                        <thead><tr><th scope="col">Catégorie</th><th scope="col">Cours</th><th scope="col">Ordre</th><th scope="col">Active</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            <tr v-for="c in categories" :key="c.ulid">
                                <td><span v-if="c.parent_name" class="muted">{{ c.parent_name }} › </span><b>{{ c.name }}</b></td>
                                <td>{{ c.courses_count }}</td>
                                <td>{{ c.position }}</td>
                                <td>{{ c.is_active ? 'Oui' : 'Non' }}</td>
                                <td><span class="flex justify-end gap-1.5">
                                    <button type="button" class="icon-btn" :aria-label="`Modifier ${c.name}`" @click="editCategory(c)"><Pencil class="size-4" aria-hidden="true" /></button>
                                    <button type="button" class="icon-btn" :aria-label="`Supprimer ${c.name}`" @click="deleteCategory(c)"><Trash2 class="size-4" aria-hidden="true" /></button>
                                </span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <form class="card flex flex-[1_1_320px] flex-col gap-3 p-5" @submit.prevent="saveCategory">
                    <b>{{ editingCat ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}</b>
                    <div class="field"><label for="c-n">Nom *</label><input id="c-n" v-model="cat.name" class="input" /><span v-if="cat.errors.name" class="err-t">{{ cat.errors.name }}</span></div>
                    <div class="field"><label for="c-p">Catégorie parente</label><select id="c-p" v-model="cat.parent" class="select"><option value="">— Aucune —</option><option v-for="p in parents()" :key="p.ulid" :value="p.ulid">{{ p.name }}</option></select></div>
                    <div class="field"><label for="c-d">Description</label><textarea id="c-d" v-model="cat.description" class="textarea" /></div>
                    <div class="field"><label for="c-o">Ordre</label><input id="c-o" v-model.number="cat.position" type="number" min="0" class="input" /></div>
                    <label class="check"><input v-model="cat.is_active" type="checkbox" /> Active</label>
                    <span class="flex gap-2">
                        <button type="submit" class="btn btn-navy btn-sm" :disabled="cat.processing">Enregistrer</button>
                        <button v-if="editingCat" type="button" class="btn btn-ghost btn-sm" @click="editingCat = null; cat.reset()">Annuler</button>
                    </span>
                </form>
            </div>

            <!-- Avis -->
            <div v-else-if="tab === 'avis'" class="flex flex-col gap-3">
                <p v-if="!reviews.length" class="card p-6 text-sm muted">Aucun avis.</p>
                <article v-for="r in reviews" :key="r.ulid" class="card flex flex-wrap items-start gap-3 p-4 text-sm">
                    <span class="min-w-0 flex-1">
                        <b>{{ r.author }}</b> · <span class="stars">{{ '★'.repeat(r.rating) }}</span> · <span class="muted">{{ r.course }} · {{ formatDate(r.date) }}</span><br />
                        <span v-if="r.comment">{{ r.comment }}</span>
                    </span>
                    <span class="chip" :class="r.status_tone">{{ r.status_label }}</span>
                    <button v-if="r.status !== 'approved'" type="button" class="btn btn-navy btn-sm" @click="moderate(r.ulid, 'approved')">Publier</button>
                    <button v-if="r.status !== 'rejected'" type="button" class="btn btn-ghost btn-sm" @click="moderate(r.ulid, 'rejected')">Rejeter</button>
                </article>
            </div>
        </div>
    </AppLayout>
</template>
