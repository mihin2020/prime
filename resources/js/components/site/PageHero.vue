<script setup lang="ts">
import Breadcrumb from './Breadcrumb.vue';
import type { Crumb } from './types';

/** En-tête des pages internes (maquettes « pagehead ») : titre + fil d'Ariane. */
defineProps<{ title: string; crumbs: Crumb[] }>();
</script>

<template>
    <section class="pagehead">
        <span aria-hidden="true" class="absolute -top-20 -right-[60px] size-80 rounded-full border-[44px] border-navy-100" />
        <span aria-hidden="true" class="absolute bottom-7 left-[6%] size-[18px] rotate-45 bg-gold" />
        <div class="wrap relative flex flex-wrap items-end justify-between gap-5 pt-16">
            <h1 class="pb-10 text-[31px] font-bold md:text-[42px]">{{ title }}</h1>
            <Breadcrumb :items="crumbs" />
        </div>
    </section>
</template>
