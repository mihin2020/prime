<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Building2, HandHeart, Pill, ShieldPlus } from 'lucide-vue-next';
import { routeOr, type SectorFeedItem } from '../types';
import SectionHeading from './SectionHeading.vue';

/** Offres par secteur (flux `sectors.all`), masquée si vide. */
defineProps<{ items: SectorFeedItem[] }>();
const icons = [HandHeart, ShieldPlus, Pill, Building2];
</script>

<template>
    <section v-if="items.length" class="sec">
        <div class="wrap flex flex-col gap-9">
            <SectionHeading eyebrow="Pour qui" title="Une offre adaptée à chaque secteur">
                <Link :href="routeOr('offres.index')" class="btn btn-ghost">Offres et formules <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </SectionHeading>
            <ul class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,260px),1fr))] gap-5">
                <li v-for="(s, i) in items" :key="s.ulid ?? s.name">
                    <Link :href="s.url ?? routeOr('offres.index')" class="soft flex h-full flex-col gap-2.5 p-[26px] text-ink no-underline hover:text-ink hover:shadow-[0_12px_30px_rgba(6,30,58,.08)]">
                        <component :is="icons[i % icons.length]" class="size-7 text-navy" aria-hidden="true" />
                        <b class="text-lg">{{ s.name }}</b>
                        <span v-if="s.description" class="text-sm muted">{{ s.description }}</span>
                        <span v-if="s.formulas_count" class="mt-auto text-[13px] font-medium text-gold-700">{{ s.formulas_count }} formule{{ s.formulas_count > 1 ? 's' : '' }}</span>
                    </Link>
                </li>
            </ul>
        </div>
    </section>
</template>
