<script setup lang="ts">
import BuilderRegion from '@/components/constructeur/BuilderRegion.vue';
import type { Block } from '@/components/constructeur/blocks';
import type { FormDef } from '@/components/constructeur/FormBlock.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, usePage } from '@inertiajs/vue3';

/** Page publique composée de blocs (CDC §7) : rendu serveur Inertia, aucune dépendance de l'éditeur. */
defineProps<{
    page: { title: string; seo_title: string; seo_description: string | null; seo_image: string | null; canonical: string; noindex: boolean };
    blocks: Block[];
    feeds: Record<string, Record<string, any>[]>;
    forms: Record<string, FormDef>;
    preview: boolean;
}>();
const editing = !!(usePage().props as { builder?: { editing?: string | null } }).builder?.editing;
</script>

<template>
    <SeoHead :title="page.seo_title" :description="page.seo_description ?? undefined" :image="page.seo_image ?? undefined" />
    <Head>
        <link head-key="canonical" rel="canonical" :href="page.canonical" />
        <meta v-if="page.noindex" head-key="robots" name="robots" content="noindex,nofollow" />
    </Head>
    <PublicLayout own-body>
        <p v-if="preview && !editing" class="bg-gold-100 px-4 py-2 text-center text-sm font-medium text-gold-700" role="note">Aperçu privé : cette page n’est pas visible du public tant qu’elle n’est pas publiée.</p>
        <BuilderRegion region="body" :base="{ blocks, feeds, forms }" />
    </PublicLayout>
</template>
