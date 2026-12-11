<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { FaqItem } from '../types';
import SectionHeading from './SectionHeading.vue';

/** FAQ en accordéon (éléments natifs details/summary, accessibles au clavier). */
withDefaults(defineProps<{ items: FaqItem[]; title?: string; eyebrow?: string }>(), { title: 'Vous vous demandez…', eyebrow: 'Questions fréquentes' });
</script>

<template>
    <section v-if="items.length" class="sec">
        <div class="wrap flex max-w-[880px] flex-col gap-7">
            <SectionHeading center :eyebrow="eyebrow" :title="title" />
            <details v-for="(f, i) in items" :key="f.id" class="card group px-6 py-5" :open="i === 0">
                <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold [&::-webkit-details-marker]:hidden">
                    {{ f.question }}
                    <span class="text-xl text-gold-700 transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                </summary>
                <p class="mt-2.5 whitespace-pre-line muted">{{ f.answer }}</p>
            </details>
            <Link :href="route('faq')" class="btn btn-ghost self-center">Toutes les questions</Link>
        </div>
    </section>
</template>
