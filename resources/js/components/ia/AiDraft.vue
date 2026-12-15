<script setup lang="ts">
import { Check, ClipboardCopy, Sparkles } from 'lucide-vue-next';
import { ref } from 'vue';

/**
 * Brouillon généré par l'IA : texte non fiable, affiché échappé (jamais de v-html).
 * Le bouton « Insérer dans la leçon » émet `insert` (à brancher dans l'éditeur de cours).
 */
const props = defineProps<{ text: string; label?: string; insertable?: boolean }>();
const emit = defineEmits<{ insert: [text: string] }>();

const copied = ref(false);
async function copy() {
    try {
        await navigator.clipboard.writeText(props.text);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch {
        copied.value = false;
    }
}
</script>

<template>
    <section class="card flex flex-col gap-3 p-4" aria-label="Brouillon généré par l’IA">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="chip c-gold"><Sparkles class="size-3.5" aria-hidden="true" /> Brouillon IA{{ label ? ' : ' + label : '' }}</span>
            <span class="text-xs muted">À relire et corriger avant tout enregistrement.</span>
        </div>
        <pre class="max-h-[28rem] overflow-auto whitespace-pre-wrap rounded-lg bg-soft p-3 font-sans text-sm leading-relaxed text-ink">{{ text }}</pre>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="btn btn-ghost btn-sm" @click="copy">
                <component :is="copied ? Check : ClipboardCopy" class="size-3.5" aria-hidden="true" /> {{ copied ? 'Copié' : 'Copier' }}
            </button>
            <button v-if="insertable" type="button" class="btn btn-navy btn-sm" @click="emit('insert', text)">Insérer dans la leçon</button>
        </div>
    </section>
</template>
