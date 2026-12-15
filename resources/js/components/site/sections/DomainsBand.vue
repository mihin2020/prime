<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Calculator, HandHeart, Handshake, ShieldPlus, Users } from 'lucide-vue-next';
import { routeOr } from '../types';

/** Les cinq domaines d'expertise (CDC §2.1, §6.1), chacun vers la page qui lui correspond. */
const services = (type: string) => routeOr('services.index', { type });
const domains = [
    { label: 'Mutualité sociale', text: 'Créer, agréer et gouverner', icon: HandHeart, href: routeOr('programmes.index', undefined, services('programme')) },
    { label: 'Protection sociale', text: 'CSU, cadres et dispositifs', icon: ShieldPlus, href: routeOr('cours.index', { categorie: ['protection-sociale-et-csu'] }, services('training')) },
    { label: 'Comptabilité', text: 'PCMS et états financiers', icon: Calculator, href: routeOr('programmes.index', undefined, services('programme')) },
    { label: 'Relations humaines', text: 'Accueil et cohésion', icon: Users, href: services('team_building') },
    { label: 'Accompagnement', text: 'Coaching et conseil', icon: Handshake, href: services('coaching') },
];
</script>

<template>
    <section class="relative -mt-0.5 bg-white pt-4 pb-10" aria-label="Nos domaines">
        <ul class="wrap grid grid-cols-1 gap-3.5 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5">
            <li v-for="d in domains" :key="d.label">
                <Link :href="d.href" class="card lift group flex h-full items-center gap-3.5 p-4 text-ink no-underline hover:border-gold hover:text-ink xl:flex-col xl:items-start xl:gap-4 xl:p-5">
                    <span class="flex size-12 flex-none items-center justify-center rounded-2xl bg-gold-100 text-gold-700 transition-colors duration-300 group-hover:bg-navy group-hover:text-white"><component :is="d.icon" class="size-[22px]" aria-hidden="true" /></span>
                    <span class="min-w-0 flex-1"><b class="block text-[15px]">{{ d.label }}</b><span class="text-[12px] muted">{{ d.text }}</span></span>
                    <ArrowUpRight class="size-4 flex-none text-muted transition-transform duration-300 group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-gold-700 xl:absolute xl:top-5 xl:right-5" aria-hidden="true" />
                </Link>
            </li>
        </ul>
    </section>
</template>
