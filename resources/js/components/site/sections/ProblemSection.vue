<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, BadgeCheck, BookOpenCheck, Landmark, MapPinned } from 'lucide-vue-next';
import Placeholder from '../Placeholder.vue';
import { routeOr } from '../types';

/** Problématique « Des mots qui circulent partout, souvent confondus » (CDC §6.1). */
const points = [
    { label: 'Cadre UEMOA et national', icon: Landmark },
    { label: 'Outils pratiques réutilisables', icon: BookOpenCheck },
    { label: 'Cas réels d’Afrique de l’Ouest', icon: MapPinned },
    { label: 'Certificats vérifiables', icon: BadgeCheck },
];
</script>

<template>
    <section class="sec">
        <div class="wrap flex flex-wrap items-center gap-14">
            <Placeholder label="Photo : atelier avec des acteurs mutualistes" tone="gold" class="aspect-[5/4] w-full flex-[1_1_420px] rounded-3xl" />
            <div class="flex flex-[1_1_460px] flex-col gap-[18px]">
                <span class="eyebrow">Notre conviction</span>
                <h2 class="h2">Assurance, assistance, services sociaux : des mots qui circulent partout, souvent confondus</h2>
                <p class="muted">Protection sociale, assurance maladie universelle, filets sociaux, mutualité, CSU : nous aidons les professionnels à comprendre le système de leur pays, à gérer leurs organisations selon les règles et à faire progresser leurs équipes.</p>
                <ul class="grid gap-3 sm:grid-cols-2">
                    <li v-for="p in points" :key="p.label" class="flex items-center gap-2.5"><component :is="p.icon" class="size-5 text-gold-700" aria-hidden="true" /> {{ p.label }}</li>
                </ul>
                <Link :href="routeOr('pages.about')" class="btn btn-navy self-start">Qui sommes-nous <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </div>
        </div>
    </section>
</template>
