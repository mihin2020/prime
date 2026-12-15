<script setup lang="ts">
import Breadcrumb from './Breadcrumb.vue';
import type { Crumb } from './types';

/** En-tête des pages internes (maquettes « pagehead ») : titre + fil d'Ariane. */
withDefaults(defineProps<{ title: string; crumbs: Crumb[]; tag?: 'h1' | 'p' }>(), { tag: 'h1' });
</script>

<template>
    <section class="pagehead bg-linear-to-r from-navy-50 via-white to-gold-100">
        <span aria-hidden="true" class="absolute top-1/2 left-[5%] hidden size-8 -translate-y-1/2 border-2 border-gold/60 md:block" />
        <span aria-hidden="true" class="absolute -top-24 right-[8%] size-56 rounded-full border-[28px] border-white/70" />
        <div class="wrap relative flex flex-wrap items-end justify-between gap-5 pt-12">
            <component :is="tag" class="pb-8 text-[30px] font-bold md:text-[40px]"><span class="block">{{ title }}</span></component>
            <Breadcrumb :items="crumbs" />
        </div>
    </section>
</template>
