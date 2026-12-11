<script setup lang="ts">
import HoneypotField from '@/components/site/HoneypotField.vue';
import PageHero from '@/components/site/PageHero.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import { routeOr } from '@/components/site/types';
import { useShared } from '@/composables/useShared';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { whatsappLink } from '@/lib/format';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { Clock, ExternalLink, Mail, MapPin, MessageCircle, Send } from 'lucide-vue-next';

/** Page Contact (CDC §5.1, maquette Contact) : coordonnées, horaires, formulaire, carte. */
const props = defineProps<{ subjects: string[] }>();
const { site } = useShared();
const page = usePage();
const form = useForm({ name: '', email: '', phone: '', subject: props.subjects[0], message: '', consent: false, website: '', _t: String(page.props.formGuard ?? '') });
const formError = computed(() => (form.errors as Record<string, string>).form);
const mapUrl = 'https://www.openstreetmap.org/search?query=Ouagadougou%2C%20Burkina%20Faso';

function submit() {
    form.post(route('contact.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('name', 'email', 'phone', 'message', 'consent'),
        onFinish: () => (form._t = String(page.props.formGuard ?? '')),
    });
}
</script>

<template>
    <SeoHead title="Contact" description="Contactez PRIME RISE ACADEMY par WhatsApp, téléphone, e-mail ou formulaire. Ouagadougou, Burkina Faso." />
    <PublicLayout active="contact">
        <PageHero title="Contactez-nous" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Contact' }]" />

        <section class="sec">
            <ul class="wrap grid grid-cols-[repeat(auto-fit,minmax(min(100%,250px),1fr))] gap-[22px]">
                <li class="soft flex flex-col items-center gap-2.5 p-[30px] text-center">
                    <span class="flex size-[60px] items-center justify-center rounded-full bg-navy text-white"><MessageCircle class="size-6" aria-hidden="true" /></span>
                    <b class="text-lg">WhatsApp et téléphone</b>
                    <a :href="whatsappLink(site.whatsapp, 'Bonjour PRIME RISE ACADEMY, ')" target="_blank" rel="noopener" class="muted">{{ site.phone }}</a>
                </li>
                <li class="soft flex flex-col items-center gap-2.5 p-[30px] text-center">
                    <span class="flex size-[60px] items-center justify-center rounded-full bg-navy text-white"><Mail class="size-6" aria-hidden="true" /></span>
                    <b class="text-lg">E-mail</b>
                    <a :href="`mailto:${site.email}`" class="break-all muted">{{ site.email }}</a>
                </li>
                <li class="soft flex flex-col items-center gap-2.5 p-[30px] text-center">
                    <span class="flex size-[60px] items-center justify-center rounded-full bg-navy text-white"><Clock class="size-6" aria-hidden="true" /></span>
                    <b class="text-lg">Horaires</b>
                    <span class="muted">Lun – ven, 8 h – 18 h<br />Samedi, 9 h – 13 h (GMT)</span>
                </li>
                <li class="soft flex flex-col items-center gap-2.5 p-[30px] text-center">
                    <span class="flex size-[60px] items-center justify-center rounded-full bg-navy text-white"><MapPin class="size-6" aria-hidden="true" /></span>
                    <b class="text-lg">Où nous trouver</b>
                    <span class="muted">{{ site.cities.join(' · ') }}<br />et en ligne</span>
                </li>
            </ul>
        </section>

        <section class="bg-soft">
            <div class="flex flex-wrap">
                <div class="flex min-w-0 flex-[1_1_560px] flex-col gap-[22px] px-6 py-14 md:py-[88px] md:pr-14 md:pl-[max(24px,calc((100vw-1200px)/2+24px))]">
                    <h2 class="h2">Écrivez-nous</h2>
                    <p class="muted">Réponse sous 24 h ouvrées. Pour une demande de formation, préférez le <Link :href="routeOr('devis')">formulaire de devis</Link>.</p>
                    <form class="relative grid gap-4 sm:grid-cols-2" novalidate @submit.prevent="submit">
                        <HoneypotField v-model="form.website" />
                        <p v-if="formError" class="err-t sm:col-span-2" role="alert">{{ formError }}</p>
                        <div class="field">
                            <label for="c-name">Nom complet *</label>
                            <input id="c-name" v-model="form.name" class="input pill" :class="{ 'is-err': form.errors.name }" autocomplete="name" required :aria-invalid="!!form.errors.name" aria-describedby="c-name-err" placeholder="Votre nom" />
                            <span id="c-name-err" class="err-t">{{ form.errors.name }}</span>
                        </div>
                        <div class="field">
                            <label for="c-email">E-mail *</label>
                            <input id="c-email" v-model="form.email" type="email" class="input pill" :class="{ 'is-err': form.errors.email }" autocomplete="email" required :aria-invalid="!!form.errors.email" aria-describedby="c-email-err" placeholder="vous@exemple.bf" />
                            <span id="c-email-err" class="err-t">{{ form.errors.email }}</span>
                        </div>
                        <div class="field">
                            <label for="c-phone">Téléphone WhatsApp</label>
                            <input id="c-phone" v-model="form.phone" type="tel" class="input pill" :class="{ 'is-err': form.errors.phone }" autocomplete="tel" aria-describedby="c-phone-err" placeholder="+226 …" />
                            <span id="c-phone-err" class="err-t">{{ form.errors.phone }}</span>
                        </div>
                        <div class="field">
                            <label for="c-subject">Objet *</label>
                            <select id="c-subject" v-model="form.subject" class="select rounded-full">
                                <option v-for="s in subjects" :key="s" :value="s">{{ s }}</option>
                            </select>
                        </div>
                        <div class="field sm:col-span-2">
                            <label for="c-message">Message *</label>
                            <textarea id="c-message" v-model="form.message" class="textarea rounded-[20px]" :class="{ 'is-err': form.errors.message }" required :aria-invalid="!!form.errors.message" aria-describedby="c-message-err" placeholder="Votre message…" />
                            <span id="c-message-err" class="err-t">{{ form.errors.message }}</span>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="check text-[13px]">
                                <input v-model="form.consent" type="checkbox" :aria-invalid="!!form.errors.consent" />
                                <span>J’accepte que mes données soient utilisées pour traiter ma demande (<Link :href="routeOr('pages.privacy')">politique de confidentialité</Link>).</span>
                            </label>
                            <span class="err-t">{{ form.errors.consent }}</span>
                        </div>
                        <button type="submit" class="btn btn-navy justify-self-start" :disabled="form.processing">Envoyer le message <Send class="size-4" aria-hidden="true" /></button>
                    </form>
                </div>
                <div class="relative flex min-h-[360px] flex-[1_1_480px] flex-col items-center justify-center gap-4 bg-linear-to-br from-navy-100 to-[#c8d7ea] p-8 text-center text-navy md:min-h-[640px]">
                    <MapPin class="size-12" aria-hidden="true" />
                    <b class="text-lg">Ouagadougou · Bobo-Dioulasso</b>
                    <p class="max-w-xs text-sm">Interventions dans vos locaux partout au Burkina Faso et en Afrique de l’Ouest, ou en ligne.</p>
                    <a :href="mapUrl" target="_blank" rel="noopener" class="btn btn-navy">Voir sur la carte <ExternalLink class="size-4" aria-hidden="true" /><span class="sr-only">(OpenStreetMap, nouvel onglet)</span></a>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
