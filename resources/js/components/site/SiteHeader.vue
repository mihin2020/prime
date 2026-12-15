<script setup lang="ts">
import LanguageSwitch from '@/components/ui/LanguageSwitch.vue';
import BrandLogo from '@/components/ui/BrandLogo.vue';
import { useShared } from '@/composables/useShared';
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, Mail, Menu, Phone, Search, ShoppingCart, X } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{ active?: string }>();
const { site, user, page } = useShared();
const open = ref(false);

/** Liens de la navigation principale (maquette SiteHeader). Un lien vers une route absente est ignoré. */
const defaultLinks = [
    { key: 'home', label: 'Accueil', route: 'home' },
    { key: 'about', label: 'À propos', route: 'pages.about' },
    { key: 'services', label: 'Services', route: 'services.index' },
    { key: 'courses', label: 'Formations', route: 'catalogue.index' },
    { key: 'certificates', label: 'Certificats', route: 'programmes.index' },
    { key: 'plans', label: 'Offres', route: 'offres.index' },
    { key: 'agenda', label: 'Agenda', route: 'agenda' },
    { key: 'blog', label: 'Blog', route: 'blog.index' },
    { key: 'contact', label: 'Contact', route: 'contact' },
]
    .filter((l) => route().has(l.route))
    .map((l) => ({ key: l.key, label: l.label, href: route(l.route), external: false }));

const path = (url: string) => new URL(url, 'http://local').pathname;

/** Menu principal modifiable dans l'administration (module Constructeur) : prioritaire s'il n'est pas vide. */
const customMenu = (page.props.menus as { main?: { label: string; url: string; external: boolean }[] } | undefined)?.main ?? [];
const links = customMenu.length
    ? customMenu.map((m, i) => ({ key: defaultLinks.find((d) => path(d.href) === path(m.url))?.key ?? `m${i}`, label: m.label, href: m.url, external: m.external }))
    : defaultLinks;

const spaceHref = () => (user.value ? route(user.value.home) : route('login'));
</script>

<template>
    <header class="sticky top-0 z-40 border-b border-line bg-white">
        <a href="#contenu" class="sr-only-focusable absolute top-2 left-2 z-50 rounded bg-white px-3 py-2">Aller au contenu</a>
        <div class="bg-navy-900 text-[12px] text-navy-100">
            <div class="wrap flex min-h-[42px] flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-5">
                    <a :href="`mailto:${site.email}`" class="hidden items-center gap-2 sm:inline-flex text-navy-100 no-underline hover:text-white"><Mail class="size-[15px]" aria-hidden="true" /> {{ site.email }}</a>
                    <a :href="`tel:${site.phone.replace(/\s/g, '')}`" class="hidden items-center gap-2 sm:inline-flex text-navy-100 no-underline hover:text-white"><Phone class="size-[15px]" aria-hidden="true" /> {{ site.phone }}</a>
                </div>
                <div class="flex items-center gap-4">
                    <LanguageSwitch dark />
                    <a :href="spaceHref()" class="font-medium text-gold-100 no-underline hover:text-white">Mon espace</a>
                </div>
            </div>
        </div>
        <div class="wrap flex min-h-[82px] items-center gap-7">
            <Link :href="route('home')" class="flex items-center gap-2.5 no-underline">
                <BrandLogo size="lg" />
            </Link>
            <nav aria-label="Navigation principale" class="hidden flex-1 flex-wrap gap-6 lg:flex">
                <Link v-for="l in links" :key="l.key" :href="l.href" class="nv-link" :class="{ on: props.active === l.key }" :aria-current="props.active === l.key ? 'page' : undefined">
                    {{ l.label }}
                </Link>
            </nav>
            <div class="ml-auto flex items-center gap-2.5">
                <Link v-if="route().has('catalogue.index')" :href="route('catalogue.index')" class="icon-btn hidden sm:inline-flex" aria-label="Rechercher une formation"><Search class="size-[18px]" aria-hidden="true" /></Link>
                <Link v-if="route().has('cart.index')" :href="route('cart.index')" class="icon-btn relative" :aria-label="`Panier, ${page.props.cartCount} article(s)`">
                    <ShoppingCart class="size-[18px]" aria-hidden="true" />
                    <span v-if="page.props.cartCount" class="absolute -top-1 -right-1 flex size-[19px] items-center justify-center rounded-full bg-gold text-[11px] font-bold text-navy-900">{{ page.props.cartCount }}</span>
                </Link>
                <Link v-if="route().has('programmes.index')" :href="route('programmes.index')" class="btn btn-gold hidden sm:inline-flex">S’inscrire <ArrowUpRight class="size-4" aria-hidden="true" /></Link>
                <button type="button" class="icon-btn lg:hidden" :aria-expanded="open" aria-controls="menu-mobile" aria-label="Ouvrir le menu" @click="open = true"><Menu class="size-5" aria-hidden="true" /></button>
            </div>
        </div>

        <!-- Menu mobile plein écran (SV-COM-03) -->
        <div v-if="open" id="menu-mobile" class="fixed inset-0 z-50 flex flex-col bg-white p-6 lg:hidden" role="dialog" aria-modal="true" aria-label="Menu">
            <div class="flex items-center justify-between">
                <BrandLogo />
                <button type="button" class="icon-btn" aria-label="Fermer le menu" @click="open = false"><X class="size-5" aria-hidden="true" /></button>
            </div>
            <nav class="mt-8 flex flex-col gap-4 text-lg" aria-label="Navigation mobile">
                <Link v-for="l in links" :key="l.key" :href="l.href" class="font-medium text-ink no-underline" @click="open = false">{{ l.label }}</Link>
                <a :href="spaceHref()" class="btn btn-navy mt-4">Mon espace</a>
            </nav>
        </div>
    </header>
</template>
