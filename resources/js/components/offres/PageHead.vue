<script setup lang="ts">
import PageHero from '@/components/site/PageHero.vue';

/** Bandeau de titre des pages offres et services : même dessin que le reste du site. */
defineProps<{ title: string; crumbs: { label: string; href?: string }[] }>();
</script>

<template>
    <PageHero :title="title" :crumbs="crumbs" />
</template>
