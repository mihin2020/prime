<script setup lang="ts">
import FormulaCard from '@/components/offres/FormulaCard.vue';
import PageHead from '@/components/offres/PageHead.vue';
import SectorIcon from '@/components/offres/SectorIcon.vue';
import ServiceCard from '@/components/offres/ServiceCard.vue';
import { quoteUrl, type FormulaData, type ServiceCardData } from '@/components/offres/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Page publique d'un secteur : présentation, services, formules (CDC §5.1, OFF-01). */
const props = defineProps<{
    sector: { ulid: string; name: string; slug: string; description: string | null; icon: string | null; image: string | null; seo_title: string; seo_description: string | null };
    services: ServiceCardData[];
    formulas: FormulaData[];
    preview: boolean;
}>();

const devis = computed(() => quoteUrl({}));
const message = computed(() => `Bonjour PRIME RISE ACADEMY, je souhaite des informations sur vos offres pour le secteur « ${props.sector.name} ».`);
</script>

<template>
    <Head :title="sector.seo_title">
        <meta v-if="sector.seo_description" name="description" :content="sector.seo_description" />
    </Head>
    <PublicLayout active="services" :whatsapp-message="message">
        <div v-if="preview" class="bg-gold-50 py-2 text-center text-sm font-medium text-gold-700">Prévisualisation : ce secteur n’est pas encore publié.</div>
        <PageHead :title="sector.name" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Services', href: route('services.index') }, { label: sector.name }]" />

        <section class="sec">
            <div class="wrap flex flex-wrap items-center gap-8">
                <div class="flex flex-[999_1_520px] flex-col gap-4">
                    <span class="inline-flex size-14 items-center justify-center rounded-2xl bg-navy-50 text-navy"><SectorIcon :name="sector.icon" class="size-7" /></span>
                    <p v-if="sector.description" class="text-lg">{{ sector.description }}</p>
                    <div class="flex flex-wrap gap-3">
                        <a v-if="devis" :href="devis" class="btn btn-gold">Demander un devis</a>
                        <Link :href="route('offres.index', { secteur: sector.slug })" class="btn btn-ghost">Simuler une formule</Link>
                    </div>
                </div>
                <img v-if="sector.image" :src="sector.image" alt="" class="aspect-[4/3] flex-[1_1_320px] rounded-[22px] object-cover" loading="lazy" />
            </div>
        </section>

        <section v-if="services.length" class="sec bg-soft">
            <div class="wrap flex flex-col gap-7">
                <div class="flex flex-col gap-2.5"><span class="eyebrow">Catalogue</span><h2 class="h2">Services et formations</h2></div>
                <div class="grid gap-[22px] sm:grid-cols-[repeat(auto-fit,minmax(320px,1fr))]">
                    <ServiceCard v-for="s in services" :key="s.ulid" :service="s" />
                </div>
            </div>
        </section>

        <section v-if="formulas.length" class="sec">
            <div class="wrap flex flex-col gap-7">
                <div class="flex flex-col gap-2.5"><span class="eyebrow">Formules</span><h2 class="h2">Des formules prêtes à l’emploi</h2></div>
                <div class="grid items-stretch gap-[22px] sm:grid-cols-[repeat(auto-fit,minmax(300px,1fr))]">
                    <FormulaCard v-for="f in formulas" :key="f.ulid" :formula="f" />
                </div>
                <p v-if="formulas[0]?.conditions" class="text-sm muted">{{ formulas[0].conditions }}</p>
            </div>
        </section>
    </PublicLayout>
</template>
