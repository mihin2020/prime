<script setup lang="ts">
/** Pastille de statut (commande, paiement) : `tone` vient du serveur (ok, warn, err, info, mute). */
defineProps<{ label: string; tone: string }>();
</script>

<template>
    <span class="chip" :class="`c-${tone}`">{{ label }}</span>
</template>
