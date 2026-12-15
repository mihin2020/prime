<script setup lang="ts">
import HoneypotField from '@/components/site/HoneypotField.vue';
import { currentGuard, spamFields } from '@/components/site/spam';
import { useForm } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';

/** Formulaire personnalisé du constructeur : champ piège, jeton horodaté, validation serveur (FORM-02, FORM-05). */
export interface FormField { key: string; label: string; type: string; required: boolean; help: string | null; options: string[] }
export interface FormDef { id: string; name: string; fields: FormField[]; submit_label: string; success_message: string }

const props = defineProps<{ def: FormDef; preview?: boolean }>();
const initial: Record<string, string | string[] | boolean> = {};
for (const f of props.def.fields) initial[f.key] = f.type === 'checkbox' ? [] : f.type === 'consent' ? false : '';
const values = reactive<Record<string, any>>({ ...initial });
const form = useForm({ ...spamFields() });
const done = ref(false);

function submit() {
    if (props.preview) return;
    form
        .transform((d) => ({ ...d, _t: currentGuard(), fields: { ...values } }))
        .post(route('builder.form.submit', props.def.id), {
            preserveScroll: true,
            onSuccess: () => {
                done.value = true;
                form.reset();
                Object.assign(values, initial);
            },
        });
}
const err = (key: string) => (form.errors as Record<string, string>)['fields.' + key];
const inputType = (t: string) => (t === 'email' ? 'email' : t === 'phone' ? 'tel' : 'text');
</script>

<template>
    <div v-if="done" class="card p-6 text-center" role="status">
        <p class="font-semibold text-navy">{{ props.def.name }}</p>
        <p class="mt-2 text-sm text-ink">{{ props.def.success_message }}</p>
    </div>
    <form v-else class="card flex flex-col gap-4 p-6 text-left text-ink" novalidate @submit.prevent="submit">
        <h3 class="text-lg font-semibold text-navy">{{ props.def.name }}</h3>
        <p v-if="(form.errors as Record<string, string>).form" class="rounded-card bg-err-bg p-3 text-sm text-err" role="alert">{{ (form.errors as Record<string, string>).form }}</p>
        <HoneypotField v-model="form.website" />
        <div v-for="f in props.def.fields" :key="f.key" class="field">
            <template v-if="f.type === 'consent'">
                <label class="check"><input v-model="values[f.key]" type="checkbox" :required="f.required" /> <span>{{ f.label }}</span></label>
            </template>
            <template v-else>
                <label :for="`${props.def.id}-${f.key}`">{{ f.label }}<span v-if="f.required" class="text-err" aria-hidden="true"> *</span></label>
                <textarea v-if="f.type === 'textarea'" :id="`${props.def.id}-${f.key}`" v-model="values[f.key]" class="textarea" rows="4" :aria-invalid="!!err(f.key)" />
                <select v-else-if="f.type === 'select'" :id="`${props.def.id}-${f.key}`" v-model="values[f.key]" class="select" :aria-invalid="!!err(f.key)">
                    <option value="">Choisir…</option>
                    <option v-for="o in f.options" :key="o" :value="o">{{ o }}</option>
                </select>
                <div v-else-if="f.type === 'checkbox'" class="flex flex-col gap-1.5">
                    <label v-for="o in f.options" :key="o" class="check"><input v-model="values[f.key]" type="checkbox" :value="o" /> <span>{{ o }}</span></label>
                </div>
                <input v-else :id="`${props.def.id}-${f.key}`" v-model="values[f.key]" class="input" :type="inputType(f.type)" :autocomplete="f.type === 'email' ? 'email' : f.type === 'phone' ? 'tel' : 'off'" :aria-invalid="!!err(f.key)" />
            </template>
            <span v-if="f.help" class="help">{{ f.help }}</span>
            <span v-if="err(f.key)" class="err-t" role="alert">{{ err(f.key) }}</span>
        </div>
        <button type="submit" class="btn btn-navy self-start" :disabled="form.processing || preview">{{ form.processing ? 'Envoi…' : props.def.submit_label }}</button>
    </form>
</template>
