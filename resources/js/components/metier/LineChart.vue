<script setup lang="ts">
import { computed } from 'vue';

/** Courbe SVG simple des mesures d'un indicateur, avec lignes de départ et de cible. */
const props = defineProps<{ points: { date: string; value: number }[]; baseline: number; target: number; unit?: string | null }>();
const W = 560, H = 240, PAD = 36;
const values = computed(() => [...props.points.map((p) => p.value), props.baseline, props.target]);
const min = computed(() => Math.min(...values.value));
const max = computed(() => Math.max(...values.value));
const y = (v: number) => H - PAD - ((v - min.value) / (max.value - min.value || 1)) * (H - 2 * PAD);
const x = (i: number) => PAD + (props.points.length <= 1 ? 0 : (i * (W - 2 * PAD)) / (props.points.length - 1));
const path = computed(() => props.points.map((p, i) => `${i ? 'L' : 'M'}${x(i).toFixed(1)},${y(p.value).toFixed(1)}`).join(' '));
</script>

<template>
    <svg :viewBox="`0 0 ${W} ${H}`" class="w-full max-w-[640px]" role="img" aria-label="Évolution de l’indicateur">
        <line :x1="PAD" :x2="W - PAD" :y1="y(baseline)" :y2="y(baseline)" stroke="#9aa3b2" stroke-dasharray="4 4" />
        <text :x="W - PAD" :y="y(baseline) - 4" font-size="10" text-anchor="end" fill="#6b7280">Départ {{ baseline }}</text>
        <line :x1="PAD" :x2="W - PAD" :y1="y(target)" :y2="y(target)" stroke="#2e7d32" stroke-dasharray="4 4" />
        <text :x="W - PAD" :y="y(target) - 4" font-size="10" text-anchor="end" fill="#2e7d32">Cible {{ target }}</text>
        <path :d="path" fill="none" stroke="#1b2a4a" stroke-width="2.5" />
        <g v-for="(p, i) in points" :key="p.date">
            <circle :cx="x(i)" :cy="y(p.value)" r="4" fill="#b8860b" />
            <text :x="x(i)" :y="y(p.value) - 8" font-size="10" text-anchor="middle" fill="#1b2a4a">{{ p.value }}</text>
            <text :x="x(i)" :y="H - 10" font-size="9" text-anchor="middle" fill="#6b7280">{{ p.date }}</text>
        </g>
    </svg>
</template>
