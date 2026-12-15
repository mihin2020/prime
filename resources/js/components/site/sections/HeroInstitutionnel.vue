<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, ArrowUpRight, CalendarDays } from 'lucide-vue-next';
import { routeOr, type CohortFeedItem } from '../types';
import WaveDivider from './WaveDivider.vue';

/** Héros de l'accueil Institutionnel (CDC §6.1) : photo entière, prochaine cohorte dessous, rien ne recouvre l'image. */
defineProps<{ nextCohort?: CohortFeedItem | null }>();

const facts = [
    { value: '17 ans', label: 'd’expertise mutualiste' },
    { value: '100 %', label: 'en ligne et en direct' },
    { value: '12 sem.', label: 'par certificat' },
];
</script>

<template>
    <section class="relative overflow-hidden bg-navy text-white">
        <div class="wrap grid items-center gap-10 pt-10 pb-24 md:pt-14 md:pb-40 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.08fr)] lg:gap-14">
            <div class="flex min-w-0 flex-col gap-6">
                <span class="eyebrow !text-[#e9d3a3]">Former • Accompagner • Transformer</span>
                <h1 class="text-[34px] leading-[1.12] font-bold tracking-[-.02em] text-white md:text-[50px]">Élever l’expertise africaine en <span class="text-[#e8bd5f]">protection sociale</span></h1>
                <p class="max-w-[480px] text-[16px] text-[#dbe5f2]">Certifications, accompagnement et transformation des organisations.</p>
                <div class="flex flex-wrap gap-3.5">
                    <Link :href="routeOr('programmes.index', undefined, routeOr('catalogue.index'))" class="btn btn-gold">Voir les certificats <ArrowUpRight class="size-4" aria-hidden="true" /></Link>
                    <Link :href="routeOr('devis')" class="btn border-white/50 text-white hover:border-white hover:bg-white hover:text-navy">Parler de mon projet</Link>
                </div>
                <ul class="m-0 grid list-none grid-cols-3 gap-4 border-t border-white/20 p-0 pt-5">
                    <li v-for="f in facts" :key="f.value"><b class="block text-[20px] leading-tight text-[#e8bd5f] md:text-[26px]">{{ f.value }}</b><span class="text-[12px] text-[#dbe5f2] md:text-[13px]">{{ f.label }}</span></li>
                </ul>
            </div>

            <div class="overflow-hidden rounded-[24px] bg-white shadow-[0_30px_60px_-30px_rgba(0,0,0,.6)]">
                <img src="/images/photos/pexels-3894376.jpg" alt="Quatre professionnelles réunies autour d’un ordinateur" width="1200" height="800" fetchpriority="high" class="block aspect-[3/2] w-full object-cover" />
                <Link v-if="nextCohort" :href="nextCohort.url ?? routeOr('agenda')" class="group flex items-center gap-3.5 p-4 text-ink no-underline transition-colors hover:bg-gold-50 hover:text-ink md:px-5">
                    <span class="flex size-12 flex-none items-center justify-center rounded-2xl bg-gold-100 text-gold-700"><CalendarDays class="size-[22px]" aria-hidden="true" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-[12px] muted">Prochaine cohorte : {{ formatDate(nextCohort.date, { day: 'numeric', month: 'long', year: 'numeric' }) }}</span>
                        <b class="block text-[15px] leading-snug text-navy">{{ nextCohort.title }}</b>
                    </span>
                    <ArrowRight class="size-5 flex-none text-gold-700 transition-transform group-hover:translate-x-1" aria-hidden="true" />
                </Link>
            </div>
        </div>
        <WaveDivider />
    </section>
</template>
