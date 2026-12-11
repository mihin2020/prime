<script setup lang="ts">
import HomeSeo from '@/components/site/HomeSeo.vue';
import FinalCta from '@/components/site/sections/FinalCta.vue';
import Gallery from '@/components/site/sections/Gallery.vue';
import HeroChaleureux from '@/components/site/sections/HeroChaleureux.vue';
import TeamQuiz from '@/components/site/sections/TeamQuiz.vue';
import TestimonialsCarousel from '@/components/site/sections/TestimonialsCarousel.vue';
import UpcomingCohorts from '@/components/site/sections/UpcomingCohorts.vue';
import ValuesBubbles from '@/components/site/sections/ValuesBubbles.vue';
import type { HomeProps } from '@/components/site/types';
import PublicLayout from '@/layouts/PublicLayout.vue';

/** Accueil 5 « Chaleureux » (CDC §6.5, maquette Accueil5) : relations humaines et team building. */
const props = defineProps<HomeProps>();
</script>

<template>
    <HomeSeo :preview="props.preview" />
    <PublicLayout active="home" whatsapp-message="Bonjour PRIME RISE ACADEMY, je souhaite organiser un team building pour mon équipe.">
        <div class="bg-[#fffdf8]">
            <HeroChaleureux />
            <ValuesBubbles />
            <TeamQuiz />
            <Gallery />
            <TestimonialsCarousel :items="testimonials" tone="warm" eyebrow="Ils témoignent" title="Ce que les équipes en disent" />
            <UpcomingCohorts :items="feeds.cohorts" eyebrow="Agenda" title="Prochains ateliers" text="Ateliers en présentiel et séances en ligne pour vos équipes." :soft="false" />
            <FinalCta variant="warm" title="Offrez à votre équipe un moment qui la transforme" cta="Parlons-en" />
        </div>
    </PublicLayout>
</template>
