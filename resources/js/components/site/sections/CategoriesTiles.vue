<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Calculator, HandHeart, ShieldPlus, Users } from 'lucide-vue-next';
import { routeOr } from '../types';
import SectionHeading from './SectionHeading.vue';

/** Catégories principales en tuiles (CDC §6.2), vers le catalogue filtré. */
const cats = [
    { label: 'Mutualité sociale', q: 'mutualité', icon: HandHeart },
    { label: 'Protection sociale et CSU', q: 'CSU', icon: ShieldPlus },
    { label: 'Comptabilité des mutuelles', q: 'PCMS', icon: Calculator },
    { label: 'Relations humaines', q: 'relations humaines', icon: Users },
];
</script>

<template>
    <section class="sec">
        <div class="wrap flex flex-col gap-9">
            <SectionHeading eyebrow="Catégories" title="Choisissez votre thème">
                <template #title>Choisissez votre <span class="underline-gold">thème</span></template>
                <Link :href="routeOr('catalogue.index')" class="btn btn-navy">Tout le catalogue <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </SectionHeading>
            <ul class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,220px),1fr))] gap-[18px]">
                <li v-for="c in cats" :key="c.label">
                    <Link :href="routeOr('catalogue.index', { q: c.q })" class="soft flex h-full flex-col items-center gap-3 p-[26px] text-center text-ink no-underline hover:text-ink hover:shadow-[0_12px_30px_rgba(6,30,58,.08)]">
                        <component :is="c.icon" class="size-8 text-navy" aria-hidden="true" />
                        <b>{{ c.label }}</b>
                    </Link>
                </li>
            </ul>
        </div>
    </section>
</template>
