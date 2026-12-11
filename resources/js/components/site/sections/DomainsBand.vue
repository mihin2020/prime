<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Calculator, HandHeart, Handshake, ShieldPlus, Users } from 'lucide-vue-next';
import { routeOr } from '../types';

/** Bande des cinq domaines d'expertise (CDC §2.1, §6.1). */
const domains = [
    { label: 'Mutualité sociale', icon: HandHeart },
    { label: 'Protection sociale et CSU', icon: ShieldPlus },
    { label: 'Comptabilité des mutuelles', icon: Calculator },
    { label: 'Relations humaines', icon: Users },
    { label: 'Accompagnement', icon: Handshake },
];
</script>

<template>
    <section class="bg-navy" aria-label="Nos domaines">
        <ul class="wrap grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-0.5 py-1.5">
            <li v-for="d in domains" :key="d.label">
                <Link :href="routeOr('services.index')" class="flex items-center gap-3 px-[18px] py-[22px] font-medium text-white no-underline hover:text-gold-100">
                    <component :is="d.icon" class="size-[22px] text-gold" aria-hidden="true" /> {{ d.label }}
                </Link>
            </li>
        </ul>
    </section>
</template>
