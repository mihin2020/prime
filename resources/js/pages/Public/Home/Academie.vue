<script setup lang="ts">
import HomeSeo from '@/components/site/HomeSeo.vue';
import FinalCta from '@/components/site/sections/FinalCta.vue';
import Gallery from '@/components/site/sections/Gallery.vue';
import HeroAcademie from '@/components/site/sections/HeroAcademie.vue';
import KeyFiguresBand from '@/components/site/sections/KeyFiguresBand.vue';
import ProgrammesSection from '@/components/site/sections/ProgrammesSection.vue';
import QuickAccess from '@/components/site/sections/QuickAccess.vue';
import RecentPosts from '@/components/site/sections/RecentPosts.vue';
import UpcomingCohorts from '@/components/site/sections/UpcomingCohorts.vue';
import WhyUs from '@/components/site/sections/WhyUs.vue';
import type { HomeProps } from '@/components/site/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { routeOr } from '@/components/site/types';

/** Accueil 4 « Académie » (CDC §6.4, maquette Accueil4). */
const props = defineProps<HomeProps>();
</script>

<template>
    <HomeSeo :preview="props.preview" />
    <PublicLayout active="home">
        <HeroAcademie />
        <QuickAccess />
        <ProgrammesSection :items="feeds.programmes" variant="academie" eyebrow="Programmes phares" title="Nos certificats 2027" />
        <UpcomingCohorts :items="feeds.cohorts" />
        <WhyUs />
        <Gallery eyebrow="En images" title="Nos sessions de formation" />
        <KeyFiguresBand :figures="figures" :spaced="false" />
        <RecentPosts :posts="posts" eyebrow="Actualités et événements" title="Les dernières nouvelles" />
        <FinalCta title="Une question sur nos programmes ?" text="Écrivez-nous ou appelez-nous : nous vous répondons sous 24 h ouvrées." cta="Nous contacter" :href="routeOr('contact')" />
    </PublicLayout>
</template>
