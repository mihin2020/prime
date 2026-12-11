<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, Clock, Info } from 'lucide-vue-next';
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

const palette = ['#6E5013', '#0A325D', '#1F4E5F', '#0F4479', '#2C3E66'];
const bg = (p: ProgrammeFeedItem, i: number) => p.color || palette[i % palette.length];
const period = (p: ProgrammeFeedItem) =>
    p.next_cohort ? `Du ${formatDate(p.next_cohort.starts_on, { day: 'numeric', month: 'long' })} au ${formatDate(p.next_cohort.ends_on)}` : null;
</script>

<template>
    <section v-if="items.length" class="sec" :class="variant === 'default' ? 'bg-soft' : ''">
        <div class="wrap flex flex-col gap-10">
            <SectionHeading :eyebrow="eyebrow" :title="title">
                <Link v-if="variant === 'default'" :href="routeOr('programmes.index', undefined, routeOr('catalogue.index'))" class="btn btn-ghost">Tout le catalogue <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </SectionHeading>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,320px),1fr))] gap-[22px]">
                <article v-for="(p, i) in items" :key="p.ulid ?? p.title" class="card flex flex-col overflow-hidden">
                    <div class="flex flex-col gap-2.5 p-[26px] text-white" :style="{ background: bg(p, i) }">
                        <span v-if="p.badge || p.compliance" class="lvl self-start" :class="{ 'bg-white!': i % 2 === 0 }">{{ p.badge || p.compliance }}</span>
                        <h3 class="text-[19px] leading-[1.3] font-bold !text-white">{{ p.title }}</h3>
                    </div>
                    <div class="flex flex-1 flex-col gap-2.5 p-[22px] text-sm">
                        <span v-if="period(p)" class="flex gap-2"><CalendarDays class="size-[18px] flex-none text-navy" aria-hidden="true" /> {{ period(p) }}</span>
                        <span v-if="p.next_cohort?.slots_label" class="flex gap-2"><Clock class="size-[18px] flex-none text-navy" aria-hidden="true" /> {{ p.next_cohort.slots_label }}</span>
                        <span v-if="p.subtitle" class="muted">{{ p.subtitle }}</span>
                        <span v-if="p.price_label" class="font-semibold text-navy">{{ p.price_label }}</span>
                        <Link v-if="p.url" :href="p.url" class="btn btn-navy btn-sm mt-auto self-start">Découvrir <span class="sr-only">{{ p.title }}</span></Link>
                    </div>
                </article>
            </div>
            <div v-if="variant === 'default'" class="goldsoft flex flex-wrap items-center gap-3 px-5 py-4 text-sm">
                <Info class="size-5 text-gold-700" aria-hidden="true" />
                <span class="flex-1">Séances en direct sur Zoom, toutes enregistrées, puis disponibles en autonomie sur la plateforme. Certificat délivré selon la présence et la validation finale.</span>
            </div>
        </div>
    </section>
</template>
