<script setup lang="ts">
import { BadgeCheck, GraduationCap, LineChart, Scale, Shapes } from 'lucide-vue-next';
import SectionHeading from './SectionHeading.vue';

/** Pourquoi nous choisir : 5 arguments (CDC §6.4). */
const reasons = [
    { title: '17 ans d’expérience', text: 'mutualité, plaidoyer, protection sociale', icon: GraduationCap },
    { title: 'Conformité UEMOA', text: 'programmes adossés au règlement n°07/2009/CM/UEMOA', icon: Scale },
    { title: 'Double expertise', text: 'protection sociale et relations humaines, coaching ICF en cours', icon: BadgeCheck },
    { title: 'Sur mesure', text: 'chaque intervention part de votre diagnostic', icon: Shapes },
    { title: 'Résultats mesurés', text: 'indicateurs avant et après', icon: LineChart },
];
</script>

<template>
    <section class="sec">
        <div class="wrap flex flex-col gap-8">
            <SectionHeading center eyebrow="Pourquoi nous choisir" title="Une double expertise rare" />
            <ul class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,210px),1fr))] gap-[18px]">
                <li v-for="r in reasons" :key="r.title" class="soft flex flex-col gap-2 p-6">
                    <component :is="r.icon" class="size-6 text-navy" aria-hidden="true" />
                    <b>{{ r.title }}</b>
                    <span class="text-[13px] muted">{{ r.text }}</span>
                </li>
            </ul>
        </div>
    </section>
</template>
