<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Navigation secondaire de l'administration du constructeur. */
const props = defineProps<{ current: string }>();
const { can, hasRole } = useShared();
const tabs = computed(() =>
    [
        { key: 'pages', label: 'Pages', route: 'admin.builder.pages.index', perm: 'builder.page.view' },
        { key: 'forms', label: 'Formulaires', route: 'admin.builder.forms.index', perm: 'builder.form.manage' },
        { key: 'menus', label: 'Menus', route: 'admin.builder.menus.index', perm: 'builder.menu.manage' },
        { key: 'media', label: 'Médiathèque', route: 'admin.builder.media.index', perm: 'builder.media.manage' },
        { key: 'redirects', label: 'Redirections', route: 'admin.builder.redirects.index', perm: 'builder.media.manage' },
    ].filter((t) => hasRole('super-admin') || can(t.perm)),
);
</script>

<template>
    <nav class="tabs mb-6 overflow-x-auto !flex-nowrap" aria-label="Constructeur de pages">
        <Link v-for="t in tabs" :key="t.key" :href="route(t.route)" class="whitespace-nowrap" :class="{ on: props.current === t.key }" :aria-current="props.current === t.key ? 'page' : undefined">{{ t.label }}</Link>
    </nav>
</template>
