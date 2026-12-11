<script setup lang="ts">
import AdminTabs from '@/components/offres/AdminTabs.vue';
import type { Option } from '@/components/offres/types';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Copy, ExternalLink, Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

/** Administration des offres (maquette AdminOffres, OFF-10) : secteurs à gauche, formules et composition à droite. */
interface SectorRow {
    ulid: string;
    name: string;
    slug: string;
    description: string | null;
    icon: string | null;
    image: string | null;
    status: string;
    seo_title: string | null;
    seo_description: string | null;
    formulas_count: number;
    url: string;
}
interface FormulaRow {
    ulid: string;
    name: string;
    items_count: number;
    pricing_mode_label: string;
    price_label: string;
    status: string;
    is_featured: boolean;
}
interface CompositionRow {
    ulid: string;
    item_ulid: string;
    title: string;
    type_label: string;
    base_price_label: string;
    kind: string;
    option_price: number | null;
    quantity: number;
}
interface FormulaEdit {
    ulid: string;
    name: string;
    slug: string;
    audience: string | null;
    duration: string | null;
    description: string | null;
    badge: string | null;
    pricing_mode: string;
    price: number | null;
    billable_days: number | null;
    price_display: string;
    show_details: boolean;
    installments: string[];
    installments_note: string | null;
    conditions: string | null;
    status: string;
    is_featured: boolean;
    sectors: string[];
    price_label: string;
    purchasable: boolean;
    items: CompositionRow[];
    versions: { version: number; created_at: string | null; author: string | null; items_count: number; price: number | null }[];
}

const props = defineProps<{
    sectors: SectorRow[];
    selectedSector: string | null;
    formulas: FormulaRow[];
    formula: FormulaEdit | null;
    catalogue: { ulid: string; title: string; type_label: string; price_label: string }[];
    options: { modes: Option[]; displays: Option[]; installments: Option[] };
    publicUrl: string | null;
}>();

const { can, hasRole } = useShared();
const canManage = computed(() => hasRole('super-admin') || can('offers.offer.manage'));
const sector = computed(() => props.sectors.find((s) => s.ulid === props.selectedSector) ?? null);

// --- Secteurs ---
const sectorMode = ref<'none' | 'create' | 'edit'>('none');
const sectorForm = useForm({ name: '', slug: '', description: '', icon: '', image: '', status: 'draft', seo_title: '', seo_description: '' });
const iconChoices = ['users', 'user', 'shield', 'heart-pulse', 'briefcase', 'building-2', 'graduation-cap', 'hand-heart', 'landmark', 'stethoscope', 'target', 'layers'];

function openSector(mode: 'create' | 'edit') {
    sectorForm.clearErrors();
    const s = mode === 'edit' ? sector.value : null;
    sectorForm.defaults({
        name: s?.name ?? '',
        slug: s?.slug ?? '',
        description: s?.description ?? '',
        icon: s?.icon ?? '',
        image: s?.image ?? '',
        status: s?.status ?? 'draft',
        seo_title: s?.seo_title ?? '',
        seo_description: s?.seo_description ?? '',
    });
    sectorForm.reset();
    sectorMode.value = mode;
}
function saveSector() {
    const opts = { preserveScroll: true, onSuccess: () => (sectorMode.value = 'none') };
    if (sectorMode.value === 'edit' && sector.value) sectorForm.put(route('admin.offers.sectors.update', sector.value.ulid), opts);
    else sectorForm.post(route('admin.offers.sectors.store'), opts);
}
function moveSector(s: SectorRow, direction: 'up' | 'down') {
    router.post(route('admin.offers.sectors.move', s.ulid), { direction }, { preserveScroll: true });
}
function duplicateSector() {
    if (sector.value && confirm(`Dupliquer le secteur « ${sector.value.name} » et ses formules (en brouillon) ?`)) router.post(route('admin.offers.sectors.duplicate', sector.value.ulid));
}
function deleteSector() {
    if (sector.value && confirm(`Placer le secteur « ${sector.value.name} » dans la corbeille ? Ses formules restent dans les autres secteurs.`)) router.delete(route('admin.offers.sectors.destroy', sector.value.ulid));
}

// --- Formules ---
const creatingFormula = ref(false);
const emptyFormula = () => ({
    name: '',
    slug: '',
    audience: '',
    duration: '',
    description: '',
    badge: '',
    pricing_mode: 'flat_options',
    price: null as number | null,
    billable_days: null as number | null,
    price_display: 'from',
    show_details: true,
    installments: ['full'] as string[],
    installments_note: '',
    conditions: '',
    status: 'draft',
    is_featured: false,
    sectors: props.selectedSector ? [props.selectedSector] : ([] as string[]),
});
const formulaForm = useForm(emptyFormula());

function loadFormula() {
    formulaForm.clearErrors();
    const f = props.formula;
    formulaForm.defaults(
        f
            ? {
                  name: f.name,
                  slug: f.slug,
                  audience: f.audience ?? '',
                  duration: f.duration ?? '',
                  description: f.description ?? '',
                  badge: f.badge ?? '',
                  pricing_mode: f.pricing_mode,
                  price: f.price,
                  billable_days: f.billable_days,
                  price_display: f.price_display,
                  show_details: f.show_details,
                  installments: [...f.installments],
                  installments_note: f.installments_note ?? '',
                  conditions: f.conditions ?? '',
                  status: f.status,
                  is_featured: f.is_featured,
                  sectors: [...f.sectors],
              }
            : emptyFormula(),
    );
    formulaForm.reset();
}
watch(() => props.formula, loadFormula, { immediate: true });

function newFormula() {
    creatingFormula.value = true;
    formulaForm.defaults(emptyFormula());
    formulaForm.reset();
    formulaForm.clearErrors();
}
function selectFormula(ulid: string) {
    creatingFormula.value = false;
    router.get(route('admin.offers.index'), { secteur: props.selectedSector, formule: ulid }, { preserveScroll: true, preserveState: false });
}
function saveFormula() {
    if (props.formula && !creatingFormula.value) {
        formulaForm.put(route('admin.offers.formulas.update', props.formula.ulid), { preserveScroll: true });
    } else {
        formulaForm.post(route('admin.offers.formulas.store'), { onSuccess: () => (creatingFormula.value = false) });
    }
}
function moveFormula(f: FormulaRow, direction: 'up' | 'down') {
    router.post(route('admin.offers.formulas.move', f.ulid), { direction, sector: props.selectedSector }, { preserveScroll: true });
}
function duplicateFormula(f: { ulid: string; name: string }) {
    if (confirm(`Dupliquer la formule « ${f.name} » (copie en brouillon) ?`)) router.post(route('admin.offers.formulas.duplicate', { formula: f.ulid, secteur: props.selectedSector }));
}
function deleteFormula() {
    if (props.formula && confirm(`Placer la formule « ${props.formula.name} » dans la corbeille ?`)) router.delete(route('admin.offers.formulas.destroy', { formula: props.formula.ulid, secteur: props.selectedSector }));
}
const needsPrice = computed(() => ['flat', 'flat_options', 'per_participant', 'per_day'].includes(formulaForm.pricing_mode));
const showForm = computed(() => creatingFormula.value || props.formula !== null);

// --- Composition ---
const addForm = useForm({ item: '', kind: 'included', option_price: null as number | null, quantity: 1 });
const available = computed(() => props.catalogue.filter((c) => !props.formula?.items.some((i) => i.item_ulid === c.ulid)));
function addItem() {
    if (!props.formula) return;
    addForm.post(route('admin.offers.formulas.items.store', props.formula.ulid), { preserveScroll: true, onSuccess: () => addForm.reset() });
}
function updateItem(row: CompositionRow, patch: Partial<CompositionRow>) {
    if (!props.formula) return;
    const next = { ...row, ...patch };
    router.put(
        route('admin.offers.formulas.items.update', { formula: props.formula.ulid, formulaItem: row.ulid }),
        { kind: next.kind, option_price: next.kind === 'option' ? next.option_price : null, quantity: next.quantity },
        { preserveScroll: true },
    );
}
function moveItem(row: CompositionRow, direction: 'up' | 'down') {
    if (props.formula) router.post(route('admin.offers.formulas.items.move', { formula: props.formula.ulid, formulaItem: row.ulid }), { direction }, { preserveScroll: true });
}
function removeItem(row: CompositionRow) {
    if (props.formula && confirm(`Retirer « ${row.title} » de la formule ?`)) router.delete(route('admin.offers.formulas.items.destroy', { formula: props.formula.ulid, formulaItem: row.ulid }), { preserveScroll: true });
}
function numberOrNull(v: string): number | null {
    const n = parseInt(v, 10);
    return Number.isFinite(n) && n >= 0 ? n : null;
}
</script>

<template>
    <AppLayout space="admin" title="Offres et formules" active="offers">
        <template #actions>
            <a v-if="publicUrl" :href="publicUrl" target="_blank" rel="noopener" class="btn btn-ghost btn-sm hidden sm:inline-flex"><ExternalLink class="size-4" aria-hidden="true" /> Page publique</a>
        </template>
        <AdminTabs current="index" />

        <div class="flex flex-wrap items-start gap-6">
            <!-- Secteurs -->
            <aside class="card flex flex-[1_1_260px] flex-col gap-1.5 p-[18px]" aria-label="Secteurs">
                <div class="flex items-center justify-between">
                    <b>Secteurs</b>
                    <button v-if="canManage" type="button" class="icon-btn size-8" aria-label="Ajouter un secteur" @click="openSector('create')"><Plus class="size-4" aria-hidden="true" /></button>
                </div>
                <div v-for="(s, i) in sectors" :key="s.ulid" class="group flex items-center gap-1">
                    <Link
                        :href="route('admin.offers.index', { secteur: s.ulid })"
                        class="flex flex-1 items-center justify-between gap-2 rounded-[10px] px-3 py-2.5 no-underline"
                        :class="s.ulid === selectedSector ? 'bg-navy-50 font-semibold text-navy' : 'text-ink hover:bg-soft'"
                        :aria-current="s.ulid === selectedSector ? 'page' : undefined"
                    >
                        <span>{{ s.name }}<span v-if="s.status === 'draft'" class="block text-xs font-normal muted">Brouillon</span></span>
                        <span class="chip" :class="s.ulid === selectedSector ? 'c-ok' : 'c-mute'">{{ s.formulas_count }}</span>
                    </Link>
                    <span v-if="canManage" class="flex flex-col">
                        <button type="button" class="text-muted hover:text-navy disabled:opacity-30" :disabled="i === 0" :aria-label="`Monter ${s.name}`" @click="moveSector(s, 'up')"><ArrowUp class="size-3.5" aria-hidden="true" /></button>
                        <button type="button" class="text-muted hover:text-navy disabled:opacity-30" :disabled="i === sectors.length - 1" :aria-label="`Descendre ${s.name}`" @click="moveSector(s, 'down')"><ArrowDown class="size-3.5" aria-hidden="true" /></button>
                    </span>
                </div>
                <p v-if="!sectors.length" class="text-sm muted">Aucun secteur. Créez le premier.</p>
                <span class="mt-2 text-xs muted">Chaque secteur a sa page publique, son catalogue et ses formules. Utilisez les flèches pour réordonner.</span>
                <div v-if="sector" class="mt-3 flex flex-wrap gap-2 border-t border-line pt-3">
                    <a :href="sector.url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><ExternalLink class="size-4" aria-hidden="true" /> Prévisualiser</a>
                    <template v-if="canManage">
                        <button type="button" class="btn btn-ghost btn-sm" @click="openSector('edit')"><Pencil class="size-4" aria-hidden="true" /> Modifier</button>
                        <button type="button" class="btn btn-ghost btn-sm" @click="duplicateSector"><Copy class="size-4" aria-hidden="true" /> Dupliquer</button>
                        <button type="button" class="btn btn-ghost btn-sm text-err" @click="deleteSector"><Trash2 class="size-4" aria-hidden="true" /> Supprimer</button>
                    </template>
                </div>
            </aside>

            <section class="flex min-w-0 flex-[3_1_640px] flex-col gap-[18px]">
                <!-- Formulaire secteur -->
                <form v-if="sectorMode !== 'none'" class="card flex flex-col gap-4 p-6" @submit.prevent="saveSector">
                    <div class="flex items-center justify-between">
                        <h2 class="text-lg">{{ sectorMode === 'edit' ? `Secteur « ${sector?.name} »` : 'Nouveau secteur' }}</h2>
                        <button type="button" class="icon-btn size-8" aria-label="Fermer" @click="sectorMode = 'none'"><X class="size-4" aria-hidden="true" /></button>
                    </div>
                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div class="field"><label for="s-name">Nom *</label><input id="s-name" v-model="sectorForm.name" class="input" required maxlength="120" /><span v-if="sectorForm.errors.name" class="err-t">{{ sectorForm.errors.name }}</span></div>
                        <div class="field"><label for="s-slug">Adresse (slug)</label><input id="s-slug" v-model="sectorForm.slug" class="input" placeholder="généré depuis le nom" /><span v-if="sectorForm.errors.slug" class="err-t">{{ sectorForm.errors.slug }}</span></div>
                        <div class="field sm:col-span-2"><label for="s-desc">Description</label><textarea id="s-desc" v-model="sectorForm.description" class="textarea" rows="3" maxlength="2000" /></div>
                        <div class="field">
                            <label for="s-icon">Icône</label>
                            <select id="s-icon" v-model="sectorForm.icon" class="select"><option value="">Par défaut</option><option v-for="ic in iconChoices" :key="ic" :value="ic">{{ ic }}</option></select>
                        </div>
                        <div class="field"><label for="s-image">Image (adresse)</label><input id="s-image" v-model="sectorForm.image" class="input" placeholder="/images/secteurs/pharmacie.jpg" /><span v-if="sectorForm.errors.image" class="err-t">{{ sectorForm.errors.image }}</span></div>
                        <div class="field"><label for="s-seo-t">Titre SEO</label><input id="s-seo-t" v-model="sectorForm.seo_title" class="input" maxlength="120" /></div>
                        <div class="field"><label for="s-status">Statut</label><select id="s-status" v-model="sectorForm.status" class="select"><option value="published">Publié</option><option value="draft">Brouillon</option></select></div>
                        <div class="field sm:col-span-2"><label for="s-seo-d">Description SEO</label><textarea id="s-seo-d" v-model="sectorForm.seo_description" class="textarea" rows="2" maxlength="320" /></div>
                    </div>
                    <div class="flex justify-end gap-2.5 border-t border-line pt-4">
                        <button type="button" class="btn btn-ghost" @click="sectorMode = 'none'">Annuler</button>
                        <button type="submit" class="btn btn-navy" :disabled="sectorForm.processing">Enregistrer le secteur</button>
                    </div>
                </form>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl">{{ sector ? `${sector.name} · formules` : 'Formules' }}</h2>
                    <button v-if="canManage && sector" type="button" class="btn btn-gold btn-sm" @click="newFormula"><Plus class="size-4" aria-hidden="true" /> Nouvelle formule</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[720px] bg-white">
                        <thead>
                            <tr>
                                <th scope="col" class="w-[32%]">Formule</th>
                                <th scope="col">Éléments</th>
                                <th scope="col">Mode de prix</th>
                                <th scope="col">Prix</th>
                                <th scope="col">Statut</th>
                                <th scope="col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(f, i) in formulas" :key="f.ulid" :class="formula?.ulid === f.ulid && !creatingFormula ? 'bg-navy-50' : ''">
                                <td>
                                    <button type="button" class="text-left font-semibold text-ink hover:text-gold-700" @click="selectFormula(f.ulid)">{{ f.name }}</button>
                                    <span v-if="formula?.ulid === f.ulid && !creatingFormula" class="block text-xs muted">En modification</span>
                                </td>
                                <td>{{ f.items_count }} élément{{ f.items_count > 1 ? 's' : '' }}</td>
                                <td>{{ f.pricing_mode_label }}</td>
                                <td>{{ f.price_label }}</td>
                                <td><span class="chip" :class="f.status === 'published' ? 'c-ok' : 'c-mute'">{{ f.status === 'published' ? 'Publiée' : 'Brouillon' }}</span></td>
                                <td class="whitespace-nowrap text-right">
                                    <template v-if="canManage">
                                        <button type="button" class="icon-btn size-8" :disabled="i === 0" :aria-label="`Monter ${f.name}`" @click="moveFormula(f, 'up')"><ArrowUp class="size-4" aria-hidden="true" /></button>
                                        <button type="button" class="icon-btn size-8" :disabled="i === formulas.length - 1" :aria-label="`Descendre ${f.name}`" @click="moveFormula(f, 'down')"><ArrowDown class="size-4" aria-hidden="true" /></button>
                                        <button type="button" class="icon-btn size-8" :aria-label="`Dupliquer ${f.name}`" @click="duplicateFormula(f)"><Copy class="size-4" aria-hidden="true" /></button>
                                    </template>
                                </td>
                            </tr>
                            <tr v-if="!formulas.length"><td colspan="6" class="muted">Aucune formule dans ce secteur.</td></tr>
                        </tbody>
                    </table>
                </div>

                <!-- Formulaire formule -->
                <form v-if="showForm" class="card flex flex-col gap-4 p-6" @submit.prevent="saveFormula">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-lg">{{ creatingFormula || !formula ? 'Nouvelle formule' : `Formule « ${formula.name} »` }}</h3>
                        <span v-if="formula && !creatingFormula" class="chip" :class="formula.purchasable ? 'c-ok' : 'c-info'">{{ formula.purchasable ? 'Achetable en ligne' : 'Sur devis' }}</span>
                    </div>
                    <fieldset :disabled="!canManage" class="grid gap-3.5 sm:grid-cols-2">
                        <div class="field"><label for="f-name">Nom *</label><input id="f-name" v-model="formulaForm.name" class="input" required maxlength="120" /><span v-if="formulaForm.errors.name" class="err-t">{{ formulaForm.errors.name }}</span></div>
                        <div class="field"><label for="f-aud">Public visé</label><input id="f-aud" v-model="formulaForm.audience" class="input" maxlength="160" /></div>
                        <div class="field"><label for="f-dur">Durée</label><input id="f-dur" v-model="formulaForm.duration" class="input" placeholder="3 mois" maxlength="80" /></div>
                        <div class="field"><label for="f-badge">Badge</label><input id="f-badge" v-model="formulaForm.badge" class="input" placeholder="La plus complète" maxlength="60" /></div>
                        <div class="field sm:col-span-2"><label for="f-desc">Description</label><textarea id="f-desc" v-model="formulaForm.description" class="textarea" rows="2" maxlength="2000" /></div>
                        <div class="field sm:col-span-2">
                            <span class="lbl">Secteurs *</span>
                            <div class="flex flex-wrap gap-3">
                                <label v-for="s in sectors" :key="s.ulid" class="check"><input v-model="formulaForm.sectors" type="checkbox" :value="s.ulid" /> {{ s.name }}</label>
                            </div>
                            <span v-if="formulaForm.errors.sectors" class="err-t">{{ formulaForm.errors.sectors }}</span>
                        </div>
                    </fieldset>

                    <template v-if="formula && !creatingFormula">
                        <b class="text-sm text-navy">Composition</b>
                        <div class="flex flex-col gap-2">
                            <div v-for="(row, i) in formula.items" :key="row.ulid" class="soft flex flex-wrap items-center gap-3 px-3.5 py-3">
                                <span class="flex flex-col">
                                    <button type="button" class="text-muted hover:text-navy disabled:opacity-30" :disabled="!canManage || i === 0" :aria-label="`Monter ${row.title}`" @click="moveItem(row, 'up')"><ArrowUp class="size-3.5" aria-hidden="true" /></button>
                                    <button type="button" class="text-muted hover:text-navy disabled:opacity-30" :disabled="!canManage || i === formula.items.length - 1" :aria-label="`Descendre ${row.title}`" @click="moveItem(row, 'down')"><ArrowDown class="size-3.5" aria-hidden="true" /></button>
                                </span>
                                <span class="min-w-[180px] flex-1"><b class="font-medium">{{ row.title }}</b><br /><span class="text-xs muted">{{ row.type_label }} · {{ row.base_price_label }}</span></span>
                                <label class="sr-only" :for="`kind-${row.ulid}`">Inclus ou option</label>
                                <select :id="`kind-${row.ulid}`" class="select w-auto" :value="row.kind" :disabled="!canManage" @change="updateItem(row, { kind: ($event.target as HTMLSelectElement).value })">
                                    <option value="included">Inclus</option>
                                    <option value="option">Option</option>
                                </select>
                                <label class="sr-only" :for="`qty-${row.ulid}`">Quantité</label>
                                <input :id="`qty-${row.ulid}`" class="input w-20" type="number" min="1" max="999" :value="row.quantity" :disabled="!canManage" title="Quantité" @change="updateItem(row, { quantity: Math.max(1, parseInt(($event.target as HTMLInputElement).value, 10) || 1) })" />
                                <template v-if="row.kind === 'option'">
                                    <label class="sr-only" :for="`opt-${row.ulid}`">Prix de l’option (FCFA HT)</label>
                                    <input :id="`opt-${row.ulid}`" class="input w-36" type="number" min="0" :value="row.option_price ?? ''" placeholder="Prix de base" :disabled="!canManage" title="Prix de l’option (FCFA HT)" @change="updateItem(row, { option_price: numberOrNull(($event.target as HTMLInputElement).value) })" />
                                </template>
                                <span class="chip" :class="row.kind === 'option' ? 'c-gold' : 'c-info'">{{ row.kind === 'option' ? 'Option' : 'Inclus' }}</span>
                                <button v-if="canManage" type="button" class="icon-btn size-8" :aria-label="`Retirer ${row.title}`" @click="removeItem(row)"><Trash2 class="size-4" aria-hidden="true" /></button>
                            </div>
                            <p v-if="!formula.items.length" class="text-sm muted">Aucun élément : ajoutez des services, formations ou ateliers du catalogue.</p>
                            <div v-if="canManage" class="flex flex-wrap items-end gap-2.5 rounded-xl border border-dashed border-line p-3">
                                <div class="field min-w-[220px] flex-1">
                                    <label for="add-item">Ajouter un module, un cours ou un service</label>
                                    <select id="add-item" v-model="addForm.item" class="select">
                                        <option value="" disabled>Choisir dans le catalogue</option>
                                        <option v-for="c in available" :key="c.ulid" :value="c.ulid">{{ c.title }} ({{ c.type_label }} · {{ c.price_label }})</option>
                                    </select>
                                </div>
                                <div class="field"><label for="add-kind">Place</label><select id="add-kind" v-model="addForm.kind" class="select"><option value="included">Inclus</option><option value="option">Option</option></select></div>
                                <div class="field w-24"><label for="add-qty">Quantité</label><input id="add-qty" v-model.number="addForm.quantity" class="input" type="number" min="1" /></div>
                                <div v-if="addForm.kind === 'option'" class="field w-36"><label for="add-price">Prix option</label><input id="add-price" v-model.number="addForm.option_price" class="input" type="number" min="0" placeholder="Prix de base" /></div>
                                <button type="button" class="btn btn-ghost btn-sm" :disabled="!addForm.item || addForm.processing" @click="addItem"><Plus class="size-4" aria-hidden="true" /> Ajouter</button>
                                <span v-if="addForm.errors.item" class="err-t w-full">{{ addForm.errors.item }}</span>
                            </div>
                        </div>
                    </template>
                    <p v-else class="text-sm muted">Enregistrez la formule pour composer ses éléments.</p>

                    <b class="text-sm text-navy">Prix</b>
                    <fieldset :disabled="!canManage" class="grid gap-3.5 sm:grid-cols-3">
                        <div class="field"><label for="f-mode">Mode de prix</label><select id="f-mode" v-model="formulaForm.pricing_mode" class="select"><option v-for="m in options.modes" :key="m.value" :value="m.value">{{ m.label }}</option></select></div>
                        <div class="field">
                            <label for="f-price">Prix de base (FCFA HT){{ needsPrice ? ' *' : '' }}</label>
                            <input id="f-price" v-model.number="formulaForm.price" class="input" type="number" min="0" :placeholder="formulaForm.pricing_mode === 'sum_items' ? 'Calculé : somme des éléments' : ''" />
                            <span v-if="formulaForm.errors.price" class="err-t">{{ formulaForm.errors.price }}</span>
                        </div>
                        <div v-if="formulaForm.pricing_mode === 'per_day'" class="field">
                            <label for="f-days">Jours facturés *</label><input id="f-days" v-model.number="formulaForm.billable_days" class="input" type="number" min="1" max="365" />
                            <span v-if="formulaForm.errors.billable_days" class="err-t">{{ formulaForm.errors.billable_days }}</span>
                        </div>
                        <div class="field"><label for="f-display">Affichage public</label><select id="f-display" v-model="formulaForm.price_display" class="select"><option v-for="d in options.displays" :key="d.value" :value="d.value">{{ d.label }}</option></select></div>
                        <div class="field sm:col-span-2">
                            <span class="lbl">Échéanciers autorisés</span>
                            <div class="flex flex-wrap gap-3">
                                <label v-for="p in options.installments" :key="p.value" class="check"><input v-model="formulaForm.installments" type="checkbox" :value="p.value" /> {{ p.label }}</label>
                            </div>
                        </div>
                        <div v-if="formulaForm.installments.includes('custom')" class="field sm:col-span-3">
                            <label for="f-inst-note">Échéancier personnalisé *</label><input id="f-inst-note" v-model="formulaForm.installments_note" class="input" placeholder="40 % / 30 % / 30 %" />
                            <span v-if="formulaForm.errors.installments_note" class="err-t">{{ formulaForm.errors.installments_note }}</span>
                        </div>
                        <div class="field sm:col-span-3"><label for="f-cond">Conditions particulières</label><textarea id="f-cond" v-model="formulaForm.conditions" class="textarea" rows="2" placeholder="Frais de salle, de repas et de déplacement en sus." /></div>
                        <label class="check"><input v-model="formulaForm.show_details" type="checkbox" /> Afficher le détail des éléments</label>
                        <label class="check"><input v-model="formulaForm.is_featured" type="checkbox" /> Mettre en avant</label>
                        <div class="field"><label for="f-status">Statut</label><select id="f-status" v-model="formulaForm.status" class="select"><option value="published">Publiée</option><option value="draft">Brouillon</option></select></div>
                    </fieldset>
                    <p class="text-xs muted">La remise de groupe ou par volume se règle dans l’onglet « Remises automatiques ». La TVA suit les paramètres fiscaux.</p>

                    <div class="flex flex-wrap justify-end gap-2.5 border-t border-line pt-4">
                        <button v-if="formula && !creatingFormula && canManage" type="button" class="btn btn-ghost text-err" @click="deleteFormula"><Trash2 class="size-4" aria-hidden="true" /> Supprimer</button>
                        <button v-if="formula && !creatingFormula && canManage" type="button" class="btn btn-ghost" @click="duplicateFormula(formula)"><Copy class="size-4" aria-hidden="true" /> Dupliquer</button>
                        <a v-if="publicUrl && sector" :href="`${publicUrl}?secteur=${sector.slug}`" target="_blank" rel="noopener" class="btn btn-ghost">Prévisualiser la page</a>
                        <button v-if="canManage" type="submit" class="btn btn-navy" :disabled="formulaForm.processing">Enregistrer la formule</button>
                    </div>

                    <details v-if="formula && !creatingFormula && formula.versions.length" class="border-t border-line pt-3 text-sm">
                        <summary class="cursor-pointer font-medium">Historique des versions ({{ formula.versions.length }} dernières)</summary>
                        <ul class="mt-2 flex list-none flex-col gap-1 p-0">
                            <li v-for="v in formula.versions" :key="v.version" class="muted">
                                Version {{ v.version }} · {{ formatDate(v.created_at, { dateStyle: 'medium', timeStyle: 'short' }) }}{{ v.author ? ` · ${v.author}` : '' }} · {{ v.items_count }} élément(s)
                            </li>
                        </ul>
                    </details>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
