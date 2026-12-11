<script setup lang="ts">
import PageHead from '@/components/offres/PageHead.vue';
import { quoteUrl } from '@/components/offres/types';
import { useShared } from '@/composables/useShared';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatFcfa, whatsappLink } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, Check, Clock, FileText, Info, Layers, MapPin, MessageCircle, Users } from 'lucide-vue-next';
import { computed } from 'vue';

/** Fiche d'un service (maquette ServiceDetail, CDC §5.1). */
interface ServiceDetail {
    ulid: string;
    title: string;
    slug: string;
    type_label: string;
    summary: string | null;
    format: string | null;
    deliverable: string | null;
    price_label: string;
    objective: string | null;
    description: string | null;
    contents: string[];
    steps: { title: string; text?: string | null }[];
    audience: string | null;
    faq: { question: string; answer?: string | null }[];
    is_quote: boolean;
    price_display: string;
    base_price: number | null;
    unit_suffix: string;
    sector_names: string[];
    sector_links: { slug: string; name: string; url: string | null }[];
}

const props = defineProps<{ service: ServiceDetail; formulas: { name: string; slug: string }[]; preview: boolean }>();
const { site } = useShared();

const message = computed(() => `Bonjour PRIME RISE ACADEMY, je souhaite des informations sur le service « ${props.service.title} ».`);
const devis = computed(() => quoteUrl({ items: [props.service.slug] }));
const whatsapp = computed(() => whatsappLink(site.value.whatsapp, message.value));
</script>

<template>
    <Head :title="service.title">
        <meta v-if="service.summary" name="description" :content="service.summary" />
    </Head>
    <PublicLayout active="services" :whatsapp-message="message">
        <div v-if="preview" class="bg-gold-50 py-2 text-center text-sm font-medium text-gold-700">Prévisualisation : ce service n’est pas encore publié.</div>
        <PageHead :title="service.title" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Services', href: route('services.index') }, { label: service.title }]" />

        <section class="sec">
            <div class="wrap flex flex-wrap items-start gap-10">
                <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-7">
                    <div class="flex flex-wrap gap-2.5">
                        <Link v-for="s in service.sector_links" :key="s.slug" :href="s.url ?? '#'" class="chip c-gold no-underline">{{ s.name }}</Link>
                        <span class="tag">{{ service.type_label }}</span>
                        <span v-if="service.format" class="tag"><MapPin class="size-3.5" aria-hidden="true" /> {{ service.format }}</span>
                    </div>
                    <p v-if="service.summary" class="text-[19px] font-medium">{{ service.summary }}</p>

                    <div v-if="service.objective" class="flex flex-col gap-2">
                        <h2 class="text-2xl">Objectif</h2>
                        <p class="muted">{{ service.objective }}</p>
                    </div>

                    <div v-if="service.contents.length" class="flex flex-col gap-3.5">
                        <h2 class="text-2xl">Contenus</h2>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <span v-for="c in service.contents" :key="c" class="soft flex items-center gap-3 p-4"><Check class="size-[18px] shrink-0 text-ok" aria-hidden="true" /> {{ c }}</span>
                        </div>
                    </div>

                    <!-- Contenu enrichi : purifié côté serveur (Purify) avant enregistrement. -->
                    <div v-if="service.description" class="prose max-w-none" v-html="service.description" />

                    <div v-if="service.steps.length" class="flex flex-col gap-3.5">
                        <h2 class="text-2xl">Déroulement</h2>
                        <ol class="m-0 flex list-none flex-col gap-3 p-0">
                            <li v-for="(st, i) in service.steps" :key="i" class="card flex gap-4 p-[18px]">
                                <span class="stepdot" :class="i === service.steps.length - 1 ? 'done' : 'on'">
                                    <Check v-if="i === service.steps.length - 1" class="size-4" aria-hidden="true" /><template v-else>{{ i + 1 }}</template>
                                </span>
                                <span><b>{{ st.title }}</b><br /><span v-if="st.text" class="text-sm muted">{{ st.text }}</span></span>
                            </li>
                        </ol>
                    </div>

                    <div v-if="service.faq.length" class="flex flex-col gap-3">
                        <h2 class="text-2xl">Questions fréquentes</h2>
                        <details v-for="(q, i) in service.faq" :key="i" class="card px-[22px] py-[18px]" :open="i === 0">
                            <summary class="cursor-pointer font-semibold">{{ q.question }}</summary>
                            <p v-if="q.answer" class="mt-2 text-sm muted">{{ q.answer }}</p>
                        </details>
                    </div>
                </div>

                <aside class="flex flex-[1_1_320px] flex-col gap-[18px] lg:sticky lg:top-32">
                    <div class="soft flex flex-col gap-3.5 p-[26px]">
                        <template v-if="service.is_quote || service.base_price === null">
                            <span class="text-[13px] muted">Tarif</span>
                            <b class="text-[32px] leading-none text-navy">Sur devis</b>
                            <span class="text-[13px] muted">Le tarif dépend de votre contexte. Devis précis après le cadrage.</span>
                        </template>
                        <template v-else>
                            <span class="text-[13px] muted">{{ service.price_display === 'from' ? 'À partir de' : 'Prix' }}</span>
                            <b class="text-[32px] leading-none text-navy">{{ formatFcfa(service.base_price) }} <span class="text-[15px] muted">HT{{ service.unit_suffix }}</span></b>
                            <span v-if="service.price_display === 'from'" class="text-[13px] muted">Devis précis après le cadrage.</span>
                        </template>
                        <ul class="m-0 flex list-none flex-col p-0 text-sm">
                            <li v-if="service.format" class="flex justify-between gap-3 border-b border-navy-100 py-3"><span class="flex items-center gap-2"><Clock class="size-4" aria-hidden="true" /> Format</span><b class="text-right font-medium">{{ service.format }}</b></li>
                            <li v-if="service.audience" class="flex justify-between gap-3 border-b border-navy-100 py-3"><span class="flex items-center gap-2"><Users class="size-4" aria-hidden="true" /> Public</span><b class="text-right font-medium">{{ service.audience }}</b></li>
                            <li v-if="service.deliverable" class="flex justify-between gap-3 border-b border-navy-100 py-3"><span class="flex items-center gap-2"><FileText class="size-4" aria-hidden="true" /> Livrable</span><b class="text-right font-medium">{{ service.deliverable }}</b></li>
                            <li v-if="formulas.length" class="flex justify-between gap-3 py-3"><span class="flex items-center gap-2"><Layers class="size-4" aria-hidden="true" /> Inclus dans</span><b class="text-right font-medium">{{ formulas.map((f) => f.name).join(', ') }}</b></li>
                        </ul>
                        <a v-if="devis" :href="devis" class="btn btn-gold">Demander un devis <ArrowUpRight class="size-4" aria-hidden="true" /></a>
                        <a :href="whatsapp" target="_blank" rel="noopener" class="btn btn-ghost"><MessageCircle class="size-[18px]" aria-hidden="true" /> Poser une question</a>
                    </div>
                    <div class="goldsoft flex items-start gap-3.5 p-[22px]">
                        <Info class="size-[22px] shrink-0 text-gold-700" aria-hidden="true" />
                        <span class="text-sm"><b>Premier rendez-vous offert.</b> Nous venons à votre rencontre pour comprendre vos besoins.</span>
                    </div>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
