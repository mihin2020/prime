<script setup lang="ts">
import type { SiteInfo } from '@/types';
import { computed } from 'vue';

/** Aperçu à l'écran d'une mise en page (reflète les gabarits PDF) ; les tailles suivent la largeur du cadre. */
const props = defineProps<{ design: string; primary: string; accent: string; heading: string; body: string; signatory?: string | null; portrait?: boolean }>();
const dark = computed(() => props.design === 'prestige');
const left = computed(() => props.design === 'moderne');
const banner = computed(() => props.design === 'institutionnel');
const background = computed(() => (dark.value ? props.primary : props.design === 'classique' ? '#FBF7EE' : '#FFFFFF'));
</script>

<template>
    <div class="relative w-full overflow-hidden shadow-md" :class="portrait ? 'aspect-[0.707]' : 'aspect-[1.414]'" :style="{ background, color: dark ? '#F4EEE0' : '#13213A', containerType: 'inline-size' }" aria-hidden="true">
        <template v-if="design === 'classique'">
            <span class="absolute inset-[2.4cqw] border" :style="{ borderColor: accent }" />
            <span class="absolute top-0 left-0 size-[18cqw]" :style="{ background: primary, clipPath: 'polygon(0 0,100% 0,0 100%)' }" />
            <span class="absolute right-0 bottom-0 size-[18cqw]" :style="{ background: primary, clipPath: 'polygon(100% 0,100% 100%,0 100%)' }" />
        </template>
        <template v-else-if="design === 'prestige'">
            <span class="absolute inset-[2.4cqw] border-2" :style="{ borderColor: accent }" />
            <span v-for="pos in ['top-[1.6cqw] left-[1.6cqw]', 'top-[1.6cqw] right-[1.6cqw]', 'bottom-[1.6cqw] left-[1.6cqw]', 'bottom-[1.6cqw] right-[1.6cqw]']" :key="pos" class="absolute size-[2cqw]" :class="pos" :style="{ background: accent }" />
        </template>
        <template v-else-if="banner">
            <span class="absolute inset-x-0 top-0 h-[30%] border-b-[0.8cqw]" :style="{ background: primary, borderColor: accent }" />
            <span class="absolute inset-x-0 bottom-0 h-[2.4%]" :style="{ background: primary }" />
        </template>
        <template v-else-if="left">
            <span class="absolute inset-y-0 left-0 w-[12%] border-r-[1cqw]" :style="{ background: primary, borderColor: accent }" />
        </template>
        <template v-else>
            <span class="absolute inset-[3.5cqw] border border-line" />
            <span class="absolute top-0 left-1/2 h-[1.6cqw] w-[15%] -translate-x-1/2" :style="{ background: accent }" />
            <span class="absolute bottom-0 left-1/2 h-[1.6cqw] w-[15%] -translate-x-1/2" :style="{ background: primary }" />
        </template>

        <div class="relative flex h-full flex-col py-[5cqw] pr-[7cqw]" :class="left ? 'items-start pl-[18cqw] text-left' : 'items-center pl-[7cqw] text-center'">
            <img :src="($page.props.site as SiteInfo).logo" alt="" class="rounded bg-white object-contain p-[0.5cqw]" style="height: 8cqw; width: 10cqw" />
            <b class="mt-[2cqw] tracking-[.18em] uppercase" style="font-size: 2.6cqw" :style="{ color: banner ? '#FFFFFF' : dark ? accent : primary }">{{ heading }}</b>
            <span class="font-serif" style="font-size: 6cqw; margin-top: 3.5cqw" :style="{ color: dark ? '#FFFFFF' : primary }">Awa OUÉDRAOGO</span>
            <span class="mt-[1cqw] h-[0.5cqw] w-[18cqw]" :style="{ background: accent }" />
            <span class="mt-[2cqw] max-w-[80%] whitespace-pre-line" style="font-size: 2.1cqw">{{ body }}</span>
            <span class="mt-auto flex w-full items-end justify-between" style="font-size: 1.8cqw">
                <i class="border-t pt-[0.5cqw]" :style="{ borderColor: dark ? accent : primary }">{{ signatory || 'Signataire' }}</i>
                <span class="flex size-[8cqw] items-center justify-center rounded-full font-bold" :style="{ background: accent, color: primary }">PRIME</span>
                <span class="grid size-[8cqw] place-items-center bg-white font-bold text-navy">QR</span>
            </span>
        </div>
    </div>
</template>
