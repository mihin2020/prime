<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { CircleCheck, CircleX, X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

/** Affiche les messages flash `success` / `error` envoyés par le serveur. */
const { flash } = useShared();
const items = ref<{ id: number; type: 'success' | 'error'; text: string }[]>([]);
let seq = 0;

watch(
    flash,
    (f) => {
        if (f?.success) push('success', f.success);
        if (f?.error) push('error', f.error);
    },
    { immediate: true },
);

function push(type: 'success' | 'error', text: string) {
    const id = ++seq;
    items.value.push({ id, type, text });
    setTimeout(() => dismiss(id), 6000);
}

function dismiss(id: number) {
    items.value = items.value.filter((i) => i.id !== id);
}
</script>

<template>
    <div class="fixed top-4 right-4 z-[60] flex w-[min(380px,calc(100vw-2rem))] flex-col gap-3" aria-live="polite">
        <div v-for="t in items" :key="t.id" class="toast" :role="t.type === 'error' ? 'alert' : 'status'" :class="{ 'border-[#f5c2bc]': t.type === 'error' }">
            <CircleCheck v-if="t.type === 'success'" class="size-[22px] flex-none text-ok" aria-hidden="true" />
            <CircleX v-else class="size-[22px] flex-none text-err" aria-hidden="true" />
            <span class="flex-1">{{ t.text }}</span>
            <button type="button" class="text-muted" aria-label="Fermer le message" @click="dismiss(t.id)"><X class="size-4" aria-hidden="true" /></button>
        </div>
    </div>
</template>
