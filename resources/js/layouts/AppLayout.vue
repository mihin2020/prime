<script setup lang="ts">
import LanguageSwitch from '@/components/ui/LanguageSwitch.vue';
import BrandLogo from '@/components/ui/BrandLogo.vue';
import FlashToasts from '@/components/ui/FlashToasts.vue';
import { useShared } from '@/composables/useShared';
import { navigationFor, spaceLabel, type Space } from '@/lib/navigation';
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, LogOut, Menu, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * Mise en page des espaces connectés (maquettes AppSidebar + AppTopbar) :
 * menu latéral marine, barre supérieure avec titre, notifications et utilisateur.
 */
const props = defineProps<{ space: Space; title: string; active?: string }>();
const { user, page } = useShared();
const unread = computed(() => Number((page.props as { unreadNotifications?: number }).unreadNotifications ?? 0));
const groups = computed(() => navigationFor(props.space, user.value, page.props.hiddenRoutes));
const mobileOpen = ref(false);

function logout() {
    router.post(route('logout'));
}
</script>

<template>
    <Head :title="title" />
    <div class="flex min-h-screen bg-soft">
        <aside
            class="fixed inset-y-0 left-0 z-40 flex w-[272px] flex-col gap-1 overflow-y-auto bg-navy-900 px-4 py-[22px] transition-transform lg:sticky lg:top-0 lg:h-screen lg:translate-x-0"
            :class="mobileOpen ? 'translate-x-0' : '-translate-x-full'"
            aria-label="Menu de l’espace"
        >
            <div class="mb-1.5 flex items-center justify-between border-b border-[#16375e] px-1.5 pb-[18px]">
                <Link :href="route('home')" class="flex items-center gap-2.5 no-underline">
                    <BrandLogo light size="sm" :subtitle="spaceLabel(space)" />
                </Link>
                <button type="button" class="text-white lg:hidden" aria-label="Fermer le menu" @click="mobileOpen = false"><X class="size-5" aria-hidden="true" /></button>
            </div>
            <template v-for="g in groups" :key="g.label">
                <span class="side-grp">{{ g.label }}</span>
                <Link v-for="item in g.items" :key="item.key" :href="route(item.route)" class="side-link" :class="{ on: active === item.key }" :aria-current="active === item.key ? 'page' : undefined">
                    <component :is="item.icon" class="size-[18px]" aria-hidden="true" /> {{ item.label }}
                </Link>
            </template>
            <button type="button" class="side-link mt-auto cursor-pointer border-0 bg-transparent text-left" @click="logout"><LogOut class="size-[18px]" aria-hidden="true" /> Se déconnecter</button>
        </aside>
        <div v-if="mobileOpen" class="fixed inset-0 z-30 bg-navy-900/40 lg:hidden" aria-hidden="true" @click="mobileOpen = false" />

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex min-h-[76px] flex-wrap items-center gap-4 border-b border-line bg-white px-5 py-3 sm:px-7">
                <button type="button" class="icon-btn lg:hidden" aria-label="Ouvrir le menu" @click="mobileOpen = true"><Menu class="size-5" aria-hidden="true" /></button>
                <h1 class="min-w-[160px] flex-1 text-[20px] font-semibold">{{ title }}</h1>
                <slot name="actions" />
                <LanguageSwitch class="hidden sm:inline-flex" />
                <Link v-if="route().has('apprenant.notifications')" :href="route('apprenant.notifications')" class="icon-btn relative" :aria-label="unread ? `Notifications : ${unread} non lue(s)` : 'Notifications'">
                    <Bell class="size-[18px]" aria-hidden="true" />
                    <span v-if="unread" class="absolute -right-1 -top-1 flex min-w-[18px] items-center justify-center rounded-full bg-err px-1 text-[10px] font-bold leading-[18px] text-white" aria-hidden="true">{{ unread > 99 ? '99+' : unread }}</span>
                </Link>
                <button v-else type="button" class="icon-btn" aria-label="Notifications"><Bell class="size-[18px]" aria-hidden="true" /></button>
                <component :is="route().has('profile.edit') ? Link : 'span'" v-if="user" :href="route().has('profile.edit') ? route('profile.edit') : undefined" class="flex items-center gap-2.5 text-sm font-medium no-underline" :title="route().has('profile.edit') ? 'Mon profil' : undefined"><span class="av">{{ user.initials }}</span><span class="hidden sm:inline">{{ user.name }}</span><span v-if="route().has('profile.edit')" class="sr-only">Mon profil</span></component>
            </header>
            <main id="contenu" class="flex-1 p-5 sm:p-7">
                <slot />
            </main>
        </div>
        <FlashToasts />
    </div>
</template>
