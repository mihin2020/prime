<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays } from 'lucide-vue-next';
import Placeholder from '../Placeholder.vue';
import { routeOr, type ProgrammeFeedItem } from '../types';
import SectionHeading from './SectionHeading.vue';

/**
 * Programmes certifiants (flux `programmes.featured`). Masquée si le flux est vide.
 * `variant="academie"` reprend les cartes de l'accueil Académie.
 */
withDefaults(defineProps<{ items: ProgrammeFeedItem[]; variant?: 'default' | 'academie'; eyebrow?: string; title?: string }>(), {
    variant: 'default',
    eyebrow: 'Certificats en ligne · 12 semaines',
    title: 'Nos programmes certifiants',
});

const period = (p: ProgrammeFeedItem) =>
    p.next_cohort ? `Du ${formatDate(p.next_cohort.starts_on, { day: 'numeric', month: 'long' })} au ${formatDate(p.next_cohort.ends_on)}` : null;
</script>

<template>
    <section v-if="items.length" class="sec" :class="variant === 'default' ? 'bg-soft' : ''">
        <div class="wrap flex flex-col gap-10">
            <SectionHeading :eyebrow="eyebrow" :title="title">
                <Link v-if="variant === 'default'" :href="routeOr('programmes.index', undefined, routeOr('catalogue.index'))" class="btn btn-ghost">Tout voir <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </SectionHeading>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,320px),1fr))] gap-6">
                <article v-for="p in items" :key="p.ulid ?? p.title" class="card lift relative flex flex-col gap-4 p-3.5">
                    <div class="relative">
                        <Placeholder :label="p.title" class="aspect-[16/10] rounded-xl" />
                        <span v-if="p.badge || p.compliance" class="lvl absolute top-3 left-3">{{ p.badge || p.compliance }}</span>
                    </div>
                    <div class="flex flex-1 flex-col gap-3 px-1.5 pb-1.5">
                        <b v-if="p.price_label" class="text-navy">{{ p.price_label }}</b>
                        <h3 class="text-[17px] leading-[1.35] font-semibold">
                            <Link v-if="p.url" :href="p.url" class="text-ink no-underline after:absolute after:inset-0">{{ p.title }}</Link>
                            <template v-else>{{ p.title }}</template>
                        </h3>
                        <span v-if="period(p)" class="mt-auto flex items-center gap-2 border-t border-line pt-3 text-xs muted"><CalendarDays class="size-4" aria-hidden="true" /> {{ period(p) }}</span>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>
