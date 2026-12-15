<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

/** Temps restant avant une date (heure de Ouagadougou, GMT). */
const props = defineProps<{ date: string; done: string }>();
const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 1000)));
onBeforeUnmount(() => clearInterval(timer));
const left = computed(() => Math.floor((Date.parse(`${props.date}:00Z`) - now.value) / 1000));
const parts = computed(() => [
    [Math.floor(left.value / 86400), 'jours'],
    [Math.floor(left.value / 3600) % 24, 'heures'],
    [Math.floor(left.value / 60) % 60, 'minutes'],
    [left.value % 60, 'secondes'],
]);
</script>

<template>
    <p v-if="!(left > 0)" class="text-lg font-semibold">{{ done }}</p>
    <div v-else class="inline-flex flex-wrap gap-3" role="timer">
        <div v-for="p in parts" :key="p[1]" class="card min-w-[82px] px-3 py-4 text-center">
            <b class="block text-2xl text-navy tabular-nums">{{ p[0] }}</b><span class="text-[12px] text-muted">{{ p[1] }}</span>
        </div>
    </div>
</template>
