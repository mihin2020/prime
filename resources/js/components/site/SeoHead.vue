<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Balises SEO de base : titre, description, Open Graph (CDC §5, BLG-01). */
const props = withDefaults(defineProps<{ title?: string; description?: string; type?: string; image?: string; fallback?: string }>(), { type: 'website' });
const { site } = useShared();
const page = usePage();
/** Référencement réglé dans l'éditeur de pages : prioritaire sur celui de la page. */
const custom = computed(() => (page.props.builder as { body?: { seo?: { title?: string; description?: string; image?: string } } } | null)?.body?.seo ?? {});
const desc = computed(() => custom.value.description || props.description || site.value.seo.description || props.fallback || `${site.value.tagline}. ${site.value.motto}.`);
const origin = typeof window !== 'undefined' ? window.location.origin : '';
const url = computed(() => origin + page.url);
// Le nom du site est ajouté automatiquement : on l'ôte d'un titre qui le contient déjà.
const heading = computed(() => (custom.value.title || props.title)?.replace(` · ${site.value.name}`, ''));
const fullTitle = computed(() => (heading.value ? `${heading.value} · ${site.value.name}` : site.value.seo.title || site.value.name));
</script>

<template>
    <Head :title="heading">
        <meta head-key="description" name="description" :content="desc" />
        <meta head-key="og:title" property="og:title" :content="fullTitle" />
        <meta head-key="og:description" property="og:description" :content="desc" />
        <meta head-key="og:type" property="og:type" :content="type" />
        <meta head-key="og:url" property="og:url" :content="url" />
        <meta head-key="og:image" property="og:image" :content="origin + (custom.image ?? image ?? site.logo)" />
        <meta head-key="og:locale" property="og:locale" content="fr_FR" />
        <meta head-key="og:site_name" property="og:site_name" :content="site.name" />
    </Head>
</template>
