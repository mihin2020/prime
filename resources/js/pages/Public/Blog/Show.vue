<script setup lang="ts">
import Breadcrumb from '@/components/site/Breadcrumb.vue';
import JsonLd from '@/components/site/JsonLd.vue';
import Placeholder from '@/components/site/Placeholder.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import RecentPosts from '@/components/site/sections/RecentPosts.vue';
import { routeOr, type PostCard } from '@/components/site/types';
import { useShared } from '@/composables/useShared';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatDate, whatsappLink } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { Check, Link2, MessageCircle, TriangleAlert } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Article de blog (BLG-02, maquette Article) : sommaire automatique, partage, articles liés, appel à l'action. */
const props = defineProps<{
    post: PostCard & {
        html: string;
        toc: { id: string; text: string; level: number }[];
        tags: string[];
        author: string;
        seo_title: string | null;
        seo_description: string | null;
        cta_label: string | null;
        cta_url: string | null;
        is_draft: boolean;
    };
    related: PostCard[];
    url: string;
}>();
const { site } = useShared();
const copied = ref(false);
const initials = computed(() => props.post.author.split(/\s+/).slice(0, 2).map((p) => p[0]).join('').toUpperCase());
const linkedin = computed(() => `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(props.url)}`);
const ld = computed(() => ({
    '@context': 'https://schema.org',
    '@type': 'BlogPosting',
    headline: props.post.title,
    description: props.post.seo_description ?? undefined,
    datePublished: props.post.published_at,
    author: { '@type': 'Person', name: props.post.author },
    publisher: { '@type': 'Organization', name: site.value.name },
    mainEntityOfPage: props.url,
}));

async function copy() {
    try {
        await navigator.clipboard.writeText(props.url);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2500);
    } catch {
        window.prompt('Copiez le lien de l’article :', props.url);
    }
}
</script>

<template>
    <SeoHead :title="post.seo_title || post.title" :description="post.seo_description ?? undefined" type="article" />
    <JsonLd :data="ld" />
    <PublicLayout active="blog" :whatsapp-message="`Bonjour PRIME RISE ACADEMY, je viens de lire « ${post.title} ».`">
        <article>
            <header class="wrap flex max-w-[860px] flex-col gap-[18px] pt-16">
                <Breadcrumb variant="inline" :items="[{ label: 'Accueil', href: route('home') }, { label: 'Blog', href: route('blog.index') }, ...(post.category ? [{ label: post.category.name, href: route('blog.index', { categorie: post.category.slug }) }] : []), { label: post.title }]" />
                <p v-if="post.is_draft" class="flex gap-2 rounded-card bg-warn-bg p-3 text-sm text-warn" role="note"><TriangleAlert class="size-5" aria-hidden="true" /> Aperçu : cet article n’est pas encore publié.</p>
                <span v-if="post.category" class="lvl self-start">{{ post.category.name }}</span>
                <h1 class="text-[29px] leading-[1.15] font-bold md:text-[40px]">{{ post.title }}</h1>
                <div class="flex flex-wrap items-center gap-3.5">
                    <span class="av" aria-hidden="true">{{ initials }}</span>
                    <span><b class="block text-sm">{{ post.author }}</b><span class="text-[12px] muted">{{ formatDate(post.published_at) }} · {{ post.reading_minutes }} min de lecture</span></span>
                    <span class="flex-1" />
                    <span class="flex gap-2">
                        <a :href="whatsappLink('', `${post.title} ${url}`)" target="_blank" rel="noopener" class="icon-btn" aria-label="Partager sur WhatsApp"><MessageCircle class="size-[18px]" aria-hidden="true" /></a>
                        <a :href="linkedin" target="_blank" rel="noopener" class="icon-btn text-[12px] font-bold no-underline" aria-label="Partager sur LinkedIn">in</a>
                        <button type="button" class="icon-btn" :aria-label="copied ? 'Lien copié' : 'Copier le lien'" @click="copy"><Check v-if="copied" class="size-[18px] text-ok" aria-hidden="true" /><Link2 v-else class="size-[18px]" aria-hidden="true" /></button>
                    </span>
                </div>
            </header>
            <div class="wrap mt-8 max-w-[1000px]"><Placeholder :label="`Image à la une : ${post.title}`" class="aspect-[16/7] rounded-3xl" /></div>
            <div class="wrap flex max-w-[1100px] flex-wrap gap-12 pt-12 pb-[72px]">
                <nav v-if="post.toc.length" aria-label="Sommaire" class="flex flex-[1_1_220px] flex-col gap-2.5 self-start text-sm md:sticky md:top-28">
                    <b>Sommaire</b>
                    <a v-for="t in post.toc" :key="t.id" :href="`#${t.id}`" class="border-l-2 border-transparent text-muted no-underline hover:border-gold hover:text-navy" :class="t.level === 3 ? 'pl-6' : 'pl-3'">{{ t.text }}</a>
                </nav>
                <div class="flex min-w-0 flex-[999_1_560px] flex-col gap-[18px] text-base leading-[1.8]">
                    <p v-if="post.excerpt" class="text-lg font-medium">{{ post.excerpt }}</p>
                    <!-- Corps purifié par Purify::clean à l'enregistrement (modèle Post). -->
                    <div class="prose-article" v-html="post.html" />
                    <div v-if="post.tags.length" class="mt-3 flex flex-wrap gap-2"><span v-for="t in post.tags" :key="t" class="tag">#{{ t }}</span></div>
                    <div class="card mt-3 flex flex-wrap items-center gap-[18px] p-[26px]">
                        <span class="flex-[1_1_300px]"><b class="block text-lg">{{ post.cta_label || 'Allez plus loin avec nos formations' }}</b><span class="text-sm muted">Premier entretien de cadrage offert pour les organisations.</span></span>
                        <Link :href="post.cta_url || routeOr('devis')" class="btn btn-navy">Découvrir</Link>
                    </div>
                </div>
            </div>
        </article>
        <RecentPosts :posts="related" eyebrow="À lire aussi" title="Articles liés" class="bg-soft" />
    </PublicLayout>
</template>

<style scoped>
.prose-article :deep(h2) { font-size: 26px; font-weight: 700; margin: 26px 0 10px; scroll-margin-top: 120px; }
.prose-article :deep(h3) { font-size: 20px; font-weight: 600; margin: 20px 0 8px; scroll-margin-top: 120px; }
.prose-article :deep(p), .prose-article :deep(ul), .prose-article :deep(ol) { margin: 0 0 16px; color: var(--color-muted); }
.prose-article :deep(ul) { list-style: disc; padding-left: 22px; }
.prose-article :deep(ol) { list-style: decimal; padding-left: 22px; }
.prose-article :deep(blockquote) { margin: 10px 0 18px; padding: 22px 26px; background: var(--color-gold-50); border-radius: 18px; font-style: italic; font-size: 18px; }
.prose-article :deep(a) { text-decoration: underline; }
</style>
