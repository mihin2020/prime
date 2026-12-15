<script setup lang="ts">
import type { SiteInfo } from '@/types';
import PageHero from '@/components/site/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatDate } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { CircleX, ShieldCheck } from 'lucide-vue-next';
import { ref } from 'vue';

/**
 * Vérification publique d'un certificat (maquette VerifCertificat, CRT-05, §20.12) :
 * seuls le nom, l'intitulé, la date, le numéro et le statut sont affichés.
 */
const props = defineProps<{
    state: 'form' | 'valid' | 'revoked' | 'not_found';
    certificate: {
        holder_name: string;
        title: string;
        kind_label: string;
        issued_at: string;
        number: string;
        status: string;
        status_label: string;
        revoked_at: string | null;
    } | null;
    code: string | null;
    error: string | null;
    og: { title: string; description: string };
}>();

const input = ref(props.code ?? '');
const origin = typeof window !== 'undefined' ? window.location.origin : '';

function submit() {
    router.get(route('certificates.verify.form'), { code: input.value.trim() });
}
</script>

<template>
    <PublicLayout>
        <Head :title="og.title">
            <meta head-key="description" name="description" :content="og.description" />
            <meta head-key="robots" name="robots" content="noindex, nofollow" />
            <meta head-key="og:title" property="og:title" :content="og.title" />
            <meta head-key="og:description" property="og:description" :content="og.description" />
            <meta head-key="og:type" property="og:type" content="website" />
            <meta head-key="og:image" property="og:image" :content="origin + ($page.props.site as SiteInfo).logo" />
            <meta head-key="og:locale" property="og:locale" content="fr_FR" />
        </Head>

        <PageHero title="Vérifier un certificat" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Vérification' }]" />

        <section class="sec">
            <div class="wrap flex max-w-[920px] flex-col gap-7">
                <form class="flex flex-wrap gap-2.5" novalidate @submit.prevent="submit">
                    <label for="code" class="lbl w-full">Code de vérification (ou scannez le QR code)</label>
                    <input
                        id="code"
                        v-model="input"
                        class="input pill min-w-0 flex-1 font-semibold tracking-[.06em] uppercase sm:min-w-[240px]"
                        :class="{ 'is-err': error }"
                        autocomplete="off"
                        placeholder="Ex. 7Q4KM-9XD2P"
                        :aria-describedby="error ? 'code-err' : 'code-help'"
                        required
                    />
                    <button class="btn btn-navy" type="submit">Vérifier</button>
                    <span v-if="error" id="code-err" class="err-t w-full">{{ error }}</span>
                    <span v-else id="code-help" class="help w-full">10 caractères imprimés sous le QR code du certificat. Le numéro d’ordre (PRA-CERT-…) seul ne permet pas la vérification.</span>
                </form>

                <div v-if="state === 'valid' && certificate" class="card flex flex-col gap-5 border-2 border-ok p-6 sm:p-8" role="status">
                    <div class="flex items-center gap-4">
                        <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-[#E6F4EC] text-ok"><ShieldCheck class="size-7" aria-hidden="true" /></span>
                        <span>
                            <b class="block text-xl text-ok">{{ certificate.kind_label }} authentique et valide</b>
                            <span class="text-sm muted">Délivré par PRIME RISE ACADEMY</span>
                        </span>
                    </div>
                    <dl class="m-0 grid grid-cols-1 gap-[18px] sm:grid-cols-2">
                        <div><dt class="text-[13px] muted">Titulaire</dt><dd class="m-0 font-semibold">{{ certificate.holder_name }}</dd></div>
                        <div><dt class="text-[13px] muted">Formation</dt><dd class="m-0 font-semibold">{{ certificate.title }}</dd></div>
                        <div><dt class="text-[13px] muted">Date de délivrance</dt><dd class="m-0 font-semibold">{{ formatDate(certificate.issued_at) }}</dd></div>
                        <div><dt class="text-[13px] muted">Numéro</dt><dd class="m-0 font-semibold">{{ certificate.number }}</dd></div>
                    </dl>
                    <p class="m-0 text-xs muted">Aucune autre donnée personnelle n’est affichée sur cette page.</p>
                </div>

                <div v-else-if="state === 'revoked' && certificate" class="card flex flex-col gap-5 border-2 border-[#F5C2BC] bg-[#FFFBFA] p-6 sm:p-8" role="status">
                    <div class="flex items-center gap-4">
                        <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#FDECEA] text-err"><CircleX class="size-6" aria-hidden="true" /></span>
                        <span>
                            <b class="block text-err">{{ certificate.kind_label }} révoqué</b>
                            <span class="text-sm muted">Ce document n’est plus valide<template v-if="certificate.revoked_at"> depuis le {{ formatDate(certificate.revoked_at) }}</template>.</span>
                        </span>
                    </div>
                    <dl class="m-0 grid grid-cols-1 gap-[18px] sm:grid-cols-2">
                        <div><dt class="text-[13px] muted">Titulaire</dt><dd class="m-0 font-semibold">{{ certificate.holder_name }}</dd></div>
                        <div><dt class="text-[13px] muted">Formation</dt><dd class="m-0 font-semibold">{{ certificate.title }}</dd></div>
                        <div><dt class="text-[13px] muted">Date de délivrance</dt><dd class="m-0 font-semibold">{{ formatDate(certificate.issued_at) }}</dd></div>
                        <div><dt class="text-[13px] muted">Numéro</dt><dd class="m-0 font-semibold">{{ certificate.number }}</dd></div>
                    </dl>
                </div>

                <div v-else-if="state === 'not_found'" class="card flex items-center gap-4 border-2 border-[#F5C2BC] bg-[#FFFBFA] p-6" role="status">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-full bg-[#FDECEA] text-err"><CircleX class="size-6" aria-hidden="true" /></span>
                    <span>
                        <b class="block text-err">Certificat introuvable</b>
                        <span class="text-sm muted">Ce code ne correspond à aucun certificat valide. Vérifiez la saisie ou contactez-nous.</span>
                    </span>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
