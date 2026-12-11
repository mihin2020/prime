<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';

const { user } = useShared();
</script>

<template>
    <AppLayout space="organisation" title="Tableau de bord" active="dash">
        <div class="soft flex flex-col gap-2 p-7">
            <span class="eyebrow">Espace organisation</span>
            <h2 class="text-2xl font-bold">Bonjour {{ user?.name }}</h2>
            <p class="muted">Vos collaborateurs inscrits, votre accompagnement et vos factures apparaîtront ici.</p>
        </div>
    </AppLayout>
</template>
