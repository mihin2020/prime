<script setup lang="ts">
import { Ear, HeartHandshake, Star, Users } from 'lucide-vue-next';

/** Nos valeurs en bulles : écoute, empathie, cohésion, excellence (CDC §6.5). */
const values = [
    { title: 'Écoute', text: 'Comprendre avant de répondre.', icon: Ear, gold: true },
    { title: 'Empathie', text: 'Rassurer l’adhérent et le patient.', icon: HeartHandshake, gold: false },
    { title: 'Cohésion', text: 'Une équipe solidaire.', icon: Users, gold: true },
    { title: 'Excellence', text: 'Des standards partagés par tous.', icon: Star, gold: false },
];
</script>

<template>
    <section class="sec pt-6">
        <div class="wrap flex flex-col items-center gap-8 text-center">
            <span class="eyebrow">Nos valeurs</span>
            <h2 class="h2">Quatre piliers pour des organisations humaines et performantes</h2>
            <ul class="grid w-full grid-cols-[repeat(auto-fit,minmax(min(100%,220px),1fr))] gap-5">
                <li v-for="v in values" :key="v.title" class="flex flex-col items-center gap-2.5 rounded-[999px_999px_28px_28px] px-6 py-9" :class="v.gold ? 'bg-gold-100' : 'bg-navy-100'">
                    <component :is="v.icon" class="size-7" :class="v.gold ? 'text-gold-700' : 'text-navy'" aria-hidden="true" />
                    <b class="text-lg">{{ v.title }}</b>
                    <span class="text-sm muted">{{ v.text }}</span>
                </li>
            </ul>
        </div>
    </section>
</template>
