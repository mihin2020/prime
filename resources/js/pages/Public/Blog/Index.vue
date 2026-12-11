<script setup lang="ts">
import NewsletterForm from '@/components/site/NewsletterForm.vue';
import PageHero from '@/components/site/PageHero.vue';
import Placeholder from '@/components/site/Placeholder.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import type { PostCard } from '@/components/site/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatDate } from '@/lib/format';
import type { Paginated } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { ArrowRight, CalendarDays, Clock, Search } from 'lucide-vue-next';
import { ref } from 'vue';

/** Blog (BLG-02, maquette Blog) : article à la une, liste paginée, catégories, recherche. */
const props = defineProps<{
    featured: PostCard | null;
    posts: Paginated<PostCard>;
    categories: { name: string; slug: string; count: number }[];
    filters: { q: string; categorie: string | null };
}>();
const q = ref(props.filters.q);

function search() {
    router.get(route('blog.index'), { q: q.value || undefined, categorie: props.filters.categorie || undefined }, { preserveState: true });
}
const short = (d: string | null) => formatDate(d, { day: 'numeric', month: 'short', year: 'numeric' });
</script>

<template>
    <SeoHead title="Blog et actualités" description="Conseils pratiques et actualités sur la mutualité sociale, la comptabilité des mutuelles, la protection sociale et la CSU." />
    <PublicLayout active="blog">
        <PageHero title="Blog et actualités" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Blog' }]" />
        <section class="sec">
            <div class="wrap flex flex-wrap items-start gap-9">
                <div class="flex min-w-0 flex-[999_1_620px] flex-col gap-[26px]">
                    <article v-if="featured" class="card flex flex-wrap overflow-hidden">
                        <Placeholder :label="`Image à la une : ${featured.title}`" class="min-h-[240px] flex-[1_1_320px]" />
                        <div class="flex flex-[1_1_320px] flex-col gap-3 p-[30px]">
                            <span class="lvl self-start">À la une</span>
                            <span class="flex gap-3.5 text-[13px] muted">
                                <span class="inline-flex items-center gap-1"><CalendarDays class="size-3.5" aria-hidden="true" /> {{ short(featured.published_at) }}</span>
                                <span class="inline-flex items-center gap-1"><Clock class="size-3.5" aria-hidden="true" /> {{ featured.reading_minutes }} min</span>
                            </span>
                            <h2 class="text-2xl leading-[1.3] font-bold"><Link :href="route('blog.show', featured.slug)" class="text-ink no-underline">{{ featured.title }}</Link></h2>
                            <p v-if="featured.excerpt" class="text-sm muted">{{ featured.excerpt }}</p>
                            <Link :href="route('blog.show', featured.slug)" class="flex items-center gap-1.5 text-sm font-semibold">Lire l’article <ArrowRight class="size-4" aria-hidden="true" /></Link>
                        </div>
                    </article>

                    <p v-if="filters.q || filters.categorie" class="text-sm muted" aria-live="polite">
                        {{ posts.total }} article{{ posts.total > 1 ? 's' : '' }}<template v-if="filters.q"> pour « {{ filters.q }} »</template>.
                        <Link :href="route('blog.index')">Tout afficher</Link>
                    </p>

                    <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,280px),1fr))] gap-[22px]">
                        <article v-for="p in posts.data" :key="p.id" class="card flex flex-col gap-3 p-3.5">
                            <div class="relative">
                                <Placeholder :label="`Illustration : ${p.title}`" tone="soft" class="aspect-[16/10] rounded-xl" />
                                <span v-if="p.category" class="lvl absolute top-3 left-3">{{ p.category.name }}</span>
                            </div>
                            <span class="text-xs muted">{{ short(p.published_at) }} · {{ p.reading_minutes }} min</span>
                            <h3 class="text-[17px] leading-[1.35] font-semibold"><Link :href="route('blog.show', p.slug)" class="text-ink no-underline">{{ p.title }}</Link></h3>
                            <Link :href="route('blog.show', p.slug)" class="mt-auto text-[13px] font-semibold">Lire la suite<span class="sr-only"> : {{ p.title }}</span></Link>
                        </article>
                    </div>
                    <div v-if="!posts.data.length && !featured" class="card p-8 text-center">
                        <b class="block text-lg">Aucun article trouvé</b>
                        <p class="text-sm muted">Essayez un autre mot-clé ou une autre catégorie.</p>
                    </div>

                    <nav v-if="posts.last_page > 1" aria-label="Pagination" class="flex flex-wrap justify-center gap-2">
                        <template v-for="l in posts.links" :key="l.label">
                            <Link
                                v-if="l.url"
                                :href="l.url"
                                preserve-scroll
                                class="icon-btn text-sm no-underline"
                                :class="{ '!bg-navy !text-white': l.active }"
                                :aria-current="l.active ? 'page' : undefined"
                                :aria-label="l.label.includes('Previous') || l.label.includes('&laquo;') ? 'Page précédente' : l.label.includes('Next') || l.label.includes('&raquo;') ? 'Page suivante' : `Page ${l.label}`"
                            >{{ l.label.includes('Previous') || l.label.includes('&laquo;') ? '‹' : l.label.includes('Next') || l.label.includes('&raquo;') ? '›' : l.label }}</Link>
                        </template>
                    </nav>
                </div>

                <aside class="flex flex-[1_1_300px] flex-col gap-[18px]">
                    <form role="search" class="soft p-[18px]" @submit.prevent="search">
                        <label class="flex min-h-[46px] items-center gap-2 rounded-full border border-line bg-white px-4">
                            <Search class="size-[18px] text-muted" aria-hidden="true" />
                            <span class="sr-only">Rechercher un article</span>
                            <input v-model="q" type="search" placeholder="Rechercher un article" class="min-w-0 flex-1 border-0 text-sm outline-none" />
                        </label>
                    </form>
                    <nav v-if="categories.length" class="soft flex flex-col gap-2.5 p-[22px]" aria-label="Catégories">
                        <b class="border-b border-navy-100 pb-3 text-[17px]">Catégories</b>
                        <Link :href="route('blog.index')" class="flex justify-between text-sm text-ink no-underline" :class="{ 'font-semibold text-navy': !filters.categorie }" :aria-current="!filters.categorie ? 'page' : undefined">Toutes</Link>
                        <Link
                            v-for="c in categories"
                            :key="c.slug"
                            :href="route('blog.index', { categorie: c.slug })"
                            class="flex justify-between text-sm text-ink no-underline"
                            :class="{ 'font-semibold text-navy': filters.categorie === c.slug }"
                            :aria-current="filters.categorie === c.slug ? 'page' : undefined"
                        >
                            {{ c.name }} <span class="muted">{{ c.count }}</span>
                        </Link>
                    </nav>
                    <div class="flex flex-col gap-3 rounded-card bg-navy p-6 text-white">
                        <b class="text-lg">La lettre PRIME RISE</b>
                        <span class="text-sm text-[#c9d5e6]">Un conseil pratique par mois, directement dans votre boîte.</span>
                        <NewsletterForm />
                    </div>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
