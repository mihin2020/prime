<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Award, Globe, Monitor, ShieldCheck } from 'lucide-vue-next';
import Placeholder from '../Placeholder.vue';
import { routeOr, type CohortFeedItem } from '../types';

/** Héros de l'accueil Institutionnel (CDC §6.1, maquette Main). */
defineProps<{ nextCohort?: CohortFeedItem | null }>();
</script>

<template>
    <section class="relative overflow-hidden bg-navy-50">
        <div class="wrap flex flex-wrap items-center gap-12 pt-14 pb-20 md:pt-[72px] md:pb-24">
            <div class="flex min-w-0 flex-[1_1_480px] flex-col gap-[22px]">
                <span class="eyebrow">Former • Accompagner • Transformer</span>
                <h1 class="text-[33px] leading-[1.12] font-bold tracking-[-.02em] md:text-[48px]">Élever l’expertise africaine en <span class="underline-gold">protection sociale</span></h1>
                <p class="max-w-[580px] text-[16px] muted">Formations certifiantes, accompagnement et transformation des organisations : mutuelles sociales, acteurs de la couverture sanitaire universelle, structures de santé et leurs équipes.</p>
                <div class="flex flex-wrap gap-3.5">
                    <Link :href="routeOr('programmes.index', undefined, routeOr('catalogue.index'))" class="btn btn-gold">Voir les certificats <ArrowUpRight class="size-4" aria-hidden="true" /></Link>
                    <Link :href="routeOr('devis')" class="btn btn-ghost">Parler de mon projet</Link>
                </div>
                <ul class="mt-1.5 flex flex-wrap gap-2.5" aria-label="Nos atouts">
                    <li class="tag"><Monitor class="size-3.5" aria-hidden="true" /> 100 % en ligne ou en présentiel</li>
                    <li class="tag"><Globe class="size-3.5" aria-hidden="true" /> Ouagadougou • Bobo-Dioulasso • Afrique de l’Ouest</li>
                    <li class="tag"><ShieldCheck class="size-3.5" aria-hidden="true" /> Conforme au règlement UEMOA</li>
                </ul>
            </div>
            <div class="relative min-h-[380px] w-full flex-[1_1_440px] md:min-h-[460px]">
                <Placeholder label="Photo : professionnelle en formation" class="absolute inset-[0_0_40px_0] rounded-[28px] sm:left-[60px]" />
                <div class="card absolute bottom-0 left-0 flex items-center gap-3.5 px-5 py-[18px] shadow-[0_18px_40px_rgba(6,30,58,.12)]">
                    <span class="flex size-12 items-center justify-center rounded-[14px] bg-gold-100 text-gold-700"><Award class="size-6" aria-hidden="true" /></span>
                    <span><b class="block text-[20px]">17 ans</b><span class="text-[12px] muted">en mutualité et protection sociale</span></span>
                </div>
                <Link
                    v-if="nextCohort"
                    :href="nextCohort.url ?? routeOr('agenda')"
                    class="card absolute top-[34px] right-0 flex w-[230px] flex-col gap-1.5 px-[18px] py-4 no-underline shadow-[0_18px_40px_rgba(6,30,58,.12)] sm:-right-2"
                >
                    <span class="text-xs muted">Prochaine cohorte</span>
                    <b class="text-base leading-[1.3] text-navy">{{ nextCohort.title }}</b>
                    <span class="chip c-gold self-start">{{ formatDate(nextCohort.date, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}</span>
                </Link>
            </div>
        </div>
    </section>
</template>
