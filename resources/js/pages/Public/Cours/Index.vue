<script setup lang="ts">
import PageHero from '@/components/site/PageHero.vue';
import CourseCard from '@/components/cours/CourseCard.vue';
import type { CourseCard as Card, Option } from '@/components/cours/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight, LayoutGrid, List, RotateCcw, Search, X } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

/** Catalogue des formations en ligne (CDC §8.6, maquette Catalogue). Les filtres restent dans l'URL. */
interface Filters {
    q: string;
    categorie: string[];
    niveau: string[];
    prix: string;
    tri: string;
}
const props = defineProps<{
    courses: { data: Card[]; current_page: number; last_page: number; total: number; prev_url: string | null; next_url: string | null };
    filters: Filters;
    total_all: number;
    categories: { slug: string; name: string; count: number }[];
    levels: { value: string; label: string; count: number }[];
    price_counts: { gratuit: number; payant: number };
    sorts: Option[];
}>();

const f = reactive<Filters>({ ...props.filters, categorie: [...props.filters.categorie], niveau: [...props.filters.niveau] });

const list = ref(false);

function apply() {
    const query: Record<string, unknown> = {};
    if (f.q) query.q = f.q;
    if (f.categorie.length) query.categorie = f.categorie;
    if (f.niveau.length) query.niveau = f.niveau;
    if (f.prix) query.prix = f.prix;
    if (f.tri !== 'populaires') query.tri = f.tri;
    router.get(route('cours.index'), query as never, { preserveScroll: true, preserveState: true });
}
function reset() {
    Object.assign(f, { q: '', categorie: [], niveau: [], prix: '', tri: 'populaires' });
    apply();
}
const categoryName = (slug: string) => props.categories.find((c) => c.slug === slug)?.name ?? slug;
function removeCategory(slug: string) {
    f.categorie = f.categorie.filter((s) => s !== slug);
    apply();
}
</script>

<template>
    <Head title="Nos formations en ligne" />
    <PublicLayout active="courses" whatsapp-message="Bonjour PRIME RISE ACADEMY, je cherche une formation en ligne.">
        <PageHero title="Nos formations" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Formations' }]" />

        <section class="sec">
            <div class="wrap flex flex-wrap items-start gap-8">
                <aside class="flex flex-[1_1_260px] flex-col gap-[18px]" aria-label="Filtres">
                    <form class="soft p-[18px]" role="search" @submit.prevent="apply">
                        <label class="flex min-h-[46px] items-center gap-2 rounded-full border border-line bg-white px-4">
                            <Search class="size-4 text-muted" aria-hidden="true" />
                            <span class="sr-only">Rechercher une formation</span>
                            <input v-model="f.q" type="search" placeholder="Rechercher…" class="min-w-0 flex-1 border-0 text-sm outline-0" />
                        </label>
                    </form>
                    <fieldset v-if="categories.length" class="soft flex flex-col gap-3 border-0 p-[22px]">
                        <legend class="float-left mb-3 w-full border-b border-navy-100 pb-3 text-[16px] font-semibold">Catégories</legend>
                        <label v-for="c in categories" :key="c.slug" class="check"><input v-model="f.categorie" type="checkbox" :value="c.slug" @change="apply" /> {{ c.name }} ({{ c.count }})</label>
                    </fieldset>
                    <fieldset class="soft flex flex-col gap-3 border-0 p-[22px]">
                        <legend class="float-left mb-3 w-full border-b border-navy-100 pb-3 text-[16px] font-semibold">Prix</legend>
                        <label class="check"><input v-model="f.prix" type="radio" name="prix" value="" @change="apply" /> Tous</label>
                        <label class="check"><input v-model="f.prix" type="radio" name="prix" value="gratuit" @change="apply" /> Gratuits ({{ price_counts.gratuit }})</label>
                        <label class="check"><input v-model="f.prix" type="radio" name="prix" value="payant" @change="apply" /> Payants ({{ price_counts.payant }})</label>
                    </fieldset>
                    <fieldset v-if="levels.length" class="soft flex flex-col gap-3 border-0 p-[22px]">
                        <legend class="float-left mb-3 w-full border-b border-navy-100 pb-3 text-[16px] font-semibold">Niveau</legend>
                        <label v-for="l in levels" :key="l.value" class="check"><input v-model="f.niveau" type="checkbox" :value="l.value" @change="apply" /> {{ l.label }} ({{ l.count }})</label>
                    </fieldset>
                    <button class="btn btn-ghost btn-sm" type="button" @click="reset"><RotateCcw class="size-3.5" aria-hidden="true" /> Réinitialiser les filtres</button>
                </aside>

                <div class="flex min-w-0 flex-[999_1_620px] flex-col gap-6">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <b class="text-[16px]" aria-live="polite">{{ courses.total }} formation(s) sur {{ total_all }}</b>
                        <div class="flex items-center gap-2.5">
                            <button type="button" class="icon-btn" :class="{ '!border-navy !bg-navy !text-white': !list }" :aria-pressed="!list" aria-label="Affichage en grille" @click="list = false"><LayoutGrid class="size-4" aria-hidden="true" /></button>
                            <button type="button" class="icon-btn" :class="{ '!border-navy !bg-navy !text-white': list }" :aria-pressed="list" aria-label="Affichage en liste" @click="list = true"><List class="size-4" aria-hidden="true" /></button>
                            <label for="tri" class="text-sm muted">Trier</label>
                            <select id="tri" v-model="f.tri" class="select min-h-10 w-[190px] rounded-full" @change="apply">
                                <option v-for="s in sorts" :key="s.value" :value="s.value">{{ s.label }}</option>
                            </select>
                        </div>
                    </div>
                    <div v-if="f.categorie.length" class="flex flex-wrap gap-2">
                        <button v-for="s in f.categorie" :key="s" type="button" class="tag border-navy text-navy" :aria-label="`Retirer le filtre ${categoryName(s)}`" @click="removeCategory(s)">
                            {{ categoryName(s) }} <X class="size-3" aria-hidden="true" />
                        </button>
                    </div>
                    <p v-if="!courses.data.length" class="soft p-6 text-sm">Aucune formation ne correspond à ces critères. Essayez d’élargir votre recherche.</p>
                    <div class="grid gap-[22px]" :class="list ? 'grid-cols-1' : 'grid-cols-[repeat(auto-fill,minmax(min(100%,270px),1fr))]'">
                        <CourseCard v-for="c in courses.data" :key="c.ulid" :course="c" :list="list" />
                    </div>
                    <nav v-if="courses.last_page > 1" aria-label="Pagination" class="mt-3 flex items-center justify-center gap-2">
                        <Link v-if="courses.prev_url" :href="courses.prev_url" class="icon-btn" aria-label="Page précédente" preserve-scroll><ChevronLeft class="size-4" aria-hidden="true" /></Link>
                        <span class="text-sm muted">Page {{ courses.current_page }} sur {{ courses.last_page }}</span>
                        <Link v-if="courses.next_url" :href="courses.next_url" class="icon-btn" aria-label="Page suivante" preserve-scroll><ChevronRight class="size-4" aria-hidden="true" /></Link>
                    </nav>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
