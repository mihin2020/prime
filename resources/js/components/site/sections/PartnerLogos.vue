<script setup lang="ts">
/**
 * Bande « Ils nous font confiance » (CDC §6.3). Emplacements de logos à
 * remplacer par les logos clients publiés avec leur accord.
 */
const slots = ['Logo mutuelle', 'Logo union', 'Logo partenaire', 'Logo client', 'Logo institution'];
</script>

<template>
    <section class="border-b border-line" aria-label="Ils nous font confiance">
        <div class="wrap flex flex-wrap items-center justify-between gap-6 py-7 font-semibold text-muted">
            <span class="text-[12px] font-medium">Ils nous font confiance</span>
            <span v-for="s in slots" :key="s" class="rounded-lg bg-linear-to-r from-navy-50 to-navy-100 px-4 py-2 text-[12px]">{{ s }}</span>
        </div>
    </section>
</template>
