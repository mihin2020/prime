<script setup lang="ts">
import BrandLogo from '@/components/ui/BrandLogo.vue';
import FlashToasts from '@/components/ui/FlashToasts.vue';
import LanguageSwitch from '@/components/ui/LanguageSwitch.vue';
import { useShared } from '@/composables/useShared';
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, BadgeCheck, CalendarDays, MonitorPlay } from 'lucide-vue-next';

/** Mise en page des écrans de compte : photo tamisée et promesse à gauche, formulaire centré à droite. */
defineProps<{ title: string; subtitle?: string; wide?: boolean }>();
const { site } = useShared();
const points = [
    { icon: MonitorPlay, label: 'Cours en ligne et classes en direct' },
    { icon: CalendarDays, label: 'Calendrier de vos séances' },
    { icon: BadgeCheck, label: 'Attestations vérifiables en ligne' },
];
</script>

<template>
    <div class="grid min-h-screen bg-soft lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)]">
        <aside class="sticky top-0 hidden h-screen flex-col justify-between overflow-hidden bg-navy-900 p-10 text-white lg:flex xl:p-14">
            <img src="/images/photos/pexels-6684514.jpg" alt="" class="absolute inset-0 size-full scale-105 object-cover object-[35%_50%] blur-[2px]" />
            <div aria-hidden="true" class="absolute inset-0 bg-[linear-gradient(180deg,rgba(6,30,58,.82)_0%,rgba(10,50,93,.70)_45%,rgba(6,30,58,.92)_100%)]" />
            <Link :href="route('home')" class="relative self-start no-underline"><BrandLogo light size="lg" /></Link>
            <div class="relative flex max-w-md flex-col gap-5">
                <span class="eyebrow !text-[#e9d3a3]">{{ site.motto }}</span>
                <p class="text-[30px] leading-[1.2] font-bold text-white xl:text-[36px]">{{ site.tagline }}</p>
                <ul class="m-0 flex list-none flex-col gap-3 p-0 text-[14px] text-[#e6edf6]">
                    <li v-for="p in points" :key="p.label" class="flex items-center gap-3"><span class="flex size-9 flex-none items-center justify-center rounded-full bg-white/15"><component :is="p.icon" class="size-[17px]" aria-hidden="true" /></span>{{ p.label }}</li>
                </ul>
            </div>
        </aside>
        <main id="contenu" class="flex min-w-0 flex-col">
            <div class="flex items-center justify-between gap-3 px-5 py-4 sm:px-8">
                <Link :href="route('home')" class="no-underline lg:hidden"><BrandLogo size="sm" /></Link>
                <Link :href="route('home')" class="hidden items-center gap-1.5 text-sm no-underline lg:inline-flex"><ArrowLeft class="size-4" aria-hidden="true" /> Retour au site</Link>
                <LanguageSwitch />
            </div>
            <div class="flex flex-1 items-center justify-center px-4 pt-2 pb-12 sm:px-8">
                <div class="flex w-full flex-col gap-7 rounded-[24px] border border-line bg-white p-6 shadow-[0_30px_60px_-45px_rgba(6,30,58,.5)] sm:p-10" :class="wide ? 'max-w-[660px]' : 'max-w-[480px]'">
                    <div class="flex flex-col items-center gap-2 text-center">
                        <h1 class="text-[26px] leading-tight font-bold sm:text-[29px]">{{ title }}</h1>
                        <p v-if="subtitle" class="max-w-[440px] text-[14px] muted">{{ subtitle }}</p>
                    </div>
                    <slot />
                </div>
            </div>
        </main>
        <FlashToasts />
    </div>
</template>
