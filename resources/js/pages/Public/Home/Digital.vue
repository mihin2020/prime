<script setup lang="ts">
import HomeSeo from '@/components/site/HomeSeo.vue';
import FaqAccordion from '@/components/site/sections/FaqAccordion.vue';
import FinalCta from '@/components/site/sections/FinalCta.vue';
import FormulasSection from '@/components/site/sections/FormulasSection.vue';
import HeroDigital from '@/components/site/sections/HeroDigital.vue';
import PartnerLogos from '@/components/site/sections/PartnerLogos.vue';
import PlatformBento from '@/components/site/sections/PlatformBento.vue';
import type { HomeProps } from '@/components/site/types';
import PublicLayout from '@/layouts/PublicLayout.vue';

/**
 * Accueil 3 « Digital » (CDC §6.3, maquette Accueil3). Le bloc « Parcours IA »
 * n'est pas affiché tant que le module CourseAI n'existe pas.
 */
const props = defineProps<HomeProps>();
</script>

<template>
    <HomeSeo :preview="props.preview" />
    <PublicLayout active="home">
        <HeroDigital />
        <PartnerLogos />
        <PlatformBento />
        <FormulasSection :items="feeds.formulas" variant="table" />
        <FaqAccordion :items="faqs" />
        <FinalCta variant="dark" title="Prêt à faire progresser votre organisation ?" text="Premier entretien de cadrage offert, en ligne ou dans vos locaux." cta="Réserver mon rendez-vous" />
    </PublicLayout>
</template>
