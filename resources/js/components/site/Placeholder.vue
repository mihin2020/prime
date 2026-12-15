<script setup lang="ts">
import { photoFor } from '@/lib/photos';
import { computed } from 'vue';

/**
 * Image du site public. Le libellé décrit l'image (texte alternatif) et choisit la photo.
 * Un portrait de la fondatrice reste un dessin : jamais la photo d'une autre personne.
 */
const props = withDefaults(defineProps<{ label: string; tone?: 'navy' | 'gold' | 'soft' | 'dark'; eager?: boolean }>(), { tone: 'navy', eager: false });

const isPortrait = computed(() => /portrait|fondatrice/i.test(props.label));
const src = computed(() => (isPortrait.value ? '/images/illustrations/portrait.svg' : photoFor(props.label)));
</script>

<template>
    <div class="relative overflow-hidden bg-navy-50">
        <img :src="src" :alt="label" :loading="eager ? 'eager' : 'lazy'" decoding="async" class="img-zoom absolute inset-0 size-full object-cover" />
    </div>
</template>
