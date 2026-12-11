<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head } from '@inertiajs/vue3';

// Page provisoire : remplacée par les cinq accueils du module Site.
</script>

<template>
    <Head title="Accueil" />
    <PublicLayout active="home">
        <section class="sec bg-navy-50">
            <div class="wrap flex flex-col gap-4">
                <span class="eyebrow">Former • Accompagner • Transformer</span>
                <h1 class="max-w-3xl text-[40px] font-bold md:text-[54px]">Élever l’expertise africaine en protection sociale</h1>
            </div>
        </section>
    </PublicLayout>
</template>
