<script setup lang="ts">
import { Check, Copy } from 'lucide-vue-next';
import { ref } from 'vue';

/** Lien à copier (liens signés). */
const props = defineProps<{ href: string; label?: string }>();
const copied = ref(false);
async function copy() {
    await navigator.clipboard?.writeText(props.href);
    copied.value = true;
    setTimeout(() => (copied.value = false), 1800);
}
</script>

<template>
    <div class="flex items-center gap-2">
        <input class="input min-h-9 min-w-0 flex-1 text-[11px]" readonly :value="href" :aria-label="label ?? 'Lien'" @focus="($event.target as HTMLInputElement).select()" />
        <button type="button" class="btn btn-ghost btn-sm" :aria-label="'Copier ' + (label ?? 'le lien')" @click="copy">
            <component :is="copied ? Check : Copy" class="size-3.5" aria-hidden="true" />{{ copied ? 'Copié' : 'Copier' }}
        </button>
    </div>
</template>
