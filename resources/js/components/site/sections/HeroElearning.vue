<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Award, Radio, Search } from 'lucide-vue-next';
import { ref } from 'vue';
import Placeholder from '../Placeholder.vue';
import { routeOr } from '../types';

/** Héros de l'accueil E-learning (CDC §6.2) : recherche de formations et thèmes populaires. */
const q = ref('');
const popular = ['Mutualité', 'PCMS', 'CSU', 'Tiers payant'];

function search() {
    if (route().has('catalogue.index')) router.get(route('catalogue.index'), q.value ? { q: q.value } : {});
}
</script>

<template>
    <section class="relative overflow-hidden bg-gold-50">
        <div class="wrap flex flex-wrap items-center gap-12 pt-14 pb-16 md:pt-[72px] md:pb-20">
            <div class="flex min-w-0 flex-[1_1_520px] flex-col gap-[22px]">
                <span class="eyebrow">Certificats et formations en ligne</span>
                <h1 class="text-[33px] leading-[1.12] font-bold tracking-[-.02em] md:text-[48px]">Montez en compétence en <span class="underline-gold">protection sociale</span>, à votre rythme</h1>
                <p class="text-[16px] muted">Séances en direct sur Zoom, toutes enregistrées, puis consultables en autonomie. Pour les mutuelles, les acteurs de la CSU, les structures de santé et leurs équipes.</p>
                <form role="search" class="flex max-w-[560px] gap-2 rounded-full border border-line bg-white p-1.5 shadow-[0_12px_30px_rgba(6,30,58,.08)]" @submit.prevent="search">
                    <label for="hero-q" class="sr-only">Rechercher une formation</label>
                    <span class="flex items-center pl-3.5 text-muted"><Search class="size-[18px]" aria-hidden="true" /></span>
                    <input id="hero-q" v-model="q" type="search" placeholder="Mutuelle, PCMS, CSU, tiers payant…" class="min-w-0 flex-1 border-0 text-[14px] outline-none" />
                    <button class="btn btn-navy" type="submit">Rechercher</button>
                </form>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-[12px] muted">Populaires :</span>
                    <Link v-for="p in popular" :key="p" :href="routeOr('catalogue.index', { q: p })" class="tag no-underline">{{ p }}</Link>
                </div>
            </div>
            <div class="grid w-full flex-[1_1_420px] grid-cols-2 gap-4">
                <Placeholder label="Photo : apprenante sur mobile" tone="gold" class="row-span-2 min-h-[320px] rounded-3xl md:min-h-[400px]" />
                <div class="card flex flex-col gap-2 p-5"><Award class="size-6 text-navy" aria-hidden="true" /><b class="text-2xl">Certificats</b><span class="text-[12px] muted">vérifiables par QR code</span></div>
                <div class="flex flex-col gap-2 rounded-card bg-navy p-5 text-white"><Radio class="size-6 text-gold" aria-hidden="true" /><b class="text-2xl">En direct</b><span class="text-[12px] text-[#c9d5e6]">séances du soir, toutes enregistrées</span></div>
            </div>
        </div>
    </section>
</template>
