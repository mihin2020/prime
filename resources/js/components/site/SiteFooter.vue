<script setup lang="ts">
import BrandLogo from '@/components/ui/BrandLogo.vue';
import { useShared } from '@/composables/useShared';
import { whatsappLink } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { Facebook, Instagram, Linkedin, MessageCircle, Phone, Youtube } from 'lucide-vue-next';
import type { Component } from 'vue';
import { openConsentPanel } from './consent';

const { site, page } = useShared();
/** Menu « Pied de page » modifiable dans l'administration : remplace les deux colonnes de liens s'il n'est pas vide. */
const custom = (page.props.menus as { footer?: { label: string; url: string; external: boolean }[] } | undefined)?.footer ?? [];
const SOCIALS: Record<string, { label: string; icon: Component }> = {
    facebook: { label: 'Facebook', icon: Facebook },
    linkedin: { label: 'LinkedIn', icon: Linkedin },
    youtube: { label: 'YouTube', icon: Youtube },
    instagram: { label: 'Instagram', icon: Instagram },
};
const has = (name: string) => route().has(name);
const href = (name: string, fallback = '#') => (has(name) ? route(name) : fallback);
</script>

<template>
    <footer class="bg-navy-900 text-[#c9d5e6] [&_a]:text-[#c9d5e6] [&_a]:no-underline [&_a:hover]:text-white">
        <div class="wrap grid gap-10 pt-[72px] pb-12 sm:grid-cols-2 lg:grid-cols-4">
            <div class="flex flex-col gap-4">
                <BrandLogo light />
                <p class="max-w-[260px] text-sm leading-[1.7]">{{ site.motto }}</p>
                <div class="flex gap-2.5">
                    <a :href="whatsappLink(site.whatsapp, 'Bonjour PRIME RISE ACADEMY, ')" aria-label="WhatsApp" class="inline-flex size-10 items-center justify-center rounded-full bg-[#0f2e52]"><MessageCircle class="size-[18px]" aria-hidden="true" /></a>
                    <a v-for="(url, name) in site.socials" :key="name" :href="url" target="_blank" rel="noopener" :aria-label="SOCIALS[name]?.label" class="inline-flex size-10 items-center justify-center rounded-full bg-[#0f2e52]"><component :is="SOCIALS[name]?.icon" class="size-[18px]" aria-hidden="true" /></a>
                </div>
            </div>
            <div v-if="custom.length" class="flex flex-col gap-3 lg:col-span-2">
                <b class="mb-1.5 text-[16px] text-white">Navigation</b>
                <div class="grid gap-x-8 gap-y-3 sm:grid-cols-2">
                    <template v-for="(m, i) in custom" :key="i">
                        <a v-if="m.external" :href="m.url" target="_blank" rel="noopener">{{ m.label }}</a>
                        <Link v-else :href="m.url">{{ m.label }}</Link>
                    </template>
                </div>
            </div>
            <template v-else>
            <div class="flex flex-col gap-3">
                <b class="mb-1.5 text-[16px] text-white">Académie</b>
                <Link :href="href('pages.about')">À propos</Link>
                <Link :href="href('programmes.index')">Certificats</Link>
                <Link :href="href('catalogue.index')">Formations</Link>
                <Link :href="href('services.index')">Services</Link>
                <Link :href="href('blog.index')">Blog</Link>
            </div>
            <div class="flex flex-col gap-3">
                <b class="mb-1.5 text-[16px] text-white">Aide</b>
                <Link :href="href('faq')">FAQ</Link>
                <Link :href="href('agenda')">Agenda</Link>
                <Link :href="href('contact')">Contact</Link>
                <Link :href="href('certificates.verify.form')">Vérifier un certificat</Link>
            </div>
            </template>
            <div class="flex flex-col gap-3.5">
                <b class="text-[16px] text-white">Restez informé</b>
                <p class="text-sm">Les prochaines cohortes, une fois par mois.</p>
                <slot name="newsletter" />
                <span class="inline-flex items-center gap-2 text-sm"><Phone class="size-4" aria-hidden="true" /> {{ site.phone }}</span>
            </div>
        </div>
        <div class="border-t border-[#16375e]">
            <div class="wrap flex flex-wrap justify-between gap-4 py-5 text-[12px]">
                <span>© {{ new Date().getFullYear() }} {{ site.name }}. Tous droits réservés.</span>
                <span class="flex flex-wrap gap-5">
                    <Link :href="href('pages.legal', '#')">Mentions légales</Link>
                    <Link :href="href('pages.privacy', '#')">Confidentialité</Link>
                    <Link :href="href('pages.terms', '#')">CGV</Link>
                    <Link :href="href('pages.cookies', '#')">Cookies</Link>
                    <button type="button" class="cursor-pointer border-0 bg-transparent p-0 text-[12px] text-[#c9d5e6] hover:text-white" @click="openConsentPanel">Gérer mes cookies</button>
                </span>
            </div>
        </div>
    </footer>
</template>
