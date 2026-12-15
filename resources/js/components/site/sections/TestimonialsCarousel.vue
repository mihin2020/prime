<script setup lang="ts">
import { Star } from 'lucide-vue-next';
import type { Testimonial } from '../types';
import SectionHeading from './SectionHeading.vue';

/**
 * Témoignages : liste à faire glisser à la main, sans défilement automatique.
 */
withDefaults(defineProps<{ items: Testimonial[]; title?: string; eyebrow?: string; tone?: 'soft' | 'warm' }>(), {
    title: 'Ils nous ont fait confiance',
    eyebrow: 'Témoignages',
    tone: 'soft',
});

const initials = (n: string) => n.split(/\s+/).slice(0, 2).map((p) => p[0]).join('').toUpperCase();
</script>

<template>
    <section v-if="items.length" class="sec overflow-hidden" :aria-label="title">
        <div class="wrap">
            <SectionHeading :eyebrow="eyebrow" :title="title" />
        </div>
        <div class="belt mt-9" tabindex="0" role="region" :aria-label="title">
            <ul class="track">
                <li v-for="(t, i) in items" :key="i" class="flex w-[min(84vw,400px)] flex-none flex-col gap-4 p-7" :class="tone === 'warm' ? 'rounded-[28px] bg-gold-100' : 'soft'">
                    <span class="flex gap-0.5 text-[#b57f10]" :aria-label="`Note ${t.rating} sur 5`" role="img">
                        <Star v-for="n in 5" :key="n" class="size-4" :class="n <= t.rating ? 'fill-current' : 'opacity-30'" aria-hidden="true" />
                    </span>
                    <blockquote class="m-0 text-[15px] leading-relaxed">« {{ t.quote }} »</blockquote>
                    <span class="mt-auto flex items-center gap-3">
                        <span class="av" aria-hidden="true">{{ initials(t.name) }}</span>
                        <span>
                            <b class="block text-[14px]">{{ t.name }}</b>
                            <span class="text-[12px] muted">{{ [t.role, t.organization].filter(Boolean).join(', ') }}</span>
                        </span>
                    </span>
                </li>
            </ul>
        </div>
    </section>
</template>

<style scoped>
/* Aucun mouvement automatique : la liste se fait glisser à la main ou au clavier. */
.belt {
    overflow-x: auto;
    scroll-snap-type: x proximity;
    padding: 0 max(20px, calc((100vw - 1180px) / 2));
}
.track {
    display: flex;
    width: max-content;
    margin: 0;
    padding: 4px 0 12px;
    list-style: none;
}
.track > li {
    margin-right: 22px;
    scroll-snap-align: start;
}
</style>
