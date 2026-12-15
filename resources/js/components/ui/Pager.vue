<script setup lang="ts">
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';

/** Barre de pagination d'une liste locale (voir usePager). */
defineProps<{ page: number; pages: number; total: number; label: string }>();
defineEmits<{ go: [page: number] }>();
</script>

<template>
    <nav v-if="pages > 1" class="flex flex-wrap items-center justify-between gap-2 pt-3 text-[12px]" :aria-label="`Pagination : ${label}`">
        <span class="muted">{{ total }} {{ label }} · page {{ page }} sur {{ pages }}</span>
        <span class="flex flex-wrap gap-1">
            <button type="button" class="btn btn-ghost btn-sm" :disabled="page === 1" aria-label="Page précédente" @click="$emit('go', page - 1)"><ChevronLeft class="size-3.5" aria-hidden="true" /></button>
            <template v-for="n in pages" :key="n">
                <button v-if="n === 1 || n === pages || Math.abs(n - page) <= 1" type="button" class="btn btn-sm" :class="n === page ? 'btn-navy' : 'btn-ghost'" :aria-current="n === page ? 'page' : undefined" @click="$emit('go', n)">{{ n }}</button>
                <span v-else-if="Math.abs(n - page) === 2" class="self-center px-1 muted" aria-hidden="true">…</span>
            </template>
            <button type="button" class="btn btn-ghost btn-sm" :disabled="page === pages" aria-label="Page suivante" @click="$emit('go', page + 1)"><ChevronRight class="size-3.5" aria-hidden="true" /></button>
        </span>
    </nav>
</template>
