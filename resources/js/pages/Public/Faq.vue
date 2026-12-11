<script setup lang="ts">
import PageHero from '@/components/site/PageHero.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import { routeOr } from '@/components/site/types';
import { useShared } from '@/composables/useShared';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { whatsappLink } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { MessageCircle, Search } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Page FAQ (CNT-01, maquette FAQ) : recherche instantanée côté client et filtres par thème. */
interface Group { theme: string; items: { id: string; question: string; answer: string }[] }
const props = defineProps<{ groups: Group[] }>();
const { site } = useShared();
const q = ref('');
const theme = ref<string | null>(null);

const norm = (s: string) => s.toLowerCase().normalize('NFD').replace(/\p{M}/gu, '');
const filtered = computed(() => {
    const needle = norm(q.value.trim());
    return props.groups
        .filter((g) => !theme.value || g.theme === theme.value)
        .map((g) => ({ ...g, items: g.items.filter((i) => !needle || norm(i.question + ' ' + i.answer).includes(needle)) }))
        .filter((g) => g.items.length > 0);
});
const count = computed(() => filtered.value.reduce((n, g) => n + g.items.length, 0));
</script>

<template>
    <SeoHead title="Questions fréquentes" description="Inscription, paiement, certificats, séances en direct, offres pour les organisations : les réponses à vos questions." />
    <PublicLayout>
        <PageHero title="Questions fréquentes" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'FAQ' }]" />
        <section class="sec">
            <div class="wrap flex max-w-[980px] flex-col gap-[26px]">
                <label class="flex min-h-14 items-center gap-2.5 rounded-full border border-line px-[22px] shadow-[0_10px_30px_rgba(6,30,58,.06)]">
                    <Search class="size-5 text-muted" aria-hidden="true" />
                    <span class="sr-only">Rechercher dans la FAQ</span>
                    <input v-model="q" type="search" placeholder="Rechercher une question (ex. paiement, certificat, Zoom…)" class="min-w-0 flex-1 border-0 text-[15px] outline-none" />
                </label>
                <div class="tabs self-center" role="group" aria-label="Thèmes">
                    <button type="button" :class="{ on: theme === null }" :aria-pressed="theme === null" @click="theme = null">Tous</button>
                    <button v-for="g in groups" :key="g.theme" type="button" :class="{ on: theme === g.theme }" :aria-pressed="theme === g.theme" @click="theme = g.theme">{{ g.theme }}</button>
                </div>
                <p class="sr-only" aria-live="polite">{{ count }} question{{ count > 1 ? 's' : '' }} affichée{{ count > 1 ? 's' : '' }}</p>
                <template v-for="g in filtered" :key="g.theme">
                    <h2 class="mt-2.5 text-xl font-semibold">{{ g.theme }}</h2>
                    <details v-for="item in g.items" :key="item.id" class="card group px-6 py-5" :open="!!q.trim()">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold [&::-webkit-details-marker]:hidden">
                            {{ item.question }}<span class="text-xl text-gold-700 transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="mt-2.5 text-[15px] whitespace-pre-line muted">{{ item.answer }}</p>
                    </details>
                </template>
                <div v-if="!filtered.length" class="card p-8 text-center">
                    <b class="block text-lg">Aucun résultat pour « {{ q }} »</b>
                    <p class="text-sm muted">Vérifiez l’orthographe ou posez-nous directement votre question.</p>
                    <button type="button" class="btn btn-ghost btn-sm mt-3" @click="(q = ''), (theme = null)">Réinitialiser</button>
                </div>
                <div class="goldsoft mt-3.5 flex flex-wrap items-center justify-between gap-[18px] p-7">
                    <span><b class="block text-lg">Vous ne trouvez pas votre réponse ?</b><span class="text-sm muted">Notre équipe répond sous 24 h ouvrées.</span></span>
                    <span class="flex flex-wrap gap-2.5">
                        <Link :href="routeOr('contact')" class="btn btn-navy">Nous écrire</Link>
                        <a :href="whatsappLink(site.whatsapp, 'Bonjour PRIME RISE ACADEMY, j’ai une question.')" target="_blank" rel="noopener" class="btn btn-ghost"><MessageCircle class="size-4" aria-hidden="true" /> WhatsApp</a>
                    </span>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
