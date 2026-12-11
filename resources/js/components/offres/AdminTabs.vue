<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

/** Onglets des écrans d'administration des offres. */
defineProps<{ current: 'index' | 'catalogue' | 'discounts' }>();
const tabs = [
    { key: 'index', label: 'Secteurs et formules', route: 'admin.offers.index' },
    { key: 'catalogue', label: 'Catalogue des éléments', route: 'admin.offers.catalogue' },
    { key: 'discounts', label: 'Remises automatiques', route: 'admin.offers.discounts' },
] as const;
</script>

<template>
    <nav class="tabs mb-6 self-start" aria-label="Sections des offres">
        <Link v-for="t in tabs" :key="t.key" :href="route(t.route)" :class="{ on: current === t.key }" :aria-current="current === t.key ? 'page' : undefined">{{ t.label }}</Link>
    </nav>
</template>
