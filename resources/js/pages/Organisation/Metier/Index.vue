<script setup lang="ts">
import { fmt } from '@/components/metier/util';
import AppLayout from '@/layouts/AppLayout.vue';

/** Espace organisation : mes diagnostics, rapports de visite (sans l'identité de l'évaluateur), chartes et indicateurs. */
defineProps<{
    organization: string;
    diagnostics: { ulid: string; title: string; date: string | null; score: number | null; pdf: string }[];
    visits: { ulid: string; site_name: string; date: string; score: number | null; sections: { key: string; label: string; score: number | null }[] }[];
    charters: { title: string; version: number; acknowledged: number; link: string }[];
    indicators: { name: string; unit: string | null; baseline: number; target: number; latest: number | null }[];
}>();
</script>

<template>
    <AppLayout space="organisation" title="Mes prestations" active="metier">
        <div class="flex flex-col gap-6">
            <section class="card p-5" aria-labelledby="h-d"><h2 id="h-d" class="h2 mb-3">Diagnostics 360°</h2>
                <p v-if="!diagnostics.length" class="muted">Aucun diagnostic finalisé.</p>
                <ul class="m-0 list-none p-0"><li v-for="d in diagnostics" :key="d.ulid" class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2"><span><b>{{ d.title }}</b> <span class="muted text-xs">{{ d.date }}</span></span><span>Score {{ fmt(d.score) }} / 5 <a :href="d.pdf" class="btn btn-ghost btn-sm ml-2" target="_blank" rel="noopener">Rapport PDF</a></span></li></ul></section>
            <section class="card p-5" aria-labelledby="h-v"><h2 id="h-v" class="h2 mb-3">Visites mystère</h2>
                <p v-if="!visits.length" class="muted">Aucun rapport de visite.</p>
                <article v-for="v in visits" :key="v.ulid" class="mb-4"><h3 class="font-bold">{{ v.site_name }} — {{ v.date }} : {{ fmt(v.score, 1) }} %</h3>
                    <div v-for="s in v.sections" :key="s.key" class="flex items-center gap-2 text-sm"><span class="w-40 shrink-0">{{ s.label }}</span><div class="bar flex-1"><i :style="{ width: (s.score ?? 0) + '%' }" /></div><span class="w-12 text-right">{{ fmt(s.score, 0) }} %</span></div></article></section>
            <section class="card p-5" aria-labelledby="h-c"><h2 id="h-c" class="h2 mb-3">Chartes de service</h2>
                <p v-if="!charters.length" class="muted">Aucune charte diffusée.</p>
                <ul class="m-0 list-none p-0"><li v-for="c in charters" :key="c.link" class="flex flex-wrap items-center justify-between gap-2 border-b border-line py-2"><span><b>{{ c.title }}</b> <span class="muted text-xs">v{{ c.version }} · {{ c.acknowledged }} adhésion(s)</span></span><a :href="c.link" class="btn btn-ghost btn-sm" target="_blank" rel="noopener">Consulter</a></li></ul></section>
            <section v-if="indicators.length" class="card p-5" aria-labelledby="h-i"><h2 id="h-i" class="h2 mb-3">Indicateurs d’impact</h2>
                <ul class="m-0 list-none p-0"><li v-for="i in indicators" :key="i.name" class="border-b border-line py-2"><b>{{ i.name }}</b> : départ {{ i.baseline }} → actuel {{ i.latest ?? '—' }} → cible {{ i.target }} {{ i.unit }}</li></ul></section>
        </div>
    </AppLayout>
</template>
