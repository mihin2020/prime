<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { whatsappLink } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, MessageCircle } from 'lucide-vue-next';
import { routeOr } from '../types';

/**
 * Bandeau d'appel final. `gold` : accueil Institutionnel (devis + WhatsApp),
 * `dark` : accueil Digital, `warm` : accueil Chaleureux.
 */
withDefaults(
    defineProps<{ variant?: 'gold' | 'dark' | 'warm'; title?: string; text?: string; cta?: string; href?: string }>(),
    {
        variant: 'gold',
        title: 'Un projet de formation ou d’accompagnement ?',
        text: 'Premier entretien de cadrage offert, en ligne ou dans vos locaux. Devis personnalisé selon les modules choisis.',
        cta: 'Demander un devis',
    },
);
const { site } = useShared();
</script>

<template>
    <section class="px-6 pb-20 md:pb-24">
        <div
            v-if="variant === 'dark'"
            class="wrap flex flex-col items-center gap-[18px] rounded-[28px] bg-navy-900 !px-6 py-14 text-center text-white md:!px-14"
            style="background-image: radial-gradient(circle at 85% 15%, rgba(193, 149, 55, 0.35), transparent 45%)"
        >
            <h2 class="h2 !text-white">{{ title }}</h2>
            <p class="text-[#c9d5e6]">{{ text }}</p>
            <Link :href="href ?? routeOr('devis')" class="btn btn-gold">{{ cta }} <ArrowRight class="size-4" aria-hidden="true" /></Link>
        </div>
        <div v-else-if="variant === 'warm'" class="wrap flex flex-wrap items-center justify-between gap-6 rounded-[36px] bg-gold-100 !px-8 py-14 md:!px-14">
            <h2 class="h2 flex-[1_1_460px] md:!text-[29px]">{{ title }}</h2>
            <Link :href="href ?? routeOr('devis')" class="btn btn-navy">{{ cta }} <ArrowRight class="size-4" aria-hidden="true" /></Link>
        </div>
        <div v-else class="wrap flex flex-wrap items-center justify-between gap-8 rounded-[28px] border border-gold-100 bg-gold-50 !px-6 py-12 md:!px-12">
            <div class="flex flex-[1_1_480px] flex-col gap-3">
                <h2 class="h2 md:!text-[29px]">{{ title }}</h2>
                <p class="muted">{{ text }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Link :href="href ?? routeOr('devis')" class="btn btn-navy">{{ cta }} <ArrowRight class="size-4" aria-hidden="true" /></Link>
                <a :href="whatsappLink(site.whatsapp, 'Bonjour PRIME RISE ACADEMY, je souhaite un entretien de cadrage.')" target="_blank" rel="noopener" class="btn btn-ghost"><MessageCircle class="size-4" aria-hidden="true" /> {{ site.phone }}</a>
            </div>
        </div>
    </section>
</template>
