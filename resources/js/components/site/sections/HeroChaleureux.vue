<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Heart } from 'lucide-vue-next';
import Placeholder from '../Placeholder.vue';
import { routeOr } from '../types';

/** Héros illustré de l'accueil Chaleureux (CDC §6.5). */
</script>

<template>
    <section class="relative overflow-hidden">
        <span aria-hidden="true" class="absolute top-[120px] -left-20 size-[220px] rounded-full bg-gold-100" />
        <span aria-hidden="true" class="absolute right-[8%] bottom-10 size-[90px] rotate-[18deg] rounded-[28px] bg-navy-100" />
        <div class="wrap relative flex flex-wrap items-center gap-12 pt-14 pb-20 md:pt-[72px] md:pb-[88px]">
            <div class="flex min-w-0 flex-[1_1_480px] flex-col gap-5">
                <span class="tag self-start border-gold-100 bg-gold-100 text-gold-700"><Heart class="size-3.5" aria-hidden="true" /> Le bien-être de l’équipe d’abord</span>
                <h1 class="text-[31px] leading-[1.12] font-bold md:text-[48px]">Des équipes épanouies servent mieux leurs adhérents et leurs patients</h1>
                <p class="text-[16px] muted">Relations humaines, cohésion d’équipe et coaching : nous aidons les mutuelles, les structures de santé et les entreprises à mieux communiquer et à travailler ensemble.</p>
                <div class="flex flex-wrap gap-3.5">
                    <Link :href="routeOr('devis')" class="btn btn-navy">Organiser un team building</Link>
                    <a href="#quiz" class="btn btn-ghost">Faire le quiz de l’équipe</a>
                </div>
            </div>
            <div class="grid w-full flex-[1_1_420px] grid-cols-2 gap-4">
                <Placeholder label="Photo : atelier de cohésion" tone="gold" class="aspect-square rounded-[50%_50%_24px_50%]" />
                <Placeholder label="Photo : équipe souriante" class="mt-10 aspect-square rounded-[50%_50%_50%_24px]" />
            </div>
        </div>
    </section>
</template>
