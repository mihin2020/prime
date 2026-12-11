<script setup lang="ts">
/** Titre de section : surtitre doré + titre, avec emplacement d'action à droite. */
withDefaults(defineProps<{ eyebrow?: string; title: string; center?: boolean; light?: boolean; tag?: 'h2' | 'h1' }>(), { tag: 'h2' });
</script>

<template>
    <div class="flex flex-wrap gap-5" :class="center ? 'flex-col items-center text-center' : 'items-end justify-between'">
        <div class="flex flex-col gap-2.5" :class="{ 'items-center': center }">
            <span v-if="eyebrow" class="eyebrow" :class="{ '!text-[#e9d3a3]': light }">{{ eyebrow }}</span>
            <component :is="tag" class="h2" :class="{ '!text-white': light }"><slot name="title">{{ title }}</slot></component>
        </div>
        <slot />
    </div>
</template>
