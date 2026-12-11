<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Navigation secondaire de l'administration des contenus du site. */
const props = defineProps<{ current: string }>();
const tabs = computed(() =>
    [
        { key: 'index', label: 'Accueil', route: 'admin.pages.index' },
        { key: 'posts', label: 'Articles', route: 'admin.pages.posts.index' },
        { key: 'categories', label: 'Catégories', route: 'admin.pages.categories.index' },
        { key: 'faqs', label: 'FAQ', route: 'admin.pages.faqs.index' },
        { key: 'testimonials', label: 'Témoignages', route: 'admin.pages.testimonials.index' },
        { key: 'figures', label: 'Chiffres clés', route: 'admin.pages.figures.index' },
        { key: 'legal', label: 'Pages légales', route: 'admin.pages.legal.index' },
        { key: 'messages', label: 'Messages', route: 'admin.pages.messages.index' },
        { key: 'quotes', label: 'Demandes de devis', route: 'admin.pages.quotes.index' },
    ].filter((t) => route().has(t.route)),
);
</script>

<template>
    <nav class="tabs mb-6 overflow-x-auto !flex-nowrap" aria-label="Contenus du site">
        <Link v-for="t in tabs" :key="t.key" :href="route(t.route)" class="whitespace-nowrap" :class="{ on: props.current === t.key }" :aria-current="props.current === t.key ? 'page' : undefined">{{ t.label }}</Link>
    </nav>
</template>
