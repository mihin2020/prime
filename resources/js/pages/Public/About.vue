<script setup lang="ts">
import PageHero from '@/components/site/PageHero.vue';
import Placeholder from '@/components/site/Placeholder.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import ApproachSteps from '@/components/site/sections/ApproachSteps.vue';
import FinalCta from '@/components/site/sections/FinalCta.vue';
import KeyFiguresBand from '@/components/site/sections/KeyFiguresBand.vue';
import type { KeyFigure } from '@/components/site/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Compass, HeartHandshake, LineChart, Lock, Ruler, Target } from 'lucide-vue-next';

/** Page À propos (CDC §5.1, maquette APropos). */
defineProps<{ figures: KeyFigure[] }>();

const timeline = [
    { title: '17 ans d’expérience', text: 'Mutualité, plaidoyer et protection sociale au Burkina Faso et en Afrique de l’Ouest.', gold: true },
    { title: 'Formatrice depuis 2013', text: 'Conception et animation de formations pour les mutuelles sociales et leurs partenaires.', gold: true },
    { title: 'Coach professionnelle', text: 'En cours de certification ICF (International Coaching Federation).', gold: false },
    { title: 'Fondation de PRIME RISE ACADEMY', text: 'Pour élever l’expertise africaine en protection sociale.', gold: false },
];
const values = [
    { title: 'Humanité', text: 'L’humain au centre : adhérent, patient, collaborateur.', icon: HeartHandshake },
    { title: 'Sur mesure', text: 'Chaque intervention part de votre diagnostic.', icon: Ruler },
    { title: 'Confidentialité', text: 'Le coaching suit la déontologie ICF.', icon: Lock },
    { title: 'Impact', text: 'Des résultats mesurés, avant et après.', icon: LineChart },
];
</script>

<template>
    <SeoHead title="À propos" description="PRIME RISE ACADEMY, cabinet de formation, d’accompagnement et de transformation basé à Ouagadougou, fondé par Aissata Aisha BELEM épouse SOULAMA." />
    <PublicLayout active="about" whatsapp-message="Bonjour PRIME RISE ACADEMY, je souhaite prendre rendez-vous.">
        <PageHero title="À propos de nous" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'À propos' }]" />

        <section class="sec">
            <div class="wrap flex flex-wrap items-center gap-14">
                <div class="grid w-full flex-[1_1_440px] grid-cols-2 gap-4">
                    <Placeholder label="Photo : formation en salle" class="row-span-2 min-h-[320px] rounded-3xl md:min-h-[420px]" />
                    <Placeholder label="Photo : coaching" tone="gold" class="aspect-square rounded-3xl" />
                    <div class="flex flex-col justify-center rounded-3xl bg-navy p-[22px] text-white"><b class="text-[40px] text-gold">17</b><span class="text-sm text-[#c9d5e6]">années d’expérience</span></div>
                </div>
                <div class="flex flex-[1_1_480px] flex-col gap-[18px]">
                    <span class="eyebrow">Notre mission</span>
                    <h2 class="h2">Élever l’expertise africaine en protection sociale</h2>
                    <p class="muted">PRIME RISE ACADEMY est un cabinet de formation, d’accompagnement et de transformation basé au Burkina Faso. Nous intervenons en Afrique de l’Ouest, en ligne et en présentiel, auprès des mutuelles sociales, des acteurs de la protection sociale et de la CSU, des structures de santé et des organisations.</p>
                    <p class="muted">Nos domaines : mutualité sociale, protection sociale et couverture sanitaire universelle, comptabilité des mutuelles, relations humaines et accompagnement des équipes. Chaque intervention part d’un diagnostic et se termine par une mesure des résultats.</p>
                    <div class="grid gap-3.5 sm:grid-cols-2">
                        <div class="soft flex flex-col gap-1.5 p-[18px]"><Target class="size-6 text-navy" aria-hidden="true" /><b>Notre promesse</b><span class="text-[13px] muted">Former, accompagner, transformer.</span></div>
                        <div class="soft flex flex-col gap-1.5 p-[18px]"><Compass class="size-6 text-navy" aria-hidden="true" /><b>Notre méthode</b><span class="text-[13px] muted">Diagnostiquer, intervenir, mesurer.</span></div>
                    </div>
                </div>
            </div>
        </section>

        <section class="sec bg-gold-50">
            <div class="wrap flex flex-wrap items-start gap-14">
                <Placeholder label="Portrait de la fondatrice" tone="gold" class="aspect-[4/5] w-full flex-[0_1_360px] rounded-3xl" />
                <div class="flex flex-[1_1_520px] flex-col gap-4">
                    <span class="eyebrow">La fondatrice</span>
                    <h2 class="h2">Aissata Aisha BELEM épouse SOULAMA</h2>
                    <p class="font-medium">Fondatrice et gérante, spécialiste de la mutualité sociale et de la protection sociale, professionnelle de la mutualisation et des relations humaines, formatrice et coach professionnelle.</p>
                    <ol class="mt-2 flex flex-col border-l-2 border-gold-100">
                        <li v-for="(t, i) in timeline" :key="t.title" class="relative pl-6" :class="i < timeline.length - 1 ? 'pb-[22px]' : ''">
                            <span class="absolute top-1 -left-2 size-3.5 rounded-full" :class="t.gold ? 'bg-gold' : 'bg-navy'" aria-hidden="true" />
                            <b>{{ t.title }}</b>
                            <p class="text-sm muted">{{ t.text }}</p>
                        </li>
                    </ol>
                    <p class="goldsoft !bg-white p-4 text-sm"><b>Double expertise rare :</b> protection sociale et relations humaines. Programmes conformes au règlement n°07/2009/CM/UEMOA, approche sur mesure mesurée par des indicateurs.</p>
                </div>
            </div>
        </section>

        <section class="sec">
            <div class="wrap flex flex-col gap-8">
                <div class="flex flex-col items-center gap-2.5 text-center"><span class="eyebrow">Nos valeurs</span><h2 class="h2">Ce qui nous guide</h2></div>
                <ul class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,240px),1fr))] gap-[18px]">
                    <li v-for="v in values" :key="v.title" class="card flex flex-col gap-2.5 p-[26px]">
                        <component :is="v.icon" class="size-6 text-gold-700" aria-hidden="true" />
                        <b class="text-lg">{{ v.title }}</b>
                        <span class="text-sm muted">{{ v.text }}</span>
                    </li>
                </ul>
            </div>
        </section>

        <KeyFiguresBand :figures="figures" :spaced="false" />
        <ApproachSteps class="mt-14" />

        <section class="sec bg-soft">
            <div class="wrap flex flex-col gap-8">
                <div class="flex flex-col gap-2.5"><span class="eyebrow">L’équipe</span><h2 class="h2">Formateurs et coachs</h2></div>
                <div class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,240px),1fr))] gap-5">
                    <article class="card overflow-hidden">
                        <Placeholder label="Photo de la fondatrice" class="aspect-square" />
                        <div class="p-[18px]"><b class="block">Aissata A. BELEM ép. SOULAMA</b><span class="text-[13px] muted">Fondatrice, formatrice, coach</span></div>
                    </article>
                    <article class="card flex flex-col justify-center gap-2 p-6">
                        <b>Formateurs associés</b>
                        <span class="text-sm muted">Les profils des formateurs et coachs associés seront présentés ici au fur et à mesure de leur arrivée.</span>
                    </article>
                </div>
            </div>
        </section>

        <FinalCta class="mt-14 md:mt-[88px]" title="Prenons rendez-vous" text="Premier entretien de cadrage offert, en ligne ou dans vos locaux à Ouagadougou." cta="Prendre rendez-vous" />
    </PublicLayout>
</template>
