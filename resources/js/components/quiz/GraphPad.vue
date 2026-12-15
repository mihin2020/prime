<script setup lang="ts">
import type { Point } from './types';
import { computed } from 'vue';

/** Repère gradué : un clic place (ou retire) un point aux coordonnées entières les plus proches. */
const props = defineProps<{ min: number; max: number; count: number }>();
const points = defineModel<Point[]>({ required: true });

const span = computed(() => Math.max(1, props.max - props.min));
const ticks = computed(() => Array.from({ length: span.value + 1 }, (_, i) => props.min + i));
const step = computed(() => (span.value > 20 ? 5 : span.value > 12 ? 2 : 1));
const px = (v: number) => ((v - props.min) / span.value) * 100;
const py = (v: number) => 100 - px(v);

function toggle(x: number, y: number) {
    const i = points.value.findIndex((p) => p[0] === x && p[1] === y);
    if (i >= 0) points.value = points.value.filter((_, k) => k !== i);
    else points.value = [...points.value, [x, y] as Point].slice(-props.count);
}
function click(e: MouseEvent) {
    const box = (e.currentTarget as SVGSVGElement).getBoundingClientRect();
    // La zone dessinée va de -8 à 108 : on revient aux coordonnées du repère.
    const u = ((e.clientX - box.left) / box.width) * 116 - 8;
    const v = ((e.clientY - box.top) / box.height) * 116 - 8;
    const x = Math.round(props.min + (u / 100) * span.value);
    const y = Math.round(props.min + ((100 - v) / 100) * span.value);
    if (x >= props.min && x <= props.max && y >= props.min && y <= props.max) toggle(x, y);
}
</script>

<template>
    <div class="flex max-w-[440px] flex-col gap-2">
        <svg viewBox="-8 -8 116 116" class="w-full cursor-crosshair rounded-xl border border-line bg-white select-none" role="img" aria-label="Repère : cliquez pour placer un point" @click="click">
            <g v-for="t in ticks" :key="t">
                <line :x1="px(t)" y1="0" :x2="px(t)" y2="100" stroke="currentColor" :class="t === 0 ? 'text-navy' : 'text-line'" :stroke-width="t === 0 ? 0.6 : 0.3" />
                <line x1="0" :y1="py(t)" x2="100" :y2="py(t)" stroke="currentColor" :class="t === 0 ? 'text-navy' : 'text-line'" :stroke-width="t === 0 ? 0.6 : 0.3" />
                <text v-if="t % step === 0" :x="px(t)" y="106" font-size="3.6" text-anchor="middle" fill="currentColor" class="text-muted">{{ t }}</text>
                <text v-if="t % step === 0" x="-3" :y="py(t) + 1.3" font-size="3.6" text-anchor="end" fill="currentColor" class="text-muted">{{ t }}</text>
            </g>
            <circle v-for="p in points" :key="p.join(';')" :cx="px(p[0])" :cy="py(p[1])" r="2.2" fill="currentColor" class="text-gold" stroke="#0b1f3a" stroke-width="0.6" />
        </svg>
        <p class="text-[12px] muted" aria-live="polite">
            {{ points.length }} / {{ count }} point(s)<template v-if="points.length"> : {{ points.map((p) => `(${p[0]} ; ${p[1]})`).join(', ') }}</template>
        </p>
    </div>
</template>
