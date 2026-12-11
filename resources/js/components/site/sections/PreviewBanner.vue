<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Eye } from 'lucide-vue-next';

/** Bandeau signalant un aperçu d'accueil non actif (personnel uniquement). */
defineProps<{ label: string }>();
</script>

<template>
    <div class="sticky top-0 z-50 bg-gold text-navy-900" role="status">
        <div class="wrap flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm font-medium">
            <span class="inline-flex items-center gap-2"><Eye class="size-4" aria-hidden="true" /> Aperçu du modèle d’accueil « {{ label }} » : les visiteurs voient l’accueil actif.</span>
            <Link v-if="route().has('admin.pages.index')" :href="route('admin.pages.index')" class="font-semibold text-navy-900 underline">Revenir au choix de l’accueil</Link>
        </div>
    </div>
</template>
