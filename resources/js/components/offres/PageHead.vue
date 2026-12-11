<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

/** Bandeau de titre des pages publiques (classe « pagehead » des maquettes) avec fil d'Ariane. */
defineProps<{ title: string; crumbs: { label: string; href?: string }[] }>();
</script>

<template>
    <section class="pagehead">
        <span aria-hidden="true" class="absolute -top-20 -right-[60px] size-80 rounded-full border-[44px] border-navy-100" />
        <span aria-hidden="true" class="absolute bottom-7 left-[6%] size-[18px] rotate-45 bg-gold" />
        <div class="wrap relative flex flex-wrap items-end justify-between gap-5 pt-12 sm:pt-16">
            <h1 class="pb-8 text-[32px] leading-tight font-bold sm:pb-10 sm:text-[46px]">{{ title }}</h1>
            <nav aria-label="Fil d’Ariane" class="flex flex-wrap items-center gap-2 pb-8 text-sm sm:pb-10">
                <template v-for="(c, i) in crumbs" :key="i">
                    <span v-if="i > 0" class="text-gold" aria-hidden="true">•</span>
                    <Link v-if="c.href" :href="c.href" class="text-muted no-underline hover:text-gold-700">{{ c.label }}</Link>
                    <span v-else class="font-medium text-navy" aria-current="page">{{ c.label }}</span>
                </template>
            </nav>
        </div>
    </section>
</template>
