<script setup lang="ts">
import SeoHead from '@/components/site/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';

/**
 * Accueil minimal, rendu quand le module Site est désactivé
 * (la route `home` reste disponible pour ne jamais afficher une erreur 404).
 */
</script>

<template>
    <SeoHead />
    <PublicLayout active="home">
        <section class="sec bg-navy-50">
            <div class="wrap flex flex-col gap-4">
                <span class="eyebrow">Former • Accompagner • Transformer</span>
                <h1 class="max-w-3xl text-[40px] font-bold md:text-[54px]">Élever l’expertise africaine en protection sociale</h1>
                <p class="max-w-2xl muted">PRIME RISE ACADEMY, cabinet de formation, d’accompagnement et de transformation basé à Ouagadougou.</p>
                <Link :href="route('login')" class="btn btn-navy self-start">Accéder à mon espace</Link>
            </div>
        </section>
    </PublicLayout>
</template>
