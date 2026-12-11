<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Compteur animé (chiffres clés, CDC §5.3). Démarre à l'apparition à l'écran ;
 * affiche directement la valeur finale si l'utilisateur a choisi de réduire les animations.
 * La valeur exacte est toujours exposée aux lecteurs d'écran.
 */
const props = defineProps<{ value: string }>();
const match = props.value.replace(/\s/g, '').match(/^(\d+)(.*)$/);
const target = match ? parseInt(match[1], 10) : null;
const tail = match ? match[2] : '';
const shown = ref(target === null ? props.value : '0' + tail);
const el = ref<HTMLElement | null>(null);
let observer: IntersectionObserver | null = null;
let frame = 0;

function run() {
    if (target === null) return;
    const start = performance.now();
    const duration = 1400;
    const step = (now: number) => {
        const p = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - p, 3);
        shown.value = String(Math.round(target * eased)) + tail;
        if (p < 1) frame = requestAnimationFrame(step);
    };
    frame = requestAnimationFrame(step);
}

onMounted(() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (target === null || reduce || !('IntersectionObserver' in window)) {
        shown.value = props.value;
        return;
    }
    observer = new IntersectionObserver((entries) => {
        if (entries.some((e) => e.isIntersecting)) {
            observer?.disconnect();
            run();
        }
    });
    if (el.value) observer.observe(el.value);
});

onBeforeUnmount(() => {
    observer?.disconnect();
    cancelAnimationFrame(frame);
});
</script>

<template>
    <span ref="el"><span aria-hidden="true">{{ shown }}</span><span class="sr-only">{{ value }}</span></span>
</template>
