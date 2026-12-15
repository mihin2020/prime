<script setup lang="ts">
import { Plus, Trash2 } from 'lucide-vue-next';
import { uid } from './util';

/**
 * Éditeur de sections pondérées contenant des critères.
 * mode « diagnostic » : dimensions (poids) et critères ; mode « grid » : sections et critères pondérés avec preuve facultative.
 */
interface Criterion { key: string; label: string; weight?: number; proof?: boolean }
interface Section { key: string; label: string; weight: number; criteria: Criterion[] }
const props = defineProps<{ mode: 'diagnostic' | 'grid'; errors?: Record<string, string> }>();
const sections = defineModel<Section[]>({ required: true });
const word = props.mode === 'diagnostic' ? 'dimension' : 'section';

const addSection = () => sections.value.push({ key: uid('s'), label: '', weight: 1, criteria: [{ key: uid('c'), label: '', ...(props.mode === 'grid' ? { weight: 1, proof: false } : {}) }] });
const addCriterion = (s: Section) => s.criteria.push({ key: uid('c'), label: '', ...(props.mode === 'grid' ? { weight: 1, proof: false } : {}) });
</script>

<template>
    <div class="flex flex-col gap-4">
        <fieldset v-for="(s, si) in sections" :key="s.key" class="card flex flex-col gap-3 p-4">
            <legend class="sr-only">{{ word }} {{ si + 1 }}</legend>
            <div class="flex flex-wrap items-end gap-3">
                <div class="field min-w-56 flex-1"><label :for="`s-${s.key}`">Nom de la {{ word }}</label><input :id="`s-${s.key}`" v-model="s.label" class="input" required /></div>
                <div class="field w-24"><label :for="`w-${s.key}`">Poids</label><input :id="`w-${s.key}`" v-model.number="s.weight" type="number" min="0.1" max="10" step="0.1" class="input" required /></div>
                <button type="button" class="btn btn-ghost btn-sm" :aria-label="`Supprimer la ${word} ${s.label}`" :disabled="sections.length <= 1" @click="sections.splice(si, 1)"><Trash2 class="size-3.5" aria-hidden="true" /></button>
            </div>
            <ul class="m-0 flex list-none flex-col gap-2 p-0">
                <li v-for="(c, ci) in s.criteria" :key="c.key" class="flex flex-wrap items-center gap-2">
                    <label :for="`c-${c.key}`" class="sr-only">Critère {{ ci + 1 }}</label>
                    <input :id="`c-${c.key}`" v-model="c.label" class="input min-w-56 flex-1" placeholder="Critère évalué" required />
                    <template v-if="mode === 'grid'">
                        <label :for="`cw-${c.key}`" class="sr-only">Poids du critère</label>
                        <input :id="`cw-${c.key}`" v-model.number="c.weight" type="number" min="0.1" max="10" step="0.1" class="input w-20" />
                        <label class="check text-xs"><input v-model="c.proof" type="checkbox" /> Preuve photo</label>
                    </template>
                    <button type="button" class="btn btn-ghost btn-sm" aria-label="Supprimer le critère" :disabled="s.criteria.length <= 1" @click="s.criteria.splice(ci, 1)"><Trash2 class="size-3.5" aria-hidden="true" /></button>
                </li>
            </ul>
            <div><button type="button" class="btn btn-ghost btn-sm" @click="addCriterion(s)"><Plus class="size-3.5" aria-hidden="true" /> Ajouter un critère</button></div>
        </fieldset>
        <div><button type="button" class="btn btn-navy btn-sm" @click="addSection"><Plus class="size-3.5" aria-hidden="true" /> Ajouter une {{ word }}</button></div>
        <p v-if="errors && Object.keys(errors).length" class="err-t">Vérifiez les champs obligatoires de la configuration.</p>
    </div>
</template>
