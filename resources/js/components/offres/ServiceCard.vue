<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight } from 'lucide-vue-next';
import type { ServiceCardData } from './types';

/** Carte d'un service du catalogue (maquette Services). */
defineProps<{ service: ServiceCardData }>();
</script>

<template>
    <article class="card flex flex-col gap-3.5 p-6 sm:p-[26px]">
        <div class="flex items-start justify-between gap-2.5">
            <span v-if="service.sector" class="chip c-gold">{{ service.sector }}</span>
            <span class="tag ml-auto">{{ service.type_label }}</span>
        </div>
        <h3 class="text-[17px] leading-[1.3]">{{ service.title }}</h3>
        <p v-if="service.summary" class="text-sm muted">{{ service.summary }}</p>
        <div class="soft grid grid-cols-2 gap-2 px-3.5 py-3 text-[12px]">
            <span><span class="muted">Format</span><br /><b class="font-medium">{{ service.format || '—' }}</b></span>
            <span><span class="muted">Résultat</span><br /><b class="font-medium">{{ service.deliverable || '—' }}</b></span>
        </div>
        <div class="mt-auto flex items-center justify-between gap-2.5">
            <b class="text-sm text-navy">{{ service.price_label }}</b>
            <Link v-if="service.url" :href="service.url" class="btn btn-navy btn-sm" :aria-label="`Détails : ${service.title}`">
                Détails <ArrowUpRight class="size-3.5" aria-hidden="true" />
            </Link>
        </div>
    </article>
</template>
