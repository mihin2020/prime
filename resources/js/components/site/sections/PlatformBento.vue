<script setup lang="ts">
import { Award, ClipboardList, Eye, MonitorPlay, Radio } from 'lucide-vue-next';
import SectionHeading from './SectionHeading.vue';

/** Fonctionnalités de la plateforme en grille asymétrique « bento » (CDC §6.3). */
</script>

<template>
    <section class="sec">
        <div class="wrap flex flex-col gap-9">
            <SectionHeading eyebrow="La plateforme" title="Tout ce qu’il faut pour former et transformer" />
            <div class="grid grid-cols-1 gap-[18px] md:grid-cols-6">
                <div class="flex min-h-[240px] flex-col gap-3 rounded-[22px] bg-navy p-8 text-white md:col-span-3">
                    <MonitorPlay class="size-7 text-gold" aria-hidden="true" />
                    <b class="text-[22px]">Formations en ligne</b>
                    <span class="text-[#c9d5e6]">Certificats de 12 semaines et modules courts, vidéos légères adaptées à la 3G, quiz et suivi.</span>
                </div>
                <div class="goldsoft flex flex-col gap-3 p-8 md:col-span-3">
                    <Radio class="size-7 text-gold-700" aria-hidden="true" />
                    <b class="text-[22px]">Classes en direct</b>
                    <span class="muted">Salle intégrée ou Zoom : discussion, sondages, questions, présence automatique.</span>
                </div>
                <div class="soft flex flex-col gap-2.5 p-7 md:col-span-2"><ClipboardList class="size-6 text-navy" aria-hidden="true" /><b class="text-[19px]">Diagnostic 360°</b><span class="text-sm muted">6 axes, radar et rapport PDF.</span></div>
                <div class="soft flex flex-col gap-2.5 p-7 md:col-span-2"><Eye class="size-6 text-navy" aria-hidden="true" /><b class="text-[19px]">Visites mystère</b><span class="text-sm muted">Grille mobile, score sur 100.</span></div>
                <div class="soft flex flex-col gap-2.5 p-7 md:col-span-2"><Award class="size-6 text-navy" aria-hidden="true" /><b class="text-[19px]">Certificats vérifiables</b><span class="text-sm muted">QR code et page de vérification.</span></div>
            </div>
        </div>
    </section>
</template>
