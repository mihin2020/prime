<script setup lang="ts">
import AdminTabs from '@/components/certificats/AdminTabs.vue';
import Preview from '@/components/certificats/Preview.vue';
import type { Option } from '@/components/certificats/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { Eye, Plus, Trash2, Upload } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

interface TemplateRow {
    ulid: string;
    name: string;
    kind: string;
    orientation: string;
    design: string;
    primary_color: string;
    accent_color: string;
    heading: string;
    body: string;
    compliance_note: string | null;
    signatory_name: string | null;
    signatory_title: string | null;
    is_active: boolean;
    is_default: boolean;
    signature_url: string | null;
    preview_url: string;
    certificates_count: number;
}

/** Éditeur des modèles de certificats (maquette AdminCertificats, CRT-01 à CRT-03). */
const props = defineProps<{ templates: TemplateRow[]; kinds: Option[]; orientations: Option[]; designs: Option[]; variables: string[] }>();

const initial = typeof window !== 'undefined' ? new URLSearchParams(window.location.search).get('modele') : null;
const selectedUlid = ref<string | null>(props.templates.find((t) => t.ulid === initial)?.ulid ?? props.templates[0]?.ulid ?? null);
const selected = computed(() => props.templates.find((t) => t.ulid === selectedUlid.value) ?? null);

function blank() {
    return {
        name: '',
        kind: 'certificate',
        orientation: 'landscape',
        design: 'classique',
        primary_color: '#0A325D',
        accent_color: '#C19537',
        heading: 'CERTIFICAT DE RÉUSSITE',
        body: 'pour avoir suivi avec succès la formation {{formation}}',
        compliance_note: '',
        signatory_name: '',
        signatory_title: '',
        is_active: true,
        is_default: false,
        signature: null as File | null,
        remove_signature: false,
    };
}
function fromTemplate(t: TemplateRow) {
    return { ...blank(), ...t, compliance_note: t.compliance_note ?? '', signatory_name: t.signatory_name ?? '', signatory_title: t.signatory_title ?? '', signature: null, remove_signature: false };
}

const form = useForm(selected.value ? fromTemplate(selected.value) : blank());
watch(selected, (t) => {
    const data = t ? fromTemplate(t) : blank();
    form.defaults(data);
    form.reset();
    form.clearErrors();
});

const sample = (body: string) => body.replace(/\{\{\s*formation\s*\}\}/g, 'Communication verbale et non verbale').replace(/\{\{\s*nom\s*\}\}/g, 'Awa OUÉDRAOGO').replace(/\{\{\s*heures\s*\}\}/g, '2 h 30').replace(/\{\{\s*note\s*\}\}/g, '92 %').replace(/\{\{\s*date\s*\}\}/g, '20 novembre 2026').replace(/\{\{\s*formatrice\s*\}\}/g, 'Aissata A. BELEM');
const previewBody = computed(() => sample(form.body));

function onFile(e: Event) {
    form.signature = (e.target as HTMLInputElement).files?.[0] ?? null;
}
function save() {
    if (selected.value) {
        form.transform((d) => ({ ...d, _method: 'put' })).post(route('admin.certificates.templates.update', selected.value.ulid), { forceFormData: true, preserveScroll: true });
    } else {
        form.transform((d) => d).post(route('admin.certificates.templates.store'), { forceFormData: true, preserveScroll: true });
    }
}
function destroy() {
    if (!selected.value || !confirm(`Supprimer le modèle « ${selected.value.name} » ? Les certificats déjà délivrés restent valides.`)) return;
    router.delete(route('admin.certificates.templates.destroy', selected.value.ulid));
}
</script>

<template>
    <AppLayout space="admin" title="Modèles de certificats" active="certs">
        <div class="flex flex-col gap-6">
            <AdminTabs active="templates" />
            <div class="flex flex-wrap items-start gap-6">
                <section class="flex min-w-0 flex-[3_1_620px] flex-col gap-5" aria-label="Modèles et aperçu">
                    <div class="grid grid-cols-2 gap-3.5 md:grid-cols-3">
                        <button v-for="t in templates" :key="t.ulid" type="button" class="card lift flex cursor-pointer flex-col gap-2 p-2.5 text-left" :class="{ 'border-2 border-navy': t.ulid === selectedUlid }" :aria-pressed="t.ulid === selectedUlid" @click="selectedUlid = t.ulid">
                            <Preview :design="t.design" :primary="t.primary_color" :accent="t.accent_color" :heading="t.heading" :body="sample(t.body)" :signatory="t.signatory_name" :portrait="t.orientation === 'portrait'" />
                            <span class="flex flex-wrap items-center gap-1.5 text-[13px]">
                                <b>{{ t.name }}</b>
                                <span v-if="t.is_default" class="chip c-gold">Par défaut</span>
                                <span v-if="!t.is_active" class="chip c-mute">Inactif</span>
                            </span>
                        </button>
                        <button type="button" class="card flex min-h-32 cursor-pointer flex-col items-center justify-center gap-2 border-dashed text-sm muted" :class="{ 'border-2 border-navy': !selected }" @click="selectedUlid = null"><Plus class="size-6" aria-hidden="true" /> Nouveau modèle</button>
                    </div>
                    <div class="flex justify-center rounded-2xl bg-[#E9EEF5] p-4 sm:p-7">
                        <div class="w-full" :class="form.orientation === 'portrait' ? 'max-w-[460px]' : 'max-w-[760px]'">
                            <Preview :design="form.design" :primary="form.primary_color" :accent="form.accent_color" :heading="form.heading" :body="previewBody" :signatory="form.signatory_name" :portrait="form.orientation === 'portrait'" />
                        </div>
                    </div>
                </section>

                <form class="card flex flex-[1_1_320px] flex-col gap-3.5 p-[22px]" novalidate @submit.prevent="save">
                    <h2 class="text-[17px] font-semibold">{{ selected ? `Modèle : ${selected.name}` : 'Nouveau modèle' }}</h2>
                    <div class="field">
                        <label for="t-name">Nom du modèle</label>
                        <input id="t-name" v-model="form.name" class="input" :class="{ 'is-err': form.errors.name }" required />
                        <span v-if="form.errors.name" class="err-t">{{ form.errors.name }}</span>
                    </div>
                    <div class="field">
                        <label for="t-design">Mise en page</label>
                        <select id="t-design" v-model="form.design" class="select"><option v-for="d in designs" :key="d.value" :value="d.value">{{ d.label }}</option></select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field">
                            <label for="t-kind">Nature</label>
                            <select id="t-kind" v-model="form.kind" class="select"><option v-for="k in kinds" :key="k.value" :value="k.value">{{ k.label }}</option></select>
                        </div>
                        <div class="field">
                            <label for="t-or">Page</label>
                            <select id="t-or" v-model="form.orientation" class="select"><option v-for="o in orientations" :key="o.value" :value="o.value">{{ o.label }}</option></select>
                        </div>
                        <div class="field">
                            <label for="t-c1">Couleur principale</label>
                            <input id="t-c1" v-model="form.primary_color" type="color" class="input h-[42px] p-1" />
                            <span v-if="form.errors.primary_color" class="err-t">{{ form.errors.primary_color }}</span>
                        </div>
                        <div class="field">
                            <label for="t-c2">Couleur d’accent</label>
                            <input id="t-c2" v-model="form.accent_color" type="color" class="input h-[42px] p-1" />
                            <span v-if="form.errors.accent_color" class="err-t">{{ form.errors.accent_color }}</span>
                        </div>
                    </div>
                    <div class="field">
                        <label for="t-head">Intitulé</label>
                        <input id="t-head" v-model="form.heading" class="input" :class="{ 'is-err': form.errors.heading }" required />
                        <span v-if="form.errors.heading" class="err-t">{{ form.errors.heading }}</span>
                    </div>
                    <div class="field">
                        <label for="t-body">Texte</label>
                        <textarea id="t-body" v-model="form.body" class="textarea" rows="3" :class="{ 'is-err': form.errors.body }" aria-describedby="t-body-help" required />
                        <span v-if="form.errors.body" class="err-t">{{ form.errors.body }}</span>
                        <span id="t-body-help" class="help">Variables : <code v-for="v in variables" :key="v" class="mr-1">{{ `\{\{${v}\}\}` }}</code></span>
                    </div>
                    <div class="field">
                        <label for="t-comp">Mention réglementaire (facultative)</label>
                        <input id="t-comp" v-model="form.compliance_note" class="input" placeholder="Conforme au règlement n°07/2009/CM/UEMOA" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="field"><label for="t-sn">Signataire</label><input id="t-sn" v-model="form.signatory_name" class="input" /></div>
                        <div class="field"><label for="t-st">Fonction</label><input id="t-st" v-model="form.signatory_title" class="input" /></div>
                    </div>
                    <div class="field">
                        <span class="lbl">Signature numérisée</span>
                        <img v-if="selected?.signature_url && !form.remove_signature" :src="selected.signature_url" alt="Signature actuelle" class="max-h-14 self-start" />
                        <label class="btn btn-ghost btn-sm cursor-pointer self-start">
                            <Upload class="size-3.5" aria-hidden="true" /> {{ form.signature ? form.signature.name : 'Téléverser (PNG transparent)' }}
                            <input type="file" accept="image/png,image/jpeg" class="sr-only" @change="onFile" />
                        </label>
                        <label v-if="selected?.signature_url" class="check text-[13px]"><input v-model="form.remove_signature" type="checkbox" /> Retirer la signature</label>
                        <span v-if="form.errors.signature" class="err-t">{{ form.errors.signature }}</span>
                    </div>
                    <label class="check text-[13px]"><input v-model="form.is_active" type="checkbox" /> Modèle actif</label>
                    <label class="check text-[13px]"><input v-model="form.is_default" type="checkbox" /> Modèle par défaut pour cette nature</label>
                    <div class="flex flex-wrap gap-2.5 border-t border-line pt-3.5">
                        <a v-if="selected" :href="selected.preview_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm flex-1"><Eye class="size-3.5" aria-hidden="true" /> Aperçu PDF</a>
                        <button type="submit" class="btn btn-navy btn-sm flex-1" :disabled="form.processing">Enregistrer</button>
                    </div>
                    <button v-if="selected" type="button" class="btn btn-ghost btn-sm self-start text-err" @click="destroy"><Trash2 class="size-3.5" aria-hidden="true" /> Supprimer ({{ selected.certificates_count }} certificat(s) délivré(s))</button>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
