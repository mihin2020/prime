<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import Placeholder from '../Placeholder.vue';
import { routeOr, type KeyFigure } from '../types';

/**
 * Expérience et chiffres clés (CDC §6.1). Masqué si aucun chiffre n'est renseigné.
 * Une année (« 2013 ») se lit après son libellé.
 */
withDefaults(defineProps<{ figures: KeyFigure[]; spaced?: boolean }>(), { spaced: true });
const isYear = (f: KeyFigure) => /^(19|20)\d{2}$/.test(f.value.trim());
</script>

<template>
    <section v-if="figures.length" :class="spaced ? 'px-6 pt-14 md:pt-[88px]' : 'px-6'" aria-label="Notre expérience">
        <div class="wrap grid overflow-hidden rounded-[28px] bg-navy !p-0 text-white md:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
            <Placeholder label="Formation en salle animée par PRIME RISE ACADEMY" class="min-h-[220px] md:min-h-[380px]" />
            <div class="relative flex flex-col justify-center gap-8 p-7 md:p-12">
                <span aria-hidden="true" class="absolute hidden md:block -top-10 -right-10 size-36 rounded-[36px] border-2 border-gold/30" />
                <h2 class="max-w-[440px] text-[24px] leading-[1.25] font-semibold text-white md:text-[30px]">L’expérience du terrain, au service de vos équipes</h2>
                <dl class="grid gap-x-8 gap-y-6" :class="figures.length > 1 ? 'sm:grid-cols-2' : ''">
                    <div v-for="f in figures" :key="f.id" class="flex gap-2 border-l-[3px] border-gold pl-5" :class="isYear(f) ? 'flex-col justify-between' : 'flex-col-reverse justify-end'">
                        <dt class="text-sm text-[#dbe5f2] first-letter:uppercase">{{ f.label }}</dt>
                        <dd class="m-0 flex items-baseline gap-2 leading-none font-bold text-gold">
                            <span class="text-[44px] md:text-[56px]">{{ f.value }}</span>
                            <span v-if="f.suffix" class="text-[22px]">{{ f.suffix }}</span>
                        </dd>
                    </div>
                </dl>
                <Link :href="routeOr('pages.about')" class="btn btn-gold self-start">Découvrir le cabinet <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </div>
        </div>
    </section>
</template>
