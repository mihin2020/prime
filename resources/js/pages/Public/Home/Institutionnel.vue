<script setup lang="ts">
import HomeSeo from '@/components/site/HomeSeo.vue';
import ApproachSteps from '@/components/site/sections/ApproachSteps.vue';
import DomainsBand from '@/components/site/sections/DomainsBand.vue';
import FinalCta from '@/components/site/sections/FinalCta.vue';
import FormulasSection from '@/components/site/sections/FormulasSection.vue';
import FounderSection from '@/components/site/sections/FounderSection.vue';
import HeroInstitutionnel from '@/components/site/sections/HeroInstitutionnel.vue';
import KeyFiguresBand from '@/components/site/sections/KeyFiguresBand.vue';
import ProblemSection from '@/components/site/sections/ProblemSection.vue';
import ProgrammesSection from '@/components/site/sections/ProgrammesSection.vue';
import RecentPosts from '@/components/site/sections/RecentPosts.vue';
import SectorsSection from '@/components/site/sections/SectorsSection.vue';
import ServicesSection from '@/components/site/sections/ServicesSection.vue';
import TestimonialsCarousel from '@/components/site/sections/TestimonialsCarousel.vue';
import UpcomingCohorts from '@/components/site/sections/UpcomingCohorts.vue';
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
        <ProblemSection />
        <ProgrammesSection :items="feeds.programmes" />
        <SectorsSection :items="feeds.sectors" />
        <ServicesSection :items="feeds.services" />
        <ApproachSteps />
        <KeyFiguresBand :figures="figures" />
        <FormulasSection :items="feeds.formulas" />
        <FounderSection />
        <TestimonialsCarousel :items="testimonials" />
        <UpcomingCohorts :items="feeds.cohorts" eyebrow="Prochaines cohortes et sessions" title="Les prochaines dates" />
        <RecentPosts :posts="posts" />
        <FinalCta title="Premier entretien de cadrage offert" text="Un projet de formation ou d’accompagnement ? Parlons-en, en ligne ou dans vos locaux. Devis personnalisé selon les modules choisis." />
    </PublicLayout>
</template>
