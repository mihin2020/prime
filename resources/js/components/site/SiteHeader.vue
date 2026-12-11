<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { Link } from '@inertiajs/vue3';
import { ArrowUpRight, ChevronDown, Mail, MapPin, Menu, Phone, Search, ShoppingCart, X } from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps<{ active?: string }>();
const { site, user, page } = useShared();
const open = ref(false);

/** Liens de la navigation principale (maquette SiteHeader). Un lien vers une route absente est ignoré. */
const links = [
    { key: 'home', label: 'Accueil', route: 'home' },
    { key: 'about', label: 'À propos', route: 'pages.about' },
    { key: 'services', label: 'Services', route: 'services.index' },
    { key: 'courses', label: 'Formations', route: 'catalogue.index' },
    { key: 'certificates', label: 'Certificats', route: 'programmes.index' },
    { key: 'plans', label: 'Offres', route: 'offres.index' },
    { key: 'agenda', label: 'Agenda', route: 'agenda' },
    { key: 'blog', label: 'Blog', route: 'blog.index' },
    { key: 'contact', label: 'Contact', route: 'contact' },
].filter((l) => route().has(l.route));

const spaceHref = () => (user.value ? route(user.value.home) : route('login'));
</script>

<template>
    <header class="sticky top-0 z-40 border-b border-line bg-white">
        <a href="#contenu" class="sr-only-focusable absolute top-2 left-2 z-50 rounded bg-white px-3 py-2">Aller au contenu</a>
        <div class="bg-navy-900 text-[12px] text-navy-100">
            <div class="wrap flex min-h-[42px] flex-wrap items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-5">
                    <a :href="`mailto:${site.email}`" class="inline-flex items-center gap-2 text-navy-100 no-underline hover:text-white"><Mail class="size-[15px]" aria-hidden="true" /> {{ site.email }}</a>
                    <a :href="`tel:${site.phone.replace(/\s/g, '')}`" class="inline-flex items-center gap-2 text-navy-100 no-underline hover:text-white"><Phone class="size-[15px]" aria-hidden="true" /> {{ site.phone }}</a>
                    <span class="hidden items-center gap-2 md:inline-flex"><MapPin class="size-[15px]" aria-hidden="true" /> {{ site.cities.join(' · ') }} · en ligne</span>
                </div>
                <div class="flex items-center gap-4">
                    <span class="inline-flex items-center gap-1 font-medium">Français <ChevronDown class="size-3.5" aria-hidden="true" /></span>
                    <span>FCFA</span>
                    <a :href="spaceHref()" class="font-medium text-gold-100 no-underline hover:text-white">Mon espace</a>
                </div>
            </div>
        </div>
        <div class="wrap flex min-h-[82px] items-center gap-7">
            <Link :href="route('home')" class="flex items-center gap-2.5 no-underline">
                <img src="/images/logo.png" alt="" width="52" height="49" class="h-[49px] w-[52px] object-contain" />
                <span class="flex flex-col leading-[1.1]">
                    <b class="text-[17px] tracking-[.02em] text-navy">PRIME RISE</b>
                    <span class="text-[11px] font-semibold tracking-[.32em] text-gold-700">ACADEMY</span>
                </span>
            </Link>
            <nav aria-label="Navigation principale" class="hidden flex-1 flex-wrap gap-6 lg:flex">
                <Link v-for="l in links" :key="l.key" :href="route(l.route)" class="nv-link" :class="{ on: props.active === l.key }" :aria-current="props.active === l.key ? 'page' : undefined">
                    {{ l.label }}
                </Link>
            </nav>
            <div class="ml-auto flex items-center gap-2.5">
                <button type="button" class="icon-btn hidden sm:inline-flex" aria-label="Rechercher"><Search class="size-[18px]" aria-hidden="true" /></button>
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
                <b class="text-navy">PRIME RISE ACADEMY</b>
                <button type="button" class="icon-btn" aria-label="Fermer le menu" @click="open = false"><X class="size-5" aria-hidden="true" /></button>
            </div>
            <nav class="mt-8 flex flex-col gap-4 text-lg" aria-label="Navigation mobile">
                <Link v-for="l in links" :key="l.key" :href="route(l.route)" class="font-medium text-ink no-underline" @click="open = false">{{ l.label }}</Link>
                <a :href="spaceHref()" class="btn btn-navy mt-4">Mon espace</a>
            </nav>
        </div>
    </header>
</template>
