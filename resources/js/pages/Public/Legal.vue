<script setup lang="ts">
import { openConsentPanel } from '@/components/site/consent';
import PageHero from '@/components/site/PageHero.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import { formatDate } from '@/lib/format';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { TriangleAlert } from 'lucide-vue-next';

/** Pages légales (mentions, confidentialité, CGV, cookies). Le contenu est purifié côté serveur. */
defineProps<{
    page: { slug: string; title: string; summary: string | null; body: string; needs_legal_review: boolean; updated_at: string | null };
    isCookies: boolean;
}>();
</script>

<template>
    <SeoHead :title="page.title" :description="page.summary ?? undefined" />
    <PublicLayout>
        <PageHero :title="page.title" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: page.title }]" />
        <section class="sec">
            <div class="wrap flex max-w-[860px] flex-col gap-6">
                <p v-if="page.needs_legal_review" class="flex gap-3 rounded-card bg-warn-bg p-4 text-sm text-warn" role="note">
                    <TriangleAlert class="size-5 flex-none" aria-hidden="true" /> Texte provisoire en cours de validation juridique.
                </p>
                <!-- Contenu purifié par Purify::clean à l'enregistrement (modèle Page). -->
                <div class="prose-site" v-html="page.body" />
                <button v-if="isCookies" type="button" class="btn btn-navy self-start" @click="openConsentPanel">Gérer mes cookies</button>
                <p v-if="page.updated_at" class="text-[13px] muted">Dernière mise à jour : {{ formatDate(page.updated_at) }}</p>
            </div>
        </section>
    </PublicLayout>
</template>

<style scoped>
.prose-site :deep(h2) { font-size: 22px; font-weight: 700; margin: 28px 0 10px; }
.prose-site :deep(h3) { font-size: 18px; font-weight: 600; margin: 20px 0 8px; }
.prose-site :deep(p), .prose-site :deep(ul), .prose-site :deep(ol) { margin: 0 0 14px; color: var(--color-muted); line-height: 1.8; }
.prose-site :deep(ul) { list-style: disc; padding-left: 22px; }
.prose-site :deep(ol) { list-style: decimal; padding-left: 22px; }
.prose-site :deep(strong) { color: var(--color-ink); }
</style>
