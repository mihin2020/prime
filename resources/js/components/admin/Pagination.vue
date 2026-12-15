<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

/** Pagination Laravel (liens fournis par le paginateur). */
defineProps<{ links: { url: string | null; label: string; active: boolean }[] }>();
const clean = (label: string) => label.replace('&laquo;', '‹').replace('&raquo;', '›').replace(/<[^>]+>/g, '');
</script>

<template>
    <nav v-if="links.length > 3" class="mt-4 flex flex-wrap justify-center gap-1" aria-label="Pagination">
        <template v-for="(l, i) in links" :key="i">
            <Link v-if="l.url" :href="l.url" class="btn btn-sm" :class="l.active ? 'btn-navy' : 'btn-ghost'" :aria-current="l.active ? 'page' : undefined" preserve-scroll>{{ clean(l.label) }}</Link>
            <span v-else class="btn btn-ghost btn-sm opacity-50" aria-hidden="true">{{ clean(l.label) }}</span>
        </template>
    </nav>
</template>
