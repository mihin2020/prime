<script setup lang="ts">
import { Plus, Trash2 } from 'lucide-vue-next';
import { uid } from './util';

/** Éditeur de questions d'enquête : note (1 à 5), choix unique ou texte libre. */
interface Question { key: string; type: 'rating' | 'choice' | 'text'; label: string; required?: boolean; options?: string[] }
const questions = defineModel<Question[]>({ required: true });
const add = () => questions.value.push({ key: uid('q'), type: 'rating', label: '', required: false, options: [] });
const setOptions = (q: Question, text: string) => (q.options = text.split('\n').map((l) => l.trim()).filter(Boolean));
</script>

<template>
    <div class="flex flex-col gap-3">
        <div v-for="(q, i) in questions" :key="q.key" class="card flex flex-col gap-3 p-4">
            <div class="flex flex-wrap items-end gap-3">
                <div class="field min-w-56 flex-1"><label :for="`q-${q.key}`">Question {{ i + 1 }}</label><input :id="`q-${q.key}`" v-model="q.label" class="input" required /></div>
                <div class="field w-40"><label :for="`t-${q.key}`">Type</label>
                    <select :id="`t-${q.key}`" v-model="q.type" class="select"><option value="rating">Note de 1 à 5</option><option value="choice">Choix</option><option value="text">Texte libre</option></select>
                </div>
                <label class="check text-xs"><input v-model="q.required" type="checkbox" /> Obligatoire</label>
                <button type="button" class="btn btn-ghost btn-sm" aria-label="Supprimer la question" :disabled="questions.length <= 1" @click="questions.splice(i, 1)"><Trash2 class="size-3.5" aria-hidden="true" /></button>
            </div>
            <div v-if="q.type === 'choice'" class="field"><label :for="`o-${q.key}`">Options (une par ligne)</label>
                <textarea :id="`o-${q.key}`" class="textarea" rows="3" :value="(q.options ?? []).join('\n')" @input="setOptions(q, ($event.target as HTMLTextAreaElement).value)" />
            </div>
        </div>
        <div><button type="button" class="btn btn-navy btn-sm" @click="add"><Plus class="size-3.5" aria-hidden="true" /> Ajouter une question</button></div>
    </div>
</template>
