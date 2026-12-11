<script setup lang="ts">
/**
 * Emplacement photo (pas de banque d'images, CDC §5.3) : dégradé de la charte
 * et libellé décrivant la photo attendue.
 */
withDefaults(defineProps<{ label: string; tone?: 'navy' | 'gold' | 'soft' | 'dark' }>(), { tone: 'navy' });
</script>

<template>
    <div
        role="img"
        :aria-label="label"
        class="flex items-center justify-center p-3 text-center text-[12px]"
        :class="{
            'bg-linear-to-br from-navy-100 to-[#c8d7ea] text-navy': tone === 'navy',
            'bg-linear-to-br from-gold-100 to-[#efdcb1] text-gold-700': tone === 'gold',
            'bg-linear-to-br from-navy-50 to-navy-100 text-navy': tone === 'soft',
            'bg-linear-to-br from-navy-700 to-navy-900 text-navy-100': tone === 'dark',
        }"
    >
        <span aria-hidden="true">{{ label }}</span>
    </div>
</template>
