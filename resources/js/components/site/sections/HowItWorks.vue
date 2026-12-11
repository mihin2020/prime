<script setup lang="ts">
import { Check } from 'lucide-vue-next';
import SectionHeading from './SectionHeading.vue';

/** Comment ça marche : 4 étapes de l'apprenant (CDC §6.2). */
const steps = [
    { title: 'Choisissez', text: 'une formation ou un pack selon votre poste.' },
    { title: 'Payez', text: 'par Orange Money, Moov Money, carte ou virement.' },
    { title: 'Apprenez', text: 'vidéos, lectures, quiz et séances en direct.' },
    { title: 'Obtenez', text: 'votre certificat vérifiable par QR code.' },
];
</script>

<template>
    <section class="sec pt-0">
        <div class="wrap flex flex-col gap-9">
            <SectionHeading center eyebrow="Comment ça marche" title="De l’inscription au certificat" />
            <ol class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,230px),1fr))] gap-5">
                <li v-for="(s, i) in steps" :key="s.title" class="card flex flex-col gap-3 p-[26px]">
                    <span class="stepdot" :class="i === steps.length - 1 ? 'done' : 'on'" aria-hidden="true"><Check v-if="i === steps.length - 1" class="size-4" />{{ i === steps.length - 1 ? '' : i + 1 }}</span>
                    <b><span class="sr-only">Étape {{ i + 1 }} : </span>{{ s.title }}</b>
                    <span class="text-sm muted">{{ s.text }}</span>
                </li>
            </ol>
        </div>
    </section>
</template>
