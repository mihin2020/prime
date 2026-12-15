<script setup lang="ts">
import { computed } from 'vue';

/** Radar SVG fait main : une courbe interne (marine) et une courbe externe (or), échelle 1 à 5. */
interface Dim {
    label: string;
    internal: number | null;
    external: number | null;
}
const props = defineProps<{ dimensions: Dim[]; size?: number }>();
const size = computed(() => props.size ?? 360);
const c = computed(() => size.value / 2);
const r = computed(() => c.value - 62);
const n = computed(() => props.dimensions.length);
const point = (i: number, v: number, k = 1) => {
    const a = (2 * Math.PI * i) / n.value;
    return { x: c.value + r.value * k * (v / 5) * Math.sin(a), y: c.value - r.value * k * (v / 5) * Math.cos(a) };
};
const poly = (vals: (number | null)[]) => vals.map((v, i) => { const p = point(i, v ?? 0); return `${p.x.toFixed(1)},${p.y.toFixed(1)}`; }).join(' ');
const grid = computed(() => [1, 2, 3, 4, 5].map((l) => props.dimensions.map((_, i) => { const p = point(i, l); return `${p.x.toFixed(1)},${p.y.toFixed(1)}`; }).join(' ')));
const labels = computed(() => props.dimensions.map((d, i) => ({ ...point(i, 5.9), text: d.label })));
</script>

<template>
    <figure class="m-0">
        <svg :viewBox="`0 0 ${size} ${size}`" class="mx-auto w-full max-w-[420px]" role="img" aria-label="Radar des scores par dimension (échelle de 1 à 5)">
            <polygon v-for="(g, i) in grid" :key="i" :points="g" fill="none" stroke="#d9dde5" />
            <polygon :points="poly(dimensions.map((d) => d.internal))" fill="#1b2a4a" fill-opacity="0.18" stroke="#1b2a4a" stroke-width="2" />
            <polygon :points="poly(dimensions.map((d) => d.external))" fill="#b8860b" fill-opacity="0.18" stroke="#b8860b" stroke-width="2" />
            <text v-for="(l, i) in labels" :key="i" :x="l.x" :y="l.y" font-size="11" text-anchor="middle" fill="#1b2a4a">{{ l.text }}</text>
        </svg>
        <figcaption class="mt-2 flex justify-center gap-4 text-xs">
            <span class="flex items-center gap-1"><i class="inline-block size-3 rounded-sm bg-navy" aria-hidden="true" /> Interne</span>
            <span class="flex items-center gap-1"><i class="inline-block size-3 rounded-sm bg-gold" aria-hidden="true" /> Externe</span>
        </figcaption>
    </figure>
</template>
