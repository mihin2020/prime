<script setup lang="ts">
import LanguageSwitch from '@/components/ui/LanguageSwitch.vue';
import BrandLogo from '@/components/ui/BrandLogo.vue';
import FlashToasts from '@/components/ui/FlashToasts.vue';
import { useShared } from '@/composables/useShared';
import { navigationFor, spaceLabel, type Space } from '@/lib/navigation';
import { Head, Link, router } from '@inertiajs/vue3';
import { Bell, ChevronDown, LogOut, Menu, Search, X } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

/**
 * Mise en page des espaces connectés (maquettes AppSidebar + AppTopbar) :
 * menu latéral marine, barre supérieure avec titre, notifications et utilisateur.
 */
const props = defineProps<{ space: Space; title: string; active?: string }>();
const { user, page } = useShared();
const unread = computed(() => Number((page.props as { unreadNotifications?: number }).unreadNotifications ?? 0));
const allGroups = computed(() => navigationFor(props.space, user.value, page.props.hiddenRoutes));
const mobileOpen = ref(false);

// ---- Menu : groupes repliables (mémorisés), filtre rapide et pastilles d'éléments en attente ----
const collapsible = computed(() => allGroups.value.length > 2);
const searchable = computed(() => props.space === 'admin');
const query = ref('');
const norm = (t: string) => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
const groups = computed(() => {
    const q = norm(query.value.trim());
    if (!q) return allGroups.value;
    return allGroups.value.map((g) => ({ ...g, items: g.items.filter((i) => norm(i.label).includes(q)) })).filter((g) => g.items.length > 0);
});
const storeKey = computed(() => `prime.menu.${props.space}`);
const stored = ref<Record<string, boolean>>({});
onMounted(() => {
    try {
        stored.value = JSON.parse(localStorage.getItem(storeKey.value) ?? '{}');
    } catch {
        stored.value = {};
    }
});
const hasActive = (g: { items: { key: string }[] }) => g.items.some((i) => i.key === props.active);
/** Ouvert : pendant une recherche, s'il contient la page en cours, sinon selon le choix mémorisé (le premier groupe est ouvert par défaut). */
const isOpen = (g: { label: string; items: { key: string }[] }, index: number) => !collapsible.value || query.value !== '' || hasActive(g) || (stored.value[g.label] ?? index === 0);
function toggle(g: { label: string; items: { key: string }[] }, index: number) {
    if (hasActive(g)) return;
    stored.value = { ...stored.value, [g.label]: !isOpen(g, index) };
    localStorage.setItem(storeKey.value, JSON.stringify(stored.value));
}
const badges = computed(() => ((page.props as { navBadges?: Record<string, number> }).navBadges ?? {}) as Record<string, number>);
const roleLabel = computed(() => spaceLabel(props.space));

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
            <label v-if="searchable" class="relative mb-1.5 mt-1 block">
                <span class="sr-only">Chercher dans le menu</span>
                <Search class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-[#8ea3c0]" aria-hidden="true" />
                <input v-model="query" type="search" placeholder="Aller à…" class="w-full rounded-[10px] border border-[#16375e] bg-white/5 py-2 pl-9 pr-3 text-sm text-white placeholder:text-[#8ea3c0] focus:border-gold focus:outline-none" autocomplete="off" />
            </label>
            <nav class="flex flex-col gap-0.5" aria-label="Navigation de l’espace">
                <template v-for="(g, gi) in groups" :key="g.label">
                    <button v-if="collapsible" type="button" class="side-grp flex w-full cursor-pointer items-center justify-between border-0 bg-transparent text-left hover:text-white" :aria-expanded="isOpen(g, gi)" @click="toggle(g, gi)">
                        {{ g.label }}
                        <ChevronDown class="size-3.5 transition" :class="isOpen(g, gi) ? '' : '-rotate-90'" aria-hidden="true" />
                    </button>
                    <span v-else class="side-grp">{{ g.label }}</span>
                    <template v-if="isOpen(g, gi)">
                        <Link v-for="item in g.items" :key="item.key" :href="route(item.route)" class="side-link" :class="{ on: active === item.key }" :aria-current="active === item.key ? 'page' : undefined" @click="mobileOpen = false">
                            <component :is="item.icon" class="size-[18px] flex-none" aria-hidden="true" /> <span class="min-w-0 flex-1">{{ item.label }}</span>
                            <span v-if="badges[item.key]" class="ml-auto min-w-[20px] rounded-full px-1.5 text-center text-[11px] font-bold leading-5" :class="active === item.key ? 'bg-navy-900 text-white' : 'bg-gold text-navy-900'" :aria-label="`${badges[item.key]} en attente`">{{ badges[item.key] }}</span>
                        </Link>
                    </template>
                </template>
                <p v-if="query && !groups.length" class="m-0 px-3.5 py-3 text-sm text-[#8ea3c0]">Aucun résultat.</p>
            </nav>
            <div class="mt-auto border-t border-[#16375e] pt-3">
                <div v-if="user" class="flex items-center gap-2.5 px-2 pb-2">
                    <span class="av flex-none">{{ user.initials }}</span>
                    <span class="min-w-0 leading-tight"><b class="block truncate text-[13px] font-medium text-white">{{ user.name }}</b><span class="text-[11px] text-[#8ea3c0]">{{ roleLabel }}</span></span>
                </div>
                <button type="button" class="side-link w-full cursor-pointer border-0 bg-transparent text-left" @click="logout"><LogOut class="size-[18px]" aria-hidden="true" /> Se déconnecter</button>
            </div>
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
