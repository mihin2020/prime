<script setup lang="ts">
import ConstructeurTabs from '@/components/constructeur/ConstructeurTabs.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-vue-next';

interface Field { key?: string; label: string; type: string; required: boolean; help: string | null; options: string[] }
interface FormDef { id: string; name: string; fields: Field[]; notify_email: string | null; submit_label: string; success_message: string; is_active: boolean }
const props = defineProps<{ form: FormDef | null }>();

const TYPES: [string, string][] = [['text', 'Texte'], ['email', 'E-mail'], ['phone', 'Téléphone'], ['textarea', 'Zone de texte'], ['select', 'Liste déroulante'], ['checkbox', 'Cases à cocher'], ['consent', 'Consentement']];
const state = useForm({
    name: props.form?.name ?? '',
    notify_email: props.form?.notify_email ?? '',
    submit_label: props.form?.submit_label ?? 'Envoyer',
    success_message: props.form?.success_message ?? 'Merci, votre demande a bien été envoyée.',
    is_active: props.form?.is_active ?? true,
    fields: (props.form?.fields ?? [
        { label: 'Nom', type: 'text', required: true, help: null, options: [] },
        { label: 'Prénom', type: 'text', required: true, help: null, options: [] },
    ]).map((f) => ({ ...f, options: [...(f.options ?? [])] })) as Field[],
});

const hasOptions = (t: string) => t === 'select' || t === 'checkbox';
const add = () => state.fields.length < 30 && state.fields.push({ label: '', type: 'text', required: false, help: null, options: [] });
function move(i: number, d: number) {
    const j = i + d;
    if (j < 0 || j >= state.fields.length) return;
    [state.fields[i], state.fields[j]] = [state.fields[j], state.fields[i]];
}
const err = (k: string) => (state.errors as Record<string, string>)[k];
function submit() {
    const opts = { preserveScroll: true };
    if (props.form) state.put(route('admin.builder.forms.update', props.form.id), opts);
    else state.post(route('admin.builder.forms.store'));
}
// Les options sont saisies une par ligne.
const optionsText = (f: Field) => f.options.join('\n');
const setOptions = (f: Field, v: string) => (f.options = v.split('\n').map((s) => s.trim()).filter(Boolean));
</script>

<template>
    <AppLayout space="admin" :title="form ? 'Modifier le formulaire' : 'Nouveau formulaire'" active="builder">
        <ConstructeurTabs current="forms" />
        <form class="flex max-w-3xl flex-col gap-5" novalidate @submit.prevent="submit">
            <div class="card grid gap-4 p-5 sm:grid-cols-2">
                <div class="field"><label for="f-name">Nom du formulaire</label><input id="f-name" v-model="state.name" class="input" maxlength="120" required /><span v-if="err('name')" class="err-t" role="alert">{{ err('name') }}</span></div>
                <div class="field"><label for="f-mail">E-mail de notification</label><input id="f-mail" v-model="state.notify_email" type="email" class="input" /><span class="help">Chaque réponse est envoyée à cette adresse (en file).</span><span v-if="err('notify_email')" class="err-t" role="alert">{{ err('notify_email') }}</span></div>
                <div class="field"><label for="f-btn">Texte du bouton</label><input id="f-btn" v-model="state.submit_label" class="input" maxlength="60" /></div>
                <div class="field"><label for="f-ok">Message de confirmation</label><input id="f-ok" v-model="state.success_message" class="input" maxlength="300" /></div>
                <label class="check sm:col-span-2"><input v-model="state.is_active" type="checkbox" /> <span>Formulaire actif (accepte les réponses)</span></label>
            </div>

            <section class="flex flex-col gap-3" aria-label="Champs">
                <h2 class="text-lg font-semibold text-navy">Champs</h2>
                <p v-if="err('fields')" class="err-t" role="alert">{{ err('fields') }}</p>
                <fieldset v-for="(f, i) in state.fields" :key="i" class="card grid gap-3 p-4 sm:grid-cols-2">
                    <legend class="px-1 text-[12px] muted">Champ {{ i + 1 }}</legend>
                    <div class="field"><label :for="`fl-${i}`">Libellé</label><input :id="`fl-${i}`" v-model="f.label" class="input" maxlength="160" /><span v-if="err(`fields.${i}.label`)" class="err-t" role="alert">{{ err(`fields.${i}.label`) }}</span></div>
                    <div class="field"><label :for="`ft-${i}`">Type</label><select :id="`ft-${i}`" v-model="f.type" class="select"><option v-for="t in TYPES" :key="t[0]" :value="t[0]">{{ t[1] }}</option></select></div>
                    <div class="field"><label :for="`fh-${i}`">Aide (facultatif)</label><input :id="`fh-${i}`" v-model="f.help" class="input" maxlength="200" /></div>
                    <label class="check self-end"><input v-model="f.required" type="checkbox" :disabled="f.type === 'consent'" :checked="f.type === 'consent' || f.required" /> <span>Obligatoire</span></label>
                    <div v-if="hasOptions(f.type)" class="field sm:col-span-2">
                        <label :for="`fo-${i}`">Options (une par ligne)</label>
                        <textarea :id="`fo-${i}`" class="textarea" rows="3" :value="optionsText(f)" @input="setOptions(f, ($event.target as HTMLTextAreaElement).value)" />
                    </div>
                    <div class="flex gap-1 sm:col-span-2">
                        <button type="button" class="icon-btn" aria-label="Monter le champ" @click="move(i, -1)"><ArrowUp class="size-4" aria-hidden="true" /></button>
                        <button type="button" class="icon-btn" aria-label="Descendre le champ" @click="move(i, 1)"><ArrowDown class="size-4" aria-hidden="true" /></button>
                        <button type="button" class="icon-btn !text-err" aria-label="Supprimer le champ" @click="state.fields.splice(i, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
                    </div>
                </fieldset>
                <button type="button" class="btn btn-ghost self-start" @click="add"><Plus class="size-4" aria-hidden="true" /> Ajouter un champ</button>
            </section>

            <p class="text-[13px] muted">L’anti-spam (champ piège, délai minimal, limitation de débit) est appliqué automatiquement.</p>
            <div class="flex gap-3">
                <button type="submit" class="btn btn-navy" :disabled="state.processing">Enregistrer</button>
                <Link :href="route('admin.builder.forms.index')" class="btn btn-ghost">Retour</Link>
            </div>
        </form>
    </AppLayout>
</template>
