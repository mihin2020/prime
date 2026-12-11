<script setup lang="ts">
import Placeholder from '../Placeholder.vue';
import SectionHeading from './SectionHeading.vue';

/** Galerie photos et vidéo des ateliers (CDC §6.4, §6.5), emplacements à remplacer par de vraies photos. */
withDefaults(defineProps<{ title?: string; eyebrow?: string }>(), { title: 'Nos derniers ateliers', eyebrow: 'En images' });
</script>

<template>
    <section class="sec">
        <div class="wrap flex flex-col gap-8">
            <SectionHeading center :eyebrow="eyebrow" :title="title" />
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                <Placeholder label="Vidéo témoignage (1 min)" class="col-span-2 min-h-[260px] rounded-3xl md:row-span-2 md:min-h-[360px]" />
                <Placeholder label="Photo atelier" tone="gold" class="aspect-square rounded-3xl" />
                <Placeholder label="Photo jeu collaboratif" tone="soft" class="aspect-square rounded-3xl" />
                <Placeholder label="Photo charte signée" tone="soft" class="aspect-square rounded-3xl" />
                <Placeholder label="Photo remise d’attestations" tone="gold" class="aspect-square rounded-3xl" />
            </div>
        </div>
    </section>
</template>
