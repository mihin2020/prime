<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { computed } from 'vue';
import JsonLd from './JsonLd.vue';
import PreviewBanner from './sections/PreviewBanner.vue';
import SeoHead from './SeoHead.vue';

/**
 * En-tête commun des cinq accueils : balises SEO, données structurées
 * Organization / LocalBusiness (schema.org) et bandeau d'aperçu éventuel.
 */
defineProps<{ preview: { label: string } | null }>();
const { site } = useShared();
const origin = typeof window !== 'undefined' ? window.location.origin : '';
const data = computed(() => ({
    '@context': 'https://schema.org',
    '@type': ['Organization', 'LocalBusiness', 'EducationalOrganization'],
    name: site.value.name,
    slogan: site.value.motto,
    description: `${site.value.tagline} par la formation, l’accompagnement et la transformation.`,
    url: origin + '/',
    logo: origin + site.value.logo,
    image: origin + site.value.logo,
    email: site.value.email,
    telephone: site.value.phone,
    address: { '@type': 'PostalAddress', addressLocality: 'Ouagadougou', addressCountry: 'BF' },
    areaServed: ['Burkina Faso', 'Afrique de l’Ouest'],
    founder: { '@type': 'Person', name: 'Aissata Aisha BELEM épouse SOULAMA' },
    openingHours: ['Mo-Fr 08:00-18:00', 'Sa 09:00-13:00'],
}));
</script>

<template>
    <SeoHead :description="site.seo.description ?? undefined" fallback="Formations certifiantes, accompagnement et transformation des mutuelles sociales, des acteurs de la protection sociale et de la CSU et des structures de santé en Afrique de l’Ouest." />
    <JsonLd :data="data" />
    <PreviewBanner v-if="preview" :label="preview.label" />
</template>
