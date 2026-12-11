<script setup lang="ts">
import { onMounted, ref } from 'vue';
import SectionHeading from './SectionHeading.vue';

/** Démarche d'accompagnement en 5 étapes (CDC §2.3), frise animée à l'apparition. */
const steps = [
    { n: '01', title: 'Cadrage', text: 'Objectifs, contraintes et calendrier avec les dirigeants.' },
    { n: '02', title: 'Diagnostic', text: 'Observation, entretiens, questionnaires, analyse des documents.' },
    { n: '03', title: 'Intervention', text: 'Formation, accompagnement technique, team building, coaching.' },
    { n: '04', title: 'Plan d’action', text: 'Engagements, livrables, responsable du suivi chez vous.' },
    { n: '05', title: 'Suivi et évaluation', text: 'Coaching de suivi, nouvelle mesure et rapport d’impact.' },
];
const list = ref<HTMLElement | null>(null);
const shown = ref(false);

onMounted(() => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
        shown.value = true;
        return;
    }
    const obs = new IntersectionObserver((e) => {
        if (e.some((x) => x.isIntersecting)) {
            shown.value = true;
            obs.disconnect();
        }
    }, { threshold: 0.2 });
    if (list.value) obs.observe(list.value);
});
</script>

<template>
    <section class="sec bg-soft">
        <div class="wrap flex flex-col gap-11">
            <SectionHeading center eyebrow="Notre démarche d’accompagnement" title="5 étapes, des résultats mesurés">
                <template #title>5 étapes, des résultats <span class="underline-gold">mesurés</span></template>
            </SectionHeading>
            <ol ref="list" class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,200px),1fr))] gap-[18px]">
                <li
                    v-for="(s, i) in steps"
                    :key="s.n"
                    class="card flex flex-col gap-2.5 p-6 transition-all duration-500"
                    :class="shown ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'"
                    :style="{ transitionDelay: `${i * 120}ms` }"
                >
                    <b class="text-[31px] text-gold" aria-hidden="true">{{ s.n }}</b>
                    <b class="text-[16px]"><span class="sr-only">Étape {{ i + 1 }} : </span>{{ s.title }}</b>
                    <span class="text-sm muted">{{ s.text }}</span>
                </li>
            </ol>
        </div>
    </section>
</template>
