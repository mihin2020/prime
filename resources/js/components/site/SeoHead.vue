<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

/** Balises SEO de base : titre, description, Open Graph (CDC §5, BLG-01). */
const props = withDefaults(defineProps<{ title?: string; description?: string; type?: string; image?: string }>(), { type: 'website', image: '/images/logo.png' });
const { site } = useShared();
const page = usePage();
const desc = computed(() => props.description ?? `${site.value.tagline}. ${site.value.motto}.`);
const origin = typeof window !== 'undefined' ? window.location.origin : '';
const url = computed(() => origin + page.url);
const fullTitle = computed(() => (props.title ? `${props.title} · ${site.value.name}` : site.value.name));
</script>

<template>
    <Head :title="title">
        <meta head-key="description" name="description" :content="desc" />
        <meta head-key="og:title" property="og:title" :content="fullTitle" />
        <meta head-key="og:description" property="og:description" :content="desc" />
        <meta head-key="og:type" property="og:type" :content="type" />
        <meta head-key="og:url" property="og:url" :content="url" />
        <meta head-key="og:image" property="og:image" :content="origin + image" />
        <meta head-key="og:locale" property="og:locale" content="fr_FR" />
        <meta head-key="og:site_name" property="og:site_name" :content="site.name" />
    </Head>
</template>
