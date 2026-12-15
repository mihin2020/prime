<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { Link } from '@inertiajs/vue3';

/** Onglets de l'administration des certificats : registre / modèles. */
defineProps<{ active: 'registry' | 'templates' }>();
const { can, hasRole } = useShared();
const canTemplates = can('certificates.template.manage') || hasRole('super-admin');
const canRegistry = can('certificates.certificate.view') || hasRole('super-admin');
</script>

<template>
    <nav class="tabs self-start" aria-label="Certificats">
        <Link v-if="canRegistry" :href="route('admin.certificates.index')" :class="{ on: active === 'registry' }" :aria-current="active === 'registry' ? 'page' : undefined">Certificats délivrés</Link>
        <Link v-if="canTemplates" :href="route('admin.certificates.templates.index')" :class="{ on: active === 'templates' }" :aria-current="active === 'templates' ? 'page' : undefined">Modèles</Link>
    </nav>
</template>
