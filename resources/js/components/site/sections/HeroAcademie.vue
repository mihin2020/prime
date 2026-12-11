<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Pause, Play } from 'lucide-vue-next';
import { onMounted, onUnmounted, ref } from 'vue';
import Placeholder from '../Placeholder.vue';
import { routeOr } from '../types';

/**
 * Héros en carrousel de l'accueil Académie (CDC §6.4) : certificats, accompagnement,
 * relations humaines. Défilement automatique désactivable (bouton pause) et
 * désactivé si l'utilisateur réduit les animations.
 */
const slides = [
    { eyebrow: 'Programmes certifiants 2027', title: 'L’académie africaine de la protection sociale', text: 'Certificats de 12 semaines, modules en autonomie, ateliers et coaching, en ligne et en présentiel.', photo: 'Photo plein écran : session de formation' },
    { eyebrow: 'Accompagnement des organisations', title: 'De la création à l’agrément, à vos côtés', text: 'Études de faisabilité, statuts, comptabilité PCMS et gouvernance des mutuelles sociales.', photo: 'Photo plein écran : réunion de conseil d’administration' },
    { eyebrow: 'Relations humaines', title: 'Des équipes soudées, des usagers mieux servis', text: 'Team building, cohésion d’équipe et coaching animé par une coach en cours de certification ICF.', photo: 'Photo plein écran : atelier de cohésion' },
];
const current = ref(0);
const playing = ref(false);
let timer: ReturnType<typeof setInterval> | undefined;

function play() {
    clearInterval(timer);
    timer = setInterval(() => (current.value = (current.value + 1) % slides.length), 7000);
    playing.value = true;
}
function pause() {
    clearInterval(timer);
    playing.value = false;
}
onMounted(() => {
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) play();
});
onUnmounted(() => clearInterval(timer));
</script>

<template>
    <section class="relative flex min-h-[520px] items-center overflow-hidden md:min-h-[560px]" aria-roledescription="carrousel" aria-label="À la une">
        <Placeholder :label="slides[current].photo" tone="dark" class="absolute inset-0 !items-start !justify-end p-5" />
        <div aria-hidden="true" class="absolute inset-0 bg-[linear-gradient(90deg,rgba(6,30,58,.92)_0%,rgba(6,30,58,.75)_45%,rgba(6,30,58,.1)_100%)]" />
        <div class="wrap relative flex w-full flex-col gap-5 py-20 text-white" aria-live="polite">
            <span class="eyebrow !text-[#e9d3a3]">{{ slides[current].eyebrow }}</span>
            <h1 class="max-w-[720px] text-[36px] leading-[1.1] font-bold !text-white md:text-[54px]">{{ slides[current].title }}</h1>
            <p class="max-w-[560px] text-[17px] text-navy-100">{{ slides[current].text }}</p>
            <div class="flex flex-wrap gap-3.5">
                <Link :href="routeOr('agenda')" class="btn btn-gold">Voir l’agenda <ArrowRight class="size-4" aria-hidden="true" /></Link>
                <Link :href="routeOr('programmes.index', undefined, routeOr('catalogue.index'))" class="btn border-[#9db2ce] text-white hover:text-gold-100">Nos programmes</Link>
            </div>
            <div class="mt-5 flex items-center gap-2">
                <button
                    v-for="(s, i) in slides"
                    :key="i"
                    type="button"
                    class="h-1.5 cursor-pointer rounded-full border-0 transition-all"
                    :class="i === current ? 'w-7 bg-gold' : 'w-2.5 bg-[#9db2ce]'"
                    :aria-label="`Diapositive ${i + 1} : ${s.title}`"
                    :aria-current="i === current ? 'true' : undefined"
                    @click="current = i"
                />
                <button type="button" class="ml-3 inline-flex size-8 items-center justify-center rounded-full bg-white/10 text-white" :aria-label="playing ? 'Mettre le carrousel en pause' : 'Relancer le carrousel'" @click="playing ? pause() : play()">
                    <Pause v-if="playing" class="size-4" aria-hidden="true" /><Play v-else class="size-4" aria-hidden="true" />
                </button>
            </div>
        </div>
    </section>
</template>
