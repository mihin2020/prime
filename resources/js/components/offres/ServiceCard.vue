<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Placeholder from '@/components/site/Placeholder.vue';
import type { ServiceCardData } from './types';

/** Carte d'un service du catalogue (maquette Services). */
defineProps<{ service: ServiceCardData }>();
</script>

<template>
    <article class="card lift relative flex flex-col gap-4 p-3.5">
        <div class="relative">
            <Placeholder :label="service.title" class="aspect-[16/10] rounded-xl" />
            <span v-if="service.sector" class="lvl absolute top-3 left-3">{{ service.sector }}</span>
        </div>
        <div class="flex flex-1 flex-col gap-3 px-1.5 pb-1.5">
            <span class="tag self-start">{{ service.type_label }}</span>
            <h3 class="text-[16px] leading-[1.35] font-semibold">
                <Link v-if="service.url" :href="service.url" class="text-ink no-underline after:absolute after:inset-0">{{ service.title }}</Link>
                <template v-else>{{ service.title }}</template>
            </h3>
            <b class="mt-auto border-t border-line pt-3 text-sm text-navy">{{ service.price_label }}</b>
        </div>
    </article>
</template>
