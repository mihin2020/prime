<script setup lang="ts">
import type { SiteInfo } from '@/types';
import type { CertificateRow } from '@/components/certificats/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Award, Copy, Download, Linkedin, QrCode } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface LearnerCertificate extends CertificateRow {
    download_url: string | null;
    linkedin_url: string | null;
    heading: string;
    awarded_to: string;
    signatory: string | null;
    primary_color: string;
    accent_color: string;
}

/** Mes certificats (maquette ApprenantCertificats) : liste, aperçu, PDF, LinkedIn, lien de vérification. */
const props = defineProps<{ certificates: LearnerCertificate[] }>();

const selectedUlid = ref(props.certificates[0]?.ulid ?? null);
const selected = computed(() => props.certificates.find((c) => c.ulid === selectedUlid.value) ?? null);
const copied = ref(false);

async function copyLink() {
    if (!selected.value) return;
    try {
        await navigator.clipboard.writeText(selected.value.verify_url);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2500);
    } catch {
        window.prompt('Lien de vérification', selected.value.verify_url);
    }
}
</script>

<template>
    <AppLayout space="apprenant" title="Mes certificats" active="certs">
        <div v-if="!certificates.length" class="card flex flex-col items-center gap-3 p-10 text-center">
            <Award class="size-10 text-gold-700" aria-hidden="true" />
            <h2 class="text-lg font-semibold">Aucun certificat pour le moment</h2>
            <p class="m-0 max-w-md text-sm muted">Vos certificats et attestations apparaîtront ici dès que vous aurez achevé une formation ou un programme certifiant.</p>
        </div>

        <div v-else class="flex flex-wrap items-start gap-6">
            <ul class="m-0 flex min-w-0 flex-[1_1_320px] list-none flex-col gap-3.5 p-0" aria-label="Mes certificats">
                <li v-for="c in certificates" :key="c.ulid">
                    <button
                        type="button"
                        class="card flex w-full flex-col gap-2 p-[18px] text-left"
                        :class="{ 'border-2 border-navy': c.ulid === selectedUlid, 'opacity-80': c.status !== 'valid' }"
                        :aria-pressed="c.ulid === selectedUlid"
                        @click="selectedUlid = c.ulid"
                    >
                        <span class="chip self-start" :class="c.status_tone">{{ c.status_label }}</span>
                        <b class="text-[15px]">{{ c.kind === 'attendance' ? 'Attestation : ' : '' }}{{ c.title }}</b>
                        <span class="text-xs muted">{{ c.kind === 'attendance' ? 'Délivrée' : 'Délivré' }} le {{ formatDate(c.issued_at, { dateStyle: 'medium' }) }} · {{ c.number }}</span>
                    </button>
                </li>
            </ul>

            <section v-if="selected" class="flex min-w-0 flex-[3_1_640px] flex-col items-center gap-4" aria-label="Aperçu du certificat">
                <!-- Aperçu fidèle au PDF (le document officiel reste le PDF). -->
                <div class="relative flex aspect-[1.414] w-full flex-col items-center justify-center gap-1.5 overflow-hidden rounded-md bg-[#FBF7EE] p-6 text-center shadow-[0_18px_50px_rgba(6,30,58,.12)] sm:gap-2.5 sm:p-12">
                    <span aria-hidden="true" class="absolute inset-2 rounded border-2 sm:inset-3.5" :style="{ borderColor: selected.accent_color }" />
                    <span aria-hidden="true" class="absolute inset-3.5 rounded-sm border border-[#E9D3A3] sm:inset-[22px]" />
                    <span aria-hidden="true" class="absolute top-0 left-0 size-16 sm:size-[180px]" :style="{ background: selected.primary_color, clipPath: 'polygon(0 0,100% 0,0 100%)' }" />
                    <span aria-hidden="true" class="absolute right-0 bottom-0 size-16 sm:size-[180px]" :style="{ background: selected.primary_color, clipPath: 'polygon(100% 0,100% 100%,0 100%)' }" />
                    <img :src="($page.props.site as SiteInfo).logo" alt="" class="relative h-9 w-auto object-contain sm:h-[72px]" />
                    <span class="relative text-[10px] font-semibold tracking-[.3em] text-gold-700 sm:text-[13px]">{{ selected.heading }}</span>
                    <span class="relative text-xs muted sm:text-sm">{{ selected.awarded_to }}</span>
                    <b class="relative text-xl font-semibold sm:text-[40px]" :style="{ color: selected.primary_color }">{{ selected.holder_name }}</b>
                    <span aria-hidden="true" class="relative h-0.5 w-40 sm:w-80" :style="{ background: selected.accent_color }" />
                    <span class="relative max-w-[520px] text-xs sm:text-sm">
                        <b class="text-sm sm:text-[17px]">{{ selected.title }}</b>
                        <template v-if="selected.hours || selected.score"><br />{{ [selected.hours, selected.score ? `note finale ${selected.score}` : null].filter(Boolean).join(' · ') }}</template>
                    </span>
                    <div class="relative mt-2 hidden w-full max-w-[640px] items-end justify-between text-xs sm:flex">
                        <span class="flex flex-col items-center gap-1"><span class="text-lg italic text-navy">{{ selected.signatory }}</span><span class="w-[150px] border-t border-ink pt-1">Signature</span></span>
                        <span class="flex flex-col items-end gap-1 text-right"><QrCode class="size-11" aria-hidden="true" /><span>N° {{ selected.number }}<br />{{ formatDate(selected.issued_at) }}</span></span>
                    </div>
                    <span v-if="selected.status !== 'valid'" class="absolute inset-x-0 top-1/2 -translate-y-1/2 text-4xl font-bold text-err opacity-20 sm:text-6xl" aria-hidden="true">RÉVOQUÉ</span>
                </div>

                <p v-if="selected.status !== 'valid'" class="m-0 text-sm text-err">Ce document a été révoqué : il n’est plus téléchargeable. Contactez-nous pour toute question.</p>
                <div class="flex flex-wrap justify-center gap-2.5">
                    <a v-if="selected.download_url" :href="selected.download_url" class="btn btn-navy"><Download class="size-4" aria-hidden="true" /> Télécharger le PDF</a>
                    <a v-if="selected.linkedin_url" :href="selected.linkedin_url" class="btn btn-ghost" target="_blank" rel="noopener noreferrer"><Linkedin class="size-4" aria-hidden="true" /> Ajouter à LinkedIn</a>
                    <button type="button" class="btn btn-ghost" @click="copyLink"><Copy class="size-4" aria-hidden="true" /> {{ copied ? 'Lien copié' : 'Copier le lien de vérification' }}</button>
                </div>
                <p class="m-0 text-xs muted">Code de vérification : <b class="text-ink">{{ selected.code }}</b></p>
                <span class="sr-only" aria-live="polite">{{ copied ? 'Lien de vérification copié dans le presse-papiers' : '' }}</span>
            </section>
        </div>
    </AppLayout>
</template>
