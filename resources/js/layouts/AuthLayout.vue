<script setup lang="ts">
import FlashToasts from '@/components/ui/FlashToasts.vue';
import { useShared } from '@/composables/useShared';
import { Link } from '@inertiajs/vue3';

/** Mise en page des écrans d'authentification (maquettes AuthConnexion / AuthInscription). */
defineProps<{ title: string; subtitle?: string }>();
const { site } = useShared();
</script>

<template>
    <div class="grid min-h-screen lg:grid-cols-2">
        <aside class="relative hidden flex-col justify-between overflow-hidden bg-navy-900 p-12 text-white lg:flex">
            <Link :href="route('home')" class="flex items-center gap-3 text-white no-underline">
                <span class="inline-flex rounded-xl bg-white p-1.5"><img src="/images/logo.png" alt="" width="44" height="42" class="h-[42px] w-11 object-contain" /></span>
                <b class="text-lg">{{ site.name }}</b>
            </Link>
            <div class="flex max-w-md flex-col gap-4">
                <span class="eyebrow text-gold">{{ site.motto }}</span>
                <p class="text-[32px] leading-tight font-bold text-white">{{ site.tagline }}</p>
                <p class="text-navy-100">Certificats en ligne, accompagnement des organisations et suivi de vos équipes, au même endroit.</p>
            </div>
            <span class="text-sm text-[#8ea3c0]">{{ site.cities.join(' · ') }} · en ligne et en présentiel</span>
        </aside>
        <main id="contenu" class="flex items-center justify-center p-6 sm:p-12">
            <div class="flex w-full max-w-[440px] flex-col gap-6">
                <Link :href="route('home')" class="flex items-center gap-2.5 no-underline lg:hidden">
                    <img src="/images/logo.png" alt="" width="44" height="42" class="h-[42px] w-11 object-contain" />
                    <b class="text-navy">{{ site.name }}</b>
                </Link>
                <div class="flex flex-col gap-2">
                    <h1 class="text-[28px] font-bold">{{ title }}</h1>
                    <p v-if="subtitle" class="muted">{{ subtitle }}</p>
                </div>
                <slot />
            </div>
        </main>
        <FlashToasts />
    </div>
</template>
