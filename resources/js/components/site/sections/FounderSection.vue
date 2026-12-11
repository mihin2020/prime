<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Quote } from 'lucide-vue-next';
import Placeholder from '../Placeholder.vue';
import { routeOr } from '../types';

/** La fondatrice (CDC §2.1) : portrait, biographie courte, certification ICF en cours, citation. */
</script>

<template>
    <section class="sec mt-14 bg-gold-50 md:mt-[88px]">
        <div class="wrap flex flex-wrap items-center gap-14">
            <Placeholder label="Portrait de la fondatrice" tone="gold" class="aspect-[4/5] w-full flex-[0_1_380px] rounded-3xl" />
            <div class="flex flex-[1_1_480px] flex-col gap-[18px]">
                <span class="eyebrow">La fondatrice</span>
                <h2 class="h2">Aissata Aisha BELEM épouse SOULAMA</h2>
                <p class="font-medium">Spécialiste de la mutualité sociale et de la protection sociale, formatrice et coach professionnelle.</p>
                <p class="muted">17 ans d’expérience en mutualité, plaidoyer et protection sociale au Burkina Faso et en Afrique de l’Ouest. Formatrice depuis 2013, coach en cours de certification ICF (International Coaching Federation). Elle anime elle-même les certificats en ligne de PRIME RISE ACADEMY.</p>
                <blockquote class="flex gap-3 rounded-card bg-white p-5 italic">
                    <Quote class="size-6 flex-none text-gold" aria-hidden="true" />
                    <span>Une organisation progresse quand ses règles sont claires et que ses équipes se parlent : c’est cette double expertise que nous transmettons.</span>
                </blockquote>
                <Link :href="routeOr('pages.about')" class="btn btn-ghost self-start">Son parcours</Link>
            </div>
        </div>
    </section>
</template>
