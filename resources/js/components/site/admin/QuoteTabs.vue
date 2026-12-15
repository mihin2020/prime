<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Les deux vues du suivi des devis : demandes reçues sur le site, devis chiffrés envoyés aux clients. */
const props = defineProps<{ current: 'requests' | 'priced' }>();
const { page } = useShared();
const tabs = computed(() =>
    [
        { key: 'requests', label: 'Demandes reçues', route: 'admin.pages.quotes.index' },
        { key: 'priced', label: 'Devis chiffrés', route: 'admin.crm.quotes.index' },
    ].filter((t) => route().has(t.route) && !page.props.hiddenRoutes.includes(t.route)),
);
</script>

<template>
    <nav class="tabs mb-5" aria-label="Suivi des devis">
        <Link v-for="t in tabs" :key="t.key" :href="route(t.route)" :class="{ on: props.current === t.key }" :aria-current="props.current === t.key ? 'page' : undefined">{{ t.label }}</Link>
    </nav>
</template>
