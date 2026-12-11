<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Check } from 'lucide-vue-next';
import { routeOr, type FormulaFeedItem } from '../types';
import SectionHeading from './SectionHeading.vue';

/**
 * Formules issues du configurateur d'offres (flux `formulas.featured`).
 * `variant="table"` : tableau tarifaire de l'accueil Digital. Masquée si vide.
 */
withDefaults(defineProps<{ items: FormulaFeedItem[]; variant?: 'cards' | 'table' }>(), { variant: 'cards' });
</script>

<template>
    <section v-if="items.length" class="sec" :class="variant === 'table' ? 'bg-navy-50' : ''">
        <div class="wrap flex flex-col gap-9">
            <SectionHeading :center="variant === 'table'" eyebrow="Offres et formules" title="Une formule pour chaque organisation">
                <Link v-if="variant === 'cards'" :href="routeOr('offres.index')" class="btn btn-ghost">Toutes les formules <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </SectionHeading>
            <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,280px),1fr))] gap-[22px]">
                <article
                    v-for="(f, i) in items"
                    :key="f.ulid ?? f.name"
                    class="flex flex-col gap-4 rounded-card border p-7"
                    :class="variant === 'table' && i === 1 ? 'border-navy bg-navy text-white' : 'border-line bg-white'"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <span v-if="f.sector" class="tag">{{ f.sector }}</span>
                        <span v-if="f.badge" class="lvl">{{ f.badge }}</span>
                    </div>
                    <h3 class="text-xl font-bold" :class="{ '!text-white': variant === 'table' && i === 1 }">{{ f.name }}</h3>
                    <b class="text-2xl" :class="variant === 'table' && i === 1 ? 'text-gold' : 'text-navy'">{{ f.price_label ?? 'Sur devis' }}</b>
                    <span v-if="f.duration" class="text-sm" :class="variant === 'table' && i === 1 ? 'text-navy-100' : 'muted'">{{ f.duration }}</span>
                    <ul v-if="f.included?.length" class="flex flex-col gap-2 text-sm">
                        <li v-for="item in f.included.slice(0, 6)" :key="item" class="flex gap-2"><Check class="mt-0.5 size-4 flex-none text-ok" :class="{ '!text-gold': variant === 'table' && i === 1 }" aria-hidden="true" /> {{ item }}</li>
                    </ul>
                    <Link :href="f.url ?? routeOr('devis')" class="btn mt-auto self-start" :class="variant === 'table' && i === 1 ? 'btn-gold' : 'btn-navy'">Choisir cette formule<span class="sr-only"> {{ f.name }}</span></Link>
                </article>
            </div>
        </div>
    </section>
</template>
