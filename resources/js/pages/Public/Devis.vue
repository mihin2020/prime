<script setup lang="ts">
import HoneypotField from '@/components/site/HoneypotField.vue';
import PageHero from '@/components/site/PageHero.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import { routeOr } from '@/components/site/types';
import { useShared } from '@/composables/useShared';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { whatsappLink } from '@/lib/format';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, CalendarCheck, FileText, MessageCircle, Phone, Wallet } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

/**
 * Demande de devis en 4 étapes (CRM-01, maquette Devis) : organisation, besoins,
 * coordonnées, créneau d'entretien de cadrage offert. Préremplie par la query
 * ?formula=…&items[]=…&participants=N envoyée par le module Offres.
 */
interface Option { value: string; label: string }
interface Slot { date: string; label: string; times: string[] }
const props = defineProps<{
    prefill: { formula_slug: string | null; formula_name: string | null; items: string[]; participants: number | null; needs: string[] };
    organizationTypes: Option[];
    needs: Option[];
    roles: string[];
    slots: Slot[];
    steps: Record<string, string[]>;
}>();

const { site } = useShared();
const page = usePage();
const labels = ['Organisation', 'Besoins', 'Coordonnées', 'Rendez-vous'];
const step = ref(1);
const day = ref(props.slots[0]?.date ?? '');
const time = ref('');
const localError = ref('');

const form = useForm({
    organization_name: '',
    organization_type: props.organizationTypes[0]?.value ?? '',
    location: 'Burkina Faso, Ouagadougou',
    participants: props.prefill.participants ?? ('' as number | ''),
    sites: 1,
    needs: [...props.prefill.needs] as string[],
    formula_slug: props.prefill.formula_slug ?? '',
    items: [...props.prefill.items],
    objectives: '',
    calendar_constraints: '',
    contact_name: '',
    contact_role: props.roles[0] ?? '',
    contact_phone: '+226 ',
    contact_email: '',
    meeting_mode: 'online',
    meeting_at: '',
    consent: true,
    website: '',
    _t: String(page.props.formGuard ?? ''),
});

const daySlots = computed(() => props.slots.find((s) => s.date === day.value)?.times ?? []);

/** Contrôle minimal avant de passer à l'étape suivante (le serveur revalide tout). */
function stepError(n: number): string {
    if (n === 1 && (!form.organization_name.trim() || !form.location.trim() || !form.participants)) return 'Renseignez le nom, le lieu et le nombre de personnes à former.';
    if (n === 2 && form.needs.length === 0) return 'Cochez au moins un besoin.';
    if (n === 3 && (!form.contact_name.trim() || form.contact_phone.replace(/\D/g, '').length < 8 || !/.+@.+\..+/.test(form.contact_email))) return 'Renseignez votre nom, un numéro WhatsApp et une adresse e-mail valides.';
    if (n === 4 && !time.value) return 'Choisissez un créneau pour l’entretien de cadrage.';
    return '';
}

async function go(n: number) {
    step.value = n;
    localError.value = '';
    await nextTick();
    document.getElementById(`devis-step-${n}`)?.focus();
}

function next() {
    localError.value = stepError(step.value);
    if (localError.value) return;
    if (step.value < 4) return go(step.value + 1);
    form.meeting_at = `${day.value} ${time.value}`;
    form.post(route('devis.store'), {
        onError: (errors) => {
            const first = Object.entries(props.steps).find(([, fields]) => fields.some((f) => Object.keys(errors).some((k) => k === f || k.startsWith(`${f}.`))));
            if (first) go(Number(first[0]));
            if (errors.form) localError.value = errors.form;
        },
        onFinish: () => (form._t = String(page.props.formGuard ?? '')),
    });
}
const err = (k: keyof typeof form.errors | string) => (form.errors as Record<string, string>)[k];
</script>

<template>
    <SeoHead title="Demander un devis" description="Demande de devis en 4 étapes : organisation, besoins, coordonnées et entretien de cadrage offert." />
    <PublicLayout whatsapp-message="Bonjour PRIME RISE ACADEMY, je souhaite un devis.">
        <PageHero title="Demander un devis" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Devis' }]" />

        <section class="sec">
            <div class="wrap flex flex-wrap items-start gap-10">
                <form class="card relative flex min-w-0 flex-[999_1_620px] flex-col gap-[26px] p-6 md:p-9" novalidate @submit.prevent="next">
                    <HoneypotField v-model="form.website" />
                    <ol aria-label="Étapes" class="grid grid-cols-4 gap-2.5">
                        <li v-for="(l, i) in labels" :key="l" class="flex flex-col gap-2" :aria-current="step === i + 1 ? 'step' : undefined">
                            <span class="bar !h-1.5"><span :style="{ width: step > i ? '100%' : '0%' }" class="transition-all" /></span>
                            <span class="text-[13px]" :class="step === i + 1 ? 'font-semibold' : ''"><span class="hidden sm:inline">{{ i + 1 }}. {{ l }}</span><span class="sm:hidden">{{ i + 1 }}</span></span>
                        </li>
                    </ol>

                    <p v-if="localError || err('form')" class="rounded-xl bg-err-bg px-4 py-3 text-sm text-err" role="alert">{{ localError || err('form') }}</p>

                    <!-- Étape 1 : organisation -->
                    <div v-show="step === 1" class="flex flex-col gap-4">
                        <h2 :id="`devis-step-1`" tabindex="-1" class="text-[26px] font-bold outline-none">Votre organisation</h2>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="field"><label for="o1">Nom de l’organisation *</label><input id="o1" v-model="form.organization_name" class="input" :class="{ 'is-err': err('organization_name') }" placeholder="Ex. Mutuelle sociale Wend-Panga" /><span class="err-t">{{ err('organization_name') }}</span></div>
                            <div class="field"><label for="o0">Type d’organisation *</label><select id="o0" v-model="form.organization_type" class="select"><option v-for="o in organizationTypes" :key="o.value" :value="o.value">{{ o.label }}</option></select><span class="err-t">{{ err('organization_type') }}</span></div>
                            <div class="field"><label for="o2">Pays et ville *</label><input id="o2" v-model="form.location" class="input" :class="{ 'is-err': err('location') }" /><span class="err-t">{{ err('location') }}</span></div>
                            <div class="field"><label for="o4">Nombre de personnes à former *</label><input id="o4" v-model.number="form.participants" class="input" :class="{ 'is-err': err('participants') }" type="number" min="1" placeholder="Ex. 9" /><span class="err-t">{{ err('participants') }}</span></div>
                            <div class="field"><label for="o5">Sites ou structures concernés</label><input id="o5" v-model.number="form.sites" class="input" type="number" min="1" /><span class="help">Tarifs de groupe selon l’offre choisie.</span><span class="err-t">{{ err('sites') }}</span></div>
                        </div>
                    </div>

                    <!-- Étape 2 : besoins -->
                    <div v-show="step === 2" class="flex flex-col gap-4">
                        <h2 :id="`devis-step-2`" tabindex="-1" class="text-[26px] font-bold outline-none">Vos besoins</h2>
                        <div v-if="prefill.formula_slug || prefill.items.length" class="goldsoft p-4 text-sm">
                            <b>Sélection reçue de l’offre :</b>
                            <span v-if="prefill.formula_slug"> formule « {{ prefill.formula_name ?? prefill.formula_slug }} »</span>
                            <span v-if="prefill.items.length"> · {{ prefill.items.length }} module{{ prefill.items.length > 1 ? 's' : '' }} choisi{{ prefill.items.length > 1 ? 's' : '' }} ({{ prefill.items.join(', ') }})</span>
                        </div>
                        <fieldset class="m-0 flex flex-col gap-2.5 border-0 p-0">
                            <legend class="lbl mb-2.5">Ce qui vous intéresse *</legend>
                            <div class="grid gap-2.5 sm:grid-cols-2">
                                <label v-for="n in needs" :key="n.value" class="flex cursor-pointer items-center gap-2.5 rounded-[14px] border p-3.5 text-sm" :class="form.needs.includes(n.value) ? 'border-2 border-navy bg-navy-50' : 'border-line'">
                                    <input v-model="form.needs" type="checkbox" :value="n.value" class="size-[18px] accent-navy" /> {{ n.label }}
                                </label>
                            </div>
                            <span class="err-t">{{ err('needs') }}</span>
                        </fieldset>
                        <div class="field"><label for="b1">Objectifs prioritaires</label><textarea id="b1" v-model="form.objectives" class="textarea" placeholder="Ex. faire agréer notre mutuelle, fiabiliser la comptabilité, former nos agents…" /><span class="err-t">{{ err('objectives') }}</span></div>
                        <div class="field"><label for="b2">Contraintes de calendrier</label><input id="b2" v-model="form.calendar_constraints" class="input" placeholder="Ex. formation après 18 h, période de clôture des comptes" /><span class="err-t">{{ err('calendar_constraints') }}</span></div>
                    </div>

                    <!-- Étape 3 : coordonnées -->
                    <div v-show="step === 3" class="flex flex-col gap-4">
                        <h2 :id="`devis-step-3`" tabindex="-1" class="text-[26px] font-bold outline-none">Vos coordonnées</h2>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="field"><label for="p1">Nom et prénom *</label><input id="p1" v-model="form.contact_name" class="input" :class="{ 'is-err': err('contact_name') }" autocomplete="name" /><span class="err-t">{{ err('contact_name') }}</span></div>
                            <div class="field"><label for="p2">Fonction *</label><select id="p2" v-model="form.contact_role" class="select"><option v-for="r in roles" :key="r" :value="r">{{ r }}</option></select><span class="err-t">{{ err('contact_role') }}</span></div>
                            <div class="field"><label for="p3">Téléphone WhatsApp *</label><input id="p3" v-model="form.contact_phone" class="input" :class="{ 'is-err': err('contact_phone') }" type="tel" autocomplete="tel" /><span class="err-t">{{ err('contact_phone') }}</span></div>
                            <div class="field"><label for="p4">E-mail *</label><input id="p4" v-model="form.contact_email" class="input" :class="{ 'is-err': err('contact_email') }" type="email" autocomplete="email" /><span class="err-t">{{ err('contact_email') }}</span></div>
                        </div>
                    </div>

                    <!-- Étape 4 : créneau -->
                    <div v-show="step === 4" class="flex flex-col gap-4">
                        <h2 :id="`devis-step-4`" tabindex="-1" class="text-[26px] font-bold outline-none">Entretien de cadrage offert</h2>
                        <p class="muted">Choisissez un créneau (heure de Ouagadougou, GMT) : en ligne, ou dans vos locaux à Ouagadougou (environ 45 min). Notre équipe vous confirme le rendez-vous.</p>
                        <fieldset class="m-0 flex flex-wrap gap-2.5 border-0 p-0">
                            <legend class="sr-only">Modalité</legend>
                            <label class="check rounded-full border px-4 py-2" :class="form.meeting_mode === 'online' ? 'border-navy text-navy' : 'border-line'"><input v-model="form.meeting_mode" type="radio" value="online" /> En ligne</label>
                            <label class="check rounded-full border px-4 py-2" :class="form.meeting_mode === 'onsite' ? 'border-navy text-navy' : 'border-line'"><input v-model="form.meeting_mode" type="radio" value="onsite" /> Dans nos locaux</label>
                        </fieldset>
                        <fieldset class="m-0 flex flex-wrap gap-2.5 border-0 p-0">
                            <legend class="lbl mb-2">Jour</legend>
                            <button v-for="s in slots" :key="s.date" type="button" class="tag cursor-pointer" :class="{ '!border-navy !text-navy font-semibold': day === s.date }" :aria-pressed="day === s.date" @click="(day = s.date), (time = '')">{{ s.label }}</button>
                        </fieldset>
                        <fieldset class="m-0 border-0 p-0">
                            <legend class="lbl mb-2">Heure</legend>
                            <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-5">
                                <button v-for="t in daySlots" :key="t" type="button" class="min-h-11 cursor-pointer rounded-xl border text-sm font-medium" :class="time === t ? 'border-navy bg-navy text-white' : 'border-line bg-white'" :aria-pressed="time === t" @click="time = t">{{ t.replace(':', ' h ') }}</button>
                            </div>
                        </fieldset>
                        <span class="err-t">{{ err('meeting_at') }}</span>
                        <label class="check text-[13px]"><input v-model="form.consent" type="checkbox" /> J’accepte d’être recontacté(e) par WhatsApp et par e-mail pour traiter ma demande (<Link :href="routeOr('pages.privacy')">confidentialité</Link>).</label>
                        <span class="err-t">{{ err('consent') }}</span>
                    </div>

                    <div class="flex justify-between gap-3 border-t border-line pt-5">
                        <button type="button" class="btn btn-ghost" :disabled="step === 1" @click="go(step - 1)"><ArrowLeft class="size-4" aria-hidden="true" /> Retour</button>
                        <button type="submit" class="btn btn-navy" :disabled="form.processing">{{ step === 4 ? 'Envoyer ma demande' : 'Continuer' }} <ArrowRight class="size-4" aria-hidden="true" /></button>
                    </div>
                </form>

                <aside class="flex flex-[1_1_320px] flex-col gap-4">
                    <div class="goldsoft flex flex-col gap-3 p-6">
                        <b class="text-[17px]">Ce qui se passe ensuite</b>
                        <span class="flex gap-2.5 text-sm"><CalendarCheck class="size-5 flex-none text-gold-700" aria-hidden="true" /> Entretien de cadrage, en ligne ou sur place</span>
                        <span class="flex gap-2.5 text-sm"><FileText class="size-5 flex-none text-gold-700" aria-hidden="true" /> Devis personnalisé sous 72 h</span>
                        <span class="flex gap-2.5 text-sm"><Wallet class="size-5 flex-none text-gold-700" aria-hidden="true" /> Acceptation en ligne, paiement 50/50</span>
                    </div>
                    <div class="soft flex flex-col gap-2.5 p-6">
                        <b>Une question ?</b>
                        <a :href="`tel:${site.phone.replace(/\s/g, '')}`" class="btn btn-ghost btn-sm"><Phone class="size-4" aria-hidden="true" /> {{ site.phone }}</a>
                        <a :href="whatsappLink(site.whatsapp, 'Bonjour PRIME RISE ACADEMY, j’ai une question sur un devis.')" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><MessageCircle class="size-4" aria-hidden="true" /> WhatsApp</a>
                    </div>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
