<script setup lang="ts">
import AdminTabs from '@/components/offres/AdminTabs.vue';
import type { Option } from '@/components/offres/types';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ExternalLink, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

/** Catalogue des éléments vendables réutilisables (OFF-02). */
interface ItemRow {
    ulid: string;
    title: string;
    slug: string;
    type_label: string;
    price_label: string;
    status: string;
    is_featured: boolean;
    sector_names: string[];
    formulas_count: number;
    url: string;
}
interface ItemEdit {
    ulid: string;
    type: string;
    title: string;
    slug: string;
    summary: string | null;
    description: string | null;
    objective: string | null;
    contents: string[];
    steps: { title: string; text?: string | null }[];
    format: string | null;
    deliverable: string | null;
    audience: string | null;
    unit: string;
    unit_quantity: number;
    base_price: number | null;
    price_display: string;
    faq: { question: string; answer?: string | null }[];
    is_featured: boolean;
    status: string;
    sectors: string[];
}

const props = defineProps<{
    items: ItemRow[];
    item: ItemEdit | null;
    sectors: { ulid: string; name: string }[];
    options: { types: Option[]; units: Option[]; displays: Option[] };
}>();

const { can, hasRole } = useShared();
const canManage = computed(() => hasRole('super-admin') || can('offers.offer.manage'));
const creating = ref(false);
const search = ref('');
const filtered = computed(() => {
    const q = search.value.trim().toLowerCase();
    return q ? props.items.filter((i) => i.title.toLowerCase().includes(q) || i.type_label.toLowerCase().includes(q)) : props.items;
});

const blank = () => ({
    type: 'service',
    title: '',
    slug: '',
    summary: '',
    description: '',
    objective: '',
    contents_text: '',
    steps: [] as { title: string; text: string }[],
    format: '',
    deliverable: '',
    audience: '',
    unit: 'flat',
    unit_quantity: 1,
    base_price: null as number | null,
    price_display: 'from',
    faq: [] as { question: string; answer: string }[],
    is_featured: false,
    status: 'draft',
    sectors: [] as string[],
});
const form = useForm(blank());

function load() {
    form.clearErrors();
    const i = props.item;
    form.defaults(
        i && !creating.value
            ? {
                  type: i.type,
                  title: i.title,
                  slug: i.slug,
                  summary: i.summary ?? '',
                  description: i.description ?? '',
                  objective: i.objective ?? '',
                  contents_text: i.contents.join('\n'),
                  steps: i.steps.map((s) => ({ title: s.title, text: s.text ?? '' })),
                  format: i.format ?? '',
                  deliverable: i.deliverable ?? '',
                  audience: i.audience ?? '',
                  unit: i.unit,
                  unit_quantity: i.unit_quantity,
                  base_price: i.base_price,
                  price_display: i.price_display,
                  faq: i.faq.map((q) => ({ question: q.question, answer: q.answer ?? '' })),
                  is_featured: i.is_featured,
                  status: i.status,
                  sectors: [...i.sectors],
              }
            : blank(),
    );
    form.reset();
}
watch(() => props.item, () => {
    creating.value = false;
    load();
}, { immediate: true });

function startCreate() {
    creating.value = true;
    load();
}
const editing = computed(() => creating.value || props.item !== null);

function save() {
    const tx = form.transform((d) => {
        const { contents_text, ...rest } = d;
        return { ...rest, contents: contents_text.split('\n').map((l) => l.trim()).filter(Boolean) };
    });
    if (props.item && !creating.value) tx.put(route('admin.offers.items.update', props.item.ulid), { preserveScroll: true });
    else tx.post(route('admin.offers.items.store'), { onSuccess: () => (creating.value = false) });
}
function destroy() {
    if (props.item && confirm(`Placer « ${props.item.title} » dans la corbeille ?`)) router.delete(route('admin.offers.items.destroy', props.item.ulid));
}
</script>

<template>
    <AppLayout space="admin" title="Offres et formules" active="offers">
        <AdminTabs current="catalogue" />

        <div class="flex flex-wrap items-start gap-6">
            <section class="flex min-w-0 flex-[2_1_520px] flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="field min-w-[220px] flex-1"><label for="q" class="sr-only">Rechercher un élément</label><input id="q" v-model="search" class="input" type="search" placeholder="Rechercher un service, une formation…" /></div>
                    <button v-if="canManage" type="button" class="btn btn-gold btn-sm" @click="startCreate"><Plus class="size-4" aria-hidden="true" /> Nouvel élément</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[680px] bg-white">
                        <thead><tr><th scope="col">Élément</th><th scope="col">Type</th><th scope="col">Prix</th><th scope="col">Formules</th><th scope="col">Statut</th></tr></thead>
                        <tbody>
                            <tr v-for="i in filtered" :key="i.ulid" :class="item?.ulid === i.ulid && !creating ? 'bg-navy-50' : ''">
                                <td>
                                    <Link :href="route('admin.offers.catalogue', { element: i.ulid })" class="font-semibold text-ink no-underline hover:text-gold-700" preserve-scroll>{{ i.title }}</Link>
                                    <span class="block text-xs muted">{{ i.sector_names.join(' · ') || 'Aucun secteur' }}</span>
                                </td>
                                <td>{{ i.type_label }}</td>
                                <td class="text-[12px]">{{ i.price_label }}</td>
                                <td>{{ i.formulas_count }}</td>
                                <td><span class="chip" :class="i.status === 'published' ? 'c-ok' : 'c-mute'">{{ i.status === 'published' ? 'Publié' : 'Brouillon' }}</span></td>
                            </tr>
                            <tr v-if="!filtered.length"><td colspan="5" class="muted">Aucun élément.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <form v-if="editing" class="card flex flex-[1_1_420px] flex-col gap-4 p-6" @submit.prevent="save">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-lg">{{ creating || !item ? 'Nouvel élément' : item.title }}</h2>
                    <a v-if="item && !creating" :href="item ? items.find((r) => r.ulid === item?.ulid)?.url : '#'" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><ExternalLink class="size-4" aria-hidden="true" /> Prévisualiser</a>
                    <Link v-else :href="route('admin.offers.catalogue')" class="icon-btn size-8" aria-label="Fermer" @click="creating = false"><X class="size-4" aria-hidden="true" /></Link>
                </div>
                <fieldset :disabled="!canManage" class="grid gap-3.5 sm:grid-cols-2">
                    <div class="field sm:col-span-2"><label for="i-title">Titre *</label><input id="i-title" v-model="form.title" class="input" required maxlength="160" /><span v-if="form.errors.title" class="err-t">{{ form.errors.title }}</span></div>
                    <div class="field"><label for="i-type">Type *</label><select id="i-type" v-model="form.type" class="select"><option v-for="t in options.types" :key="t.value" :value="t.value">{{ t.label }}</option></select></div>
                    <div class="field"><label for="i-slug">Adresse (slug)</label><input id="i-slug" v-model="form.slug" class="input" placeholder="généré depuis le titre" /><span v-if="form.errors.slug" class="err-t">{{ form.errors.slug }}</span></div>
                    <div class="field sm:col-span-2"><label for="i-sum">Résumé</label><textarea id="i-sum" v-model="form.summary" class="textarea" rows="2" maxlength="500" /></div>
                    <div class="field sm:col-span-2"><label for="i-obj">Objectif</label><textarea id="i-obj" v-model="form.objective" class="textarea" rows="2" maxlength="2000" /></div>
                    <div class="field sm:col-span-2"><label for="i-contents">Contenus (un par ligne)</label><textarea id="i-contents" v-model="form.contents_text" class="textarea" rows="4" /></div>
                    <div class="field sm:col-span-2">
                        <label for="i-desc">Description détaillée (HTML simple autorisé, filtré à l’enregistrement)</label>
                        <textarea id="i-desc" v-model="form.description" class="textarea" rows="4" />
                    </div>
                    <div class="field"><label for="i-format">Format</label><input id="i-format" v-model="form.format" class="input" maxlength="160" /></div>
                    <div class="field"><label for="i-deliv">Livrable</label><input id="i-deliv" v-model="form.deliverable" class="input" maxlength="160" /></div>
                    <div class="field sm:col-span-2"><label for="i-aud">Public</label><input id="i-aud" v-model="form.audience" class="input" maxlength="160" /></div>
                    <div class="field"><label for="i-unit">Unité</label><select id="i-unit" v-model="form.unit" class="select"><option v-for="u in options.units" :key="u.value" :value="u.value">{{ u.label }}</option></select></div>
                    <div class="field"><label for="i-uq">Quantité de l’unité</label><input id="i-uq" v-model.number="form.unit_quantity" class="input" type="number" min="1" /><span class="help">Ex. 3 pour « / 3 visites ».</span></div>
                    <div class="field"><label for="i-price">Prix de base (FCFA HT)</label><input id="i-price" v-model.number="form.base_price" class="input" type="number" min="0" placeholder="Vide = sur devis" /><span v-if="form.errors.base_price" class="err-t">{{ form.errors.base_price }}</span></div>
                    <div class="field"><label for="i-disp">Affichage du prix</label><select id="i-disp" v-model="form.price_display" class="select"><option v-for="d in options.displays" :key="d.value" :value="d.value">{{ d.label }}</option></select></div>
                    <div class="field sm:col-span-2">
                        <span class="lbl">Secteurs</span>
                        <div class="flex flex-wrap gap-3"><label v-for="s in sectors" :key="s.ulid" class="check"><input v-model="form.sectors" type="checkbox" :value="s.ulid" /> {{ s.name }}</label></div>
                    </div>

                    <div class="flex flex-col gap-2 sm:col-span-2">
                        <span class="lbl">Déroulement (étapes)</span>
                        <div v-for="(st, k) in form.steps" :key="k" class="flex flex-wrap gap-2">
                            <input v-model="st.title" class="input flex-1" :aria-label="`Étape ${k + 1} : titre`" placeholder="Titre" maxlength="120" />
                            <input v-model="st.text" class="input flex-[2]" :aria-label="`Étape ${k + 1} : texte`" placeholder="Description" maxlength="500" />
                            <button type="button" class="icon-btn size-9" :aria-label="`Retirer l’étape ${k + 1}`" @click="form.steps.splice(k, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
                        </div>
                        <button type="button" class="btn btn-ghost btn-sm self-start" @click="form.steps.push({ title: '', text: '' })"><Plus class="size-4" aria-hidden="true" /> Ajouter une étape</button>
                    </div>
                    <div class="flex flex-col gap-2 sm:col-span-2">
                        <span class="lbl">Questions fréquentes</span>
                        <div v-for="(q, k) in form.faq" :key="k" class="soft flex flex-col gap-2 p-3">
                            <div class="flex gap-2">
                                <input v-model="q.question" class="input flex-1" :aria-label="`Question ${k + 1}`" placeholder="Question" maxlength="255" />
                                <button type="button" class="icon-btn size-9" :aria-label="`Retirer la question ${k + 1}`" @click="form.faq.splice(k, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
                            </div>
                            <textarea v-model="q.answer" class="textarea" rows="2" :aria-label="`Réponse ${k + 1}`" placeholder="Réponse" maxlength="2000" />
                        </div>
                        <button type="button" class="btn btn-ghost btn-sm self-start" @click="form.faq.push({ question: '', answer: '' })"><Plus class="size-4" aria-hidden="true" /> Ajouter une question</button>
                    </div>

                    <label class="check"><input v-model="form.is_featured" type="checkbox" /> Mettre en avant</label>
                    <div class="field"><label for="i-status">Statut</label><select id="i-status" v-model="form.status" class="select"><option value="published">Publié</option><option value="draft">Brouillon</option></select></div>
                </fieldset>
                <div v-if="canManage" class="flex flex-wrap justify-end gap-2.5 border-t border-line pt-4">
                    <button v-if="item && !creating" type="button" class="btn btn-ghost text-err" @click="destroy"><Trash2 class="size-4" aria-hidden="true" /> Supprimer</button>
                    <button type="submit" class="btn btn-navy" :disabled="form.processing">Enregistrer l’élément</button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
