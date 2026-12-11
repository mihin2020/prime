<script setup lang="ts">
import FormulaCard from '@/components/offres/FormulaCard.vue';
import PageHead from '@/components/offres/PageHead.vue';
import PriceSimulator from '@/components/offres/PriceSimulator.vue';
import type { FormulaData, SimulatorItem } from '@/components/offres/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CreditCard, Monitor, Phone, Users } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Offres et formules par secteur, avec simulateur (maquette Formules, CDC §5.1, OFF-05 à OFF-07). */
interface SectorOffer {
    ulid: string;
    name: string;
    slug: string;
    description: string | null;
    url: string | null;
    formulas: FormulaData[];
    items: SimulatorItem[];
    discounts: string[];
}

const props = defineProps<{ sectors: SectorOffer[]; initialSector: string | null }>();
const current = ref<string | null>(props.initialSector);
const sector = computed(() => props.sectors.find((s) => s.slug === current.value) ?? props.sectors[0] ?? null);
const conditions = computed(() => [...new Set((sector.value?.formulas ?? []).map((f) => f.conditions).filter((c): c is string => !!c))]);

function pick(slug: string) {
    current.value = slug;
    const url = new URL(window.location.href);
    url.searchParams.set('secteur', slug);
    window.history.replaceState(window.history.state, '', url.toString());
}
</script>

<template>
    <Head title="Offres et formules">
        <meta name="description" content="Formules par secteur : éléments inclus, options, prix et échéanciers. Simulateur d’estimation et demande de devis." />
    </Head>
    <PublicLayout active="plans">
        <PageHead title="Offres et formules" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Offres' }]" />

        <section class="sec">
            <div class="wrap flex flex-col gap-8">
                <div class="flex flex-col items-center gap-2.5 text-center">
                    <h2 class="h2">Une offre par secteur, des formules à la carte</h2>
                    <p class="max-w-[760px] muted">Chaque formule regroupe des modules de formation et des services. Son prix dépend des modules choisis, du nombre de participants et du format.</p>
                </div>

                <template v-if="sector">
                    <div class="tabs self-center" role="tablist" aria-label="Secteur">
                        <button
                            v-for="s in sectors"
                            :id="`onglet-${s.slug}`"
                            :key="s.slug"
                            type="button"
                            role="tab"
                            :aria-selected="s.slug === sector.slug"
                            aria-controls="panneau-formules"
                            :class="{ on: s.slug === sector.slug }"
                            @click="pick(s.slug)"
                        >
                            {{ s.name }}
                        </button>
                    </div>
                    <div id="panneau-formules" role="tabpanel" :aria-labelledby="`onglet-${sector.slug}`" class="flex flex-col gap-6">
                        <p v-if="sector.description" class="mx-auto max-w-[820px] text-center text-sm muted">{{ sector.description }}</p>
                        <div v-if="sector.formulas.length" class="grid items-stretch gap-[22px] sm:grid-cols-[repeat(auto-fit,minmax(300px,1fr))]">
                            <FormulaCard v-for="f in sector.formulas" :key="f.ulid" :formula="f" />
                        </div>
                        <p v-else class="soft p-6 text-center">Aucune formule publiée pour ce secteur : composez votre estimation ci-dessous ou demandez un devis.</p>
                        <div v-if="conditions.length || sector.discounts.length" class="goldsoft flex flex-col gap-1.5 p-5 text-sm">
                            <b>Modalités</b>
                            <span v-for="d in sector.discounts" :key="d">{{ d }}.</span>
                            <span v-for="c in conditions" :key="c">{{ c }}</span>
                        </div>
                        <Link v-if="sector.url" :href="sector.url" class="self-center text-sm font-medium">Voir la page du secteur « {{ sector.name }} »</Link>
                    </div>
                </template>
                <p v-else class="soft p-6 text-center">Les offres sont en cours de mise à jour. Contactez-nous pour un devis.</p>
            </div>
        </section>

        <section v-if="sector" id="simulateur" class="sec bg-soft">
            <div class="wrap flex flex-wrap gap-10">
                <div class="flex flex-[1_1_420px] flex-col gap-[18px]">
                    <span class="eyebrow">Composer ma formule</span>
                    <h2 class="h2 text-[30px]">Choisissez vos modules, obtenez une estimation</h2>
                    <p class="muted">L’estimation se calcule selon les tarifs définis par PRIME RISE (par participant, par jour ou forfait) et applique les remises automatiques. Le devis définitif suit l’entretien de cadrage.</p>
                    <div class="grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <span class="card flex gap-2.5 p-3.5"><CreditCard class="size-[18px] shrink-0 text-navy" aria-hidden="true" /> Paiement en plusieurs fois</span>
                        <span class="card flex gap-2.5 p-3.5"><Users class="size-[18px] shrink-0 text-navy" aria-hidden="true" /> Tarifs de groupe</span>
                        <span class="card flex gap-2.5 p-3.5"><Phone class="size-[18px] shrink-0 text-navy" aria-hidden="true" /> Orange Money, Moov, virement</span>
                        <span class="card flex gap-2.5 p-3.5"><Monitor class="size-[18px] shrink-0 text-navy" aria-hidden="true" /> En ligne ou sur site</span>
                    </div>
                </div>
                <div class="min-w-0 flex-[1_1_420px]">
                    <PriceSimulator :key="sector.slug" :sector="sector.slug" :formulas="sector.formulas" :items="sector.items" :discounts="sector.discounts" />
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
