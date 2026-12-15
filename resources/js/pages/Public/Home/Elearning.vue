<script setup lang="ts">
import HomeSeo from '@/components/site/HomeSeo.vue';
import CategoriesTiles from '@/components/site/sections/CategoriesTiles.vue';
import CoursesSection from '@/components/site/sections/CoursesSection.vue';
import FeaturedCohort from '@/components/site/sections/FeaturedCohort.vue';
import HeroElearning from '@/components/site/sections/HeroElearning.vue';
import ProgrammesSection from '@/components/site/sections/ProgrammesSection.vue';
import TeamOffer from '@/components/site/sections/TeamOffer.vue';
import TestimonialsCarousel from '@/components/site/sections/TestimonialsCarousel.vue';
import type { HomeProps } from '@/components/site/types';
import PublicLayout from '@/layouts/PublicLayout.vue';

/** Accueil 2 « E-learning » (CDC §6.2, maquette Accueil2). */
const props = defineProps<HomeProps>();
</script>

<template>
    <HomeSeo :preview="props.preview" />
    <PublicLayout active="home">
        <HeroElearning />
        <CategoriesTiles />
        <ProgrammesSection :items="feeds.programmes" eyebrow="Les plus suivis" title="Programmes certifiants" />
        <CoursesSection :items="feeds.courses" />
        <FeaturedCohort :cohort="feeds.cohorts[0] ?? null" />
        <TestimonialsCarousel :items="testimonials" eyebrow="Avis des apprenants" title="Ils ont suivi nos formations" />
        <TeamOffer />
    </PublicLayout>
</template>
