<script setup lang="ts">
import PageHead from '@/components/offres/PageHead.vue';
import ServiceCard from '@/components/offres/ServiceCard.vue';
import type { Option, ServiceCardData } from '@/components/offres/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Liste des services filtrable par secteur et par type (maquette Services, CDC §5.1). */
const props = defineProps<{
    services: ServiceCardData[];
    sectors: { slug: string; name: string }[];
    types: Option[];
    filters: { secteur: string | null; type: string | null };
}>();

function href(secteur: string | null, type: string | null): string {
    const query: Record<string, string> = {};
    if (secteur) query.secteur = secteur;
    if (type) query.type = type;
    return route('services.index', query);
}

const hasFilters = computed(() => props.filters.secteur !== null || props.filters.type !== null);
const devisHref = route().has('devis') ? route('devis') : null;
</script>

<template>
    <Head title="Nos services">
        <meta name="description" content="Services, formations et accompagnements de PRIME RISE ACADEMY par secteur : mutuelles sociales, protection sociale et CSU, pharmacies, entreprises." />
    </Head>
    <PublicLayout active="services">
        <PageHead title="Nos services" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Services' }]" />

        <section class="sec">
            <div class="wrap flex flex-col gap-7">
                <p class="max-w-[820px] text-base muted">Chaque secteur dispose de sa propre offre, composée de modules de formation et de services d’accompagnement. Le catalogue s’enrichit au fil des programmes.</p>

                <nav class="tabs self-start" aria-label="Filtrer par secteur">
                    <Link :href="href(null, filters.type)" :class="{ on: !filters.secteur }" preserve-scroll :aria-current="!filters.secteur ? 'page' : undefined">Tous</Link>
                    <Link v-for="s in sectors" :key="s.slug" :href="href(s.slug, filters.type)" :class="{ on: filters.secteur === s.slug }" preserve-scroll :aria-current="filters.secteur === s.slug ? 'page' : undefined">{{ s.name }}</Link>
                </nav>
                <nav v-if="types.length > 1" class="flex flex-wrap gap-2" aria-label="Filtrer par type">
                    <Link :href="href(filters.secteur, null)" class="tag no-underline" :class="!filters.type ? 'bg-navy text-white' : ''" preserve-scroll>Tous les types</Link>
                    <Link v-for="t in types" :key="t.value" :href="href(filters.secteur, t.value)" class="tag no-underline" :class="filters.type === t.value ? 'bg-navy text-white' : ''" preserve-scroll>{{ t.label }}</Link>
                </nav>

                <div v-if="services.length" class="grid gap-[22px] sm:grid-cols-[repeat(auto-fit,minmax(320px,1fr))]">
                    <ServiceCard v-for="s in services" :key="s.ulid" :service="s" />
                </div>
                <div v-else class="soft flex flex-col items-start gap-3 p-6">
                    <b>Aucun service ne correspond à ces filtres.</b>
                    <Link v-if="hasFilters" :href="route('services.index')" class="btn btn-ghost btn-sm">Voir tous les services</Link>
                </div>
            </div>
        </section>

        <section class="px-4 pb-24 sm:px-6">
            <div class="wrap flex flex-wrap items-center justify-between gap-6 rounded-[28px] bg-navy p-7 text-white sm:p-11">
                <div class="flex-[1_1_420px]">
                    <h2 class="text-[26px] text-white sm:text-[28px]">Votre secteur n’apparaît pas ?</h2>
                    <p class="mt-2 text-[#C9D5E6]">Nous composons une offre sur mesure à partir de nos modules. Premier entretien de cadrage offert.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <Link :href="route('offres.index')" class="btn btn-gold">Voir les offres et formules</Link>
                    <a v-if="devisHref" :href="devisHref" class="btn border-[#2A5283] text-white hover:text-white">Demander un devis</a>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
