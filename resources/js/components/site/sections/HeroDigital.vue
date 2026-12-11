<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Sparkles } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';
import { routeOr } from '../types';

/**
 * Héros sombre de l'accueil Digital (CDC §6.3) : mots qui défilent et exemple
 * de tableau de bord d'impact (données illustratives, signalées comme telles).
 */
const words = ['mutualité', 'protection sociale', 'cohésion'];
const current = ref(0);
let timer: ReturnType<typeof setInterval> | undefined;
onMounted(() => {
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(() => (current.value = (current.value + 1) % words.length), 2600);
});
onUnmounted(() => clearInterval(timer));

const kpis = [
    { label: 'Score d’accueil', value: '82', unit: '/100', delta: '+31' },
    { label: 'Satisfaction patients', value: '4,6', unit: '/5', delta: '+0,9' },
    { label: 'Réclamations / mois', value: '3', unit: '', delta: '−9' },
    { label: 'Rejets tiers payant', value: '4 %', unit: '', delta: '−7 pts' },
];
const bars = [
    ['38%', '#DCE6F2'], ['44%', '#DCE6F2'], ['52%', '#9DB2CE'], ['63%', '#9DB2CE'], ['74%', '#0A325D'], ['82%', '#0A325D'], ['90%', '#C19537'],
];
</script>

<template>
    <section class="relative overflow-hidden bg-navy-900 text-white">
        <span aria-hidden="true" class="absolute -top-[120px] -right-[120px] size-[520px] rounded-full border border-[#16375e]" />
        <span aria-hidden="true" class="absolute -top-10 -right-10 size-[360px] rounded-full border border-[#16375e]" />
        <div class="wrap relative flex flex-col items-center gap-[22px] pt-16 text-center md:pt-[88px]">
            <span class="tag border-[#16375e] bg-[#0f2e52] text-gold-100"><Sparkles class="size-3.5" aria-hidden="true" /> Nouveau : 3 certificats en ligne en 2027</span>
            <h1 class="max-w-[900px] text-[36px] leading-[1.1] font-bold tracking-[-.02em] !text-white md:text-[58px]">
                Formez vos équipes, pilotez vos organisations, <span class="text-gold">prouvez les résultats</span>
            </h1>
            <p class="text-lg text-[#c9d5e6]">
                L’expertise en
                <span class="inline-block min-w-[9ch] rounded-lg bg-white/10 px-2 font-semibold text-gold" aria-live="polite">{{ words[current] }}</span>
                au service de votre organisation.
            </p>
            <p class="max-w-[640px] text-[17px] text-[#c9d5e6]">Une plateforme qui réunit certificats, classes en direct, diagnostics, accompagnement et indicateurs d’impact pour les mutuelles, les acteurs de la protection sociale et les structures de santé.</p>
            <div class="flex flex-wrap justify-center gap-3.5">
                <Link :href="routeOr('devis')" class="btn btn-gold">Demander une démonstration <ArrowRight class="size-4" aria-hidden="true" /></Link>
                <Link :href="routeOr('catalogue.index', undefined, routeOr('programmes.index'))" class="btn border-[#2a5283] text-white hover:text-gold-100">Explorer les formations</Link>
            </div>
            <figure class="mt-10 w-full max-w-[1040px] rounded-t-[22px] bg-white px-4 pt-[22px] text-left text-ink shadow-[0_-10px_60px_rgba(0,0,0,.3)] sm:px-[22px]">
                <figcaption class="mb-[18px] flex flex-wrap items-center justify-between gap-2"><b>Exemple : officine cliente · indicateurs d’impact</b><span class="chip c-ok">Offre pharmacies · mois 3</span></figcaption>
                <div class="grid grid-cols-2 gap-3.5 md:grid-cols-4">
                    <div v-for="k in kpis" :key="k.label" class="kpi">
                        <span class="text-xs muted">{{ k.label }}</span>
                        <b>{{ k.value }}<span v-if="k.unit" class="text-[15px] muted">{{ k.unit }}</span></b>
                        <span class="chip c-ok self-start">{{ k.delta }}</span>
                    </div>
                </div>
                <div class="flex h-[150px] items-end gap-3.5 px-1.5 pt-[22px]" aria-hidden="true">
                    <span v-for="(b, i) in bars" :key="i" class="flex-1 rounded-t-lg" :style="{ height: b[0], background: b[1] }" />
                </div>
            </figure>
        </div>
    </section>
</template>
