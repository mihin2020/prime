<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatNumber } from '@/lib/format';
import { computed } from 'vue';

const props = defineProps<{
    kpis: { label: string; value: number | string; hint?: string }[];
    signups?: { label: string; value: number }[];
    sessions?: { title: string; cohort: string; starts_at: string }[];
}>();

// Graphique en barres SVG dessiné à la main (inscriptions des 8 dernières semaines).
const W = 480;
const H = 160;
const bars = computed(() => {
    const data = props.signups ?? [];
    const max = Math.max(1, ...data.map((d) => d.value));
    const bw = data.length ? W / data.length : W;
    return data.map((d, i) => {
        const h = Math.round((d.value / max) * (H - 30));
        return { ...d, x: i * bw + bw * 0.15, w: bw * 0.7, y: H - 20 - h, h, cx: i * bw + bw / 2 };
    });
});
</script>

<template>
    <AppLayout space="admin" title="Tableau de bord" active="dash">
        <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicateurs">
            <div v-for="k in kpis" :key="k.label" class="kpi">
                <span class="text-[12px] muted">{{ k.label }}</span>
                <b>{{ typeof k.value === 'number' ? formatNumber(k.value) : k.value }}</b>
                <span v-if="k.hint" class="chip c-info self-start">{{ k.hint }}</span>
            </div>
        </section>

        <div class="mt-6 grid gap-6 lg:grid-cols-2">
            <section v-if="signups?.length" class="card p-5" aria-label="Inscriptions par semaine">
                <h2 class="mb-3 text-[15px] font-semibold">Inscriptions par semaine</h2>
                <svg :viewBox="`0 0 ${W} ${H}`" class="h-auto w-full" role="img" aria-label="Histogramme des inscriptions des 8 dernières semaines">
                    <g v-for="b in bars" :key="b.label">
                        <rect :x="b.x" :y="b.y" :width="b.w" :height="b.h" rx="3" class="fill-navy" />
                        <text :x="b.cx" :y="b.y - 4" text-anchor="middle" font-size="11" class="fill-ink">{{ b.value }}</text>
                        <text :x="b.cx" :y="H - 5" text-anchor="middle" font-size="10" class="fill-muted">{{ b.label }}</text>
                    </g>
                </svg>
            </section>
            <section class="card p-5" aria-label="Prochaines séances">
                <h2 class="mb-3 text-[15px] font-semibold">Prochaines séances</h2>
                <p v-if="!sessions?.length" class="text-sm muted">Aucune séance planifiée.</p>
                <ul v-else class="flex flex-col gap-2">
                    <li v-for="(s, i) in sessions" :key="i" class="flex items-center justify-between gap-3 text-sm">
                        <span><b>{{ s.title }}</b> <span class="muted">· {{ s.cohort }}</span></span>
                        <time :datetime="s.starts_at" class="muted">{{ formatDate(s.starts_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</time>
                    </li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
