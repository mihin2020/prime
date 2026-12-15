<script setup lang="ts">
import HomeSeo from '@/components/site/HomeSeo.vue';
import CoursesSection from '@/components/site/sections/CoursesSection.vue';
import DomainsBand from '@/components/site/sections/DomainsBand.vue';
import FinalCta from '@/components/site/sections/FinalCta.vue';
import HeroInstitutionnel from '@/components/site/sections/HeroInstitutionnel.vue';
import KeyFiguresBand from '@/components/site/sections/KeyFiguresBand.vue';
import ProgrammesSection from '@/components/site/sections/ProgrammesSection.vue';
import ServicesSection from '@/components/site/sections/ServicesSection.vue';
import TestimonialsCarousel from '@/components/site/sections/TestimonialsCarousel.vue';
import type { HomeProps } from '@/components/site/types';
import PublicLayout from '@/layouts/PublicLayout.vue';

/** Accueil 1 « Institutionnel » (CDC §6.1, maquette Main) — modèle par défaut. */
const props = defineProps<HomeProps>();
</script>

<template>
    <HomeSeo :preview="props.preview" />
    <PublicLayout active="home">
        <HeroInstitutionnel :next-cohort="feeds.cohorts[0] ?? null" />
        <DomainsBand />
        <ProgrammesSection :items="feeds.programmes" />
        <CoursesSection :items="feeds.courses" />
        <ServicesSection :items="feeds.services" />
        <KeyFiguresBand :figures="figures" />
        <TestimonialsCarousel :items="testimonials" />
        <FinalCta title="Premier entretien de cadrage offert" text="Un projet de formation ou d’accompagnement ? Parlons-en." />
    </PublicLayout>
</template>
