<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Clock, Video } from 'lucide-vue-next';
import { routeOr, type CohortFeedItem } from '../types';

/** Prochaines cohortes et sessions (flux `cohorts.upcoming`, maquette Accueil 4). Masquée si vide. */
withDefaults(defineProps<{ items: CohortFeedItem[]; title?: string; eyebrow?: string; text?: string; soft?: boolean }>(), {
    title: 'Prochaines sessions',
    eyebrow: 'Agenda',
    text: 'Cohortes en ligne et sessions en présentiel. Tarifs de groupe pour les organisations.',
    soft: true,
});
const day = (d: string) => formatDate(d, { day: 'numeric' });
const month = (d: string) => formatDate(d, { month: 'short' }).toUpperCase();
</script>

<template>
    <section v-if="items.length" class="sec" :class="{ 'bg-soft': soft }">
        <div class="wrap flex flex-wrap gap-10">
            <div class="flex flex-[1_1_360px] flex-col gap-3.5">
                <span class="eyebrow">{{ eyebrow }}</span>
                <h2 class="h2">{{ title }}</h2>
                <p class="muted">{{ text }}</p>
                <Link :href="routeOr('agenda')" class="btn btn-navy self-start">Tout l’agenda <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </div>
            <ul class="flex min-w-0 flex-[2_1_560px] flex-col gap-3.5">
                <li v-for="c in items" :key="c.ulid ?? c.title + c.date" class="card flex flex-wrap items-center gap-5 px-[22px] py-[18px]">
                    <time :datetime="c.date" class="min-w-16 text-center">
                        <b class="block text-[28px] leading-none text-navy">{{ day(c.date) }}</b>
                        <span class="text-xs muted">{{ month(c.date) }}</span>
                    </time>
                    <div class="min-w-[200px] flex-1">
                        <b>{{ c.title }}</b>
                        <div class="flex flex-wrap gap-3.5 text-[13px] muted">
                            <span class="inline-flex items-center gap-1"><Video class="size-3.5" aria-hidden="true" /> En direct sur Zoom</span>
                            <span v-if="c.slots_label || c.time_gmt" class="inline-flex items-center gap-1"><Clock class="size-3.5" aria-hidden="true" /> {{ c.slots_label || c.time_gmt }}</span>
                        </div>
                    </div>
                    <span v-if="c.seats_left !== null && c.seats_left !== undefined && c.seats_left <= 15" class="chip c-warn">{{ c.seats_left }} place{{ c.seats_left > 1 ? 's' : '' }}</span>
                    <span v-else-if="c.status_label" class="chip c-ok">{{ c.status_label }}</span>
                    <Link :href="c.url ?? routeOr('agenda')" class="btn btn-ghost btn-sm">Réserver<span class="sr-only"> {{ c.title }}</span></Link>
                </li>
            </ul>
        </div>
    </section>
</template>
