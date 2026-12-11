<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { whatsappLink } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { MessageCircle, Phone } from 'lucide-vue-next';
import { openConsentPanel } from './consent';

const { site } = useShared();
const has = (name: string) => route().has(name);
const href = (name: string, fallback = '#') => (has(name) ? route(name) : fallback);
</script>

<template>
    <footer class="bg-navy-900 text-[#c9d5e6] [&_a]:text-[#c9d5e6] [&_a]:no-underline [&_a:hover]:text-white">
        <div class="wrap grid gap-10 pt-[72px] pb-12 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex flex-col gap-4">
                <div class="flex items-center gap-3">
                    <span class="inline-flex rounded-xl bg-white p-1.5"><img src="/images/logo.png" alt="" width="44" height="42" class="h-[42px] w-11 object-contain" /></span>
                    <b class="text-lg text-white">{{ site.name }}</b>
                </div>
                <p class="text-sm leading-[1.7]">{{ site.tagline }} par la formation, l’accompagnement et la transformation.</p>
                <p class="text-sm text-gold italic">{{ site.motto }}</p>
                <div class="flex gap-2.5">
                    <a :href="whatsappLink(site.whatsapp, 'Bonjour PRIME RISE ACADEMY, ')" aria-label="WhatsApp" class="inline-flex size-10 items-center justify-center rounded-full bg-[#0f2e52]"><MessageCircle class="size-[18px]" aria-hidden="true" /></a>
                </div>
            </div>
            <div class="flex flex-col gap-3">
                <b class="mb-1.5 text-[17px] text-white">Domaines</b>
                <Link :href="href('services.index')">Mutualité sociale</Link>
                <Link :href="href('services.index')">Protection sociale et CSU</Link>
                <Link :href="href('services.index')">Comptabilité des mutuelles</Link>
                <Link :href="href('services.index')">Relations humaines</Link>
                <Link :href="href('services.index')">Offre pharmacies et santé</Link>
                <Link :href="href('services.index')">Accompagnement des organisations</Link>
            </div>
            <div class="flex flex-col gap-3">
                <b class="mb-1.5 text-[17px] text-white">Académie</b>
                <Link :href="href('pages.about')">À propos</Link>
                <Link :href="href('programmes.index')">Programmes certifiants</Link>
                <Link :href="href('catalogue.index')">Formations en ligne</Link>
                <Link :href="href('agenda')">Agenda des sessions</Link>
                <Link :href="href('blog.index')">Blog</Link>
                <Link :href="href('faq')">FAQ</Link>
                <Link :href="href('certificates.verify.form')">Vérifier un certificat</Link>
            </div>
            <div class="flex flex-col gap-3.5">
                <b class="text-[17px] text-white">Restez informé</b>
                <p class="text-sm">Dates des prochaines cohortes et conseils pratiques, une fois par mois.</p>
                <slot name="newsletter" />
                <span class="inline-flex items-center gap-2 text-sm"><Phone class="size-4" aria-hidden="true" /> {{ site.phone }}</span>
            </div>
        </div>
        <div class="border-t border-[#16375e]">
            <div class="wrap flex flex-wrap justify-between gap-4 py-5 text-[13px]">
                <span>© {{ new Date().getFullYear() }} {{ site.name }}. Tous droits réservés.</span>
                <span class="flex flex-wrap gap-5">
                    <Link :href="href('pages.legal', '#')">Mentions légales</Link>
                    <Link :href="href('pages.privacy', '#')">Confidentialité</Link>
                    <Link :href="href('pages.terms', '#')">CGV</Link>
                    <Link :href="href('pages.cookies', '#')">Cookies</Link>
                    <button type="button" class="cursor-pointer border-0 bg-transparent p-0 text-[13px] text-[#c9d5e6] hover:text-white" @click="openConsentPanel">Gérer mes cookies</button>
                </span>
            </div>
        </div>
    </footer>
</template>
