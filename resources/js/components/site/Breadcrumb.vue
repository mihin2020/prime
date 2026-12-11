<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { Crumb } from './types';

/**
 * Fil d'Ariane avec balisage schema.org BreadcrumbList (SV-COM-08), en microdonnées.
 * Le dernier élément (sans lien) est la page courante.
 * Variante `tab` : onglet blanc posé en bas de l'en-tête de page (maquettes « pagehead ») ;
 * variante `inline` : ligne simple (maquette Article).
 */
withDefaults(defineProps<{ items: Crumb[]; variant?: 'tab' | 'inline' }>(), { variant: 'tab' });
</script>

<template>
    <nav aria-label="Fil d’Ariane" :class="variant === 'tab' ? 'inline-flex rounded-t-[14px] bg-white px-5 py-2.5 text-sm' : 'text-[13px] text-muted'">
        <ol class="flex flex-wrap items-center gap-2" itemscope itemtype="https://schema.org/BreadcrumbList">
            <li v-for="(c, i) in items" :key="i" class="flex items-center gap-2" itemprop="itemListElement" itemscope itemtype="https://schema.org/ListItem">
                <span v-if="i > 0" aria-hidden="true" :class="variant === 'tab' ? 'text-gold' : ''">{{ variant === 'tab' ? '•' : '/' }}</span>
                <Link v-if="c.href && i < items.length - 1" :href="c.href" itemprop="item" class="text-muted no-underline hover:text-gold-700"><span itemprop="name">{{ c.label }}</span></Link>
                <span v-else itemprop="name" :aria-current="i === items.length - 1 ? 'page' : undefined" :class="variant === 'tab' ? 'font-medium text-navy' : ''">{{ c.label }}</span>
                <meta itemprop="position" :content="String(i + 1)" />
            </li>
        </ol>
    </nav>
</template>
