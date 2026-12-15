<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { computed } from 'vue';

/** Logo et nom du site, tels que réglés dans Paramètres › Identité. */
withDefaults(defineProps<{ light?: boolean; size?: 'sm' | 'md' | 'lg'; subtitle?: string }>(), { size: 'md' });
const { site } = useShared();
/** « PRIME RISE ACADEMY » : le dernier mot passe sous le nom, en doré. */
const parts = computed(() => {
    const words = site.value.name.trim().split(/\s+/);
    return words.length > 1 ? { top: words.slice(0, -1).join(' '), bottom: words[words.length - 1] } : { top: words[0] ?? '', bottom: '' };
});
</script>

<template>
    <span class="flex items-center gap-2.5">
        <span class="inline-flex flex-none" :class="light ? 'rounded-xl bg-white p-1.5' : ''">
            <img :src="site.logo" :alt="site.logo_with_name ? '' : site.name" class="w-auto object-contain" :class="[{ sm: 'h-8', md: 'h-[42px]', lg: 'h-[50px]' }[size], site.logo_with_name ? 'max-w-[90px]' : 'max-w-[190px]']" />
        </span>
        <span v-if="site.logo_with_name || subtitle" class="flex min-w-0 flex-col leading-[1.15]">
            <b class="tracking-[.02em]" :class="[light ? 'text-white' : 'text-navy', size === 'sm' ? 'text-[14px]' : 'text-[16px]']">{{ parts.top }}</b>
            <span v-if="subtitle" class="text-[11px]" :class="light ? 'text-gold' : 'text-gold-700'">{{ subtitle }}</span>
            <span v-else-if="parts.bottom" class="text-[11px] font-semibold tracking-[.3em]" :class="light ? 'text-gold' : 'text-gold-700'">{{ parts.bottom }}</span>
        </span>
    </span>
</template>
