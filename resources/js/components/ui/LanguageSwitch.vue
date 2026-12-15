<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { flagUrl } from '@/lib/countries';

/** Bascule français / anglais, mémorisée pour les visites suivantes. La page est rechargée dans la langue choisie. */
defineProps<{ dark?: boolean }>();
const { page } = useShared();
const langs = [
    { code: 'fr', label: 'Français', flag: 'FR' },
    { code: 'en', label: 'English', flag: 'GB' },
];
</script>

<template>
    <nav class="inline-flex rounded-full p-0.5" :class="dark ? 'bg-white/10' : 'border border-line bg-white'" aria-label="Langue / Language" data-no-translate>
        <a v-for="l in langs" :key="l.code" :href="route('locale', l.code)" :lang="l.code" :title="l.label" class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[12px] font-semibold no-underline" :class="page.props.locale === l.code ? (dark ? '!bg-white !text-navy' : '!bg-navy !text-white') : dark ? '!text-navy-100 hover:!text-white' : '!text-muted hover:!text-navy'" :aria-current="page.props.locale === l.code ? 'true' : undefined">
            <img :src="flagUrl(l.flag)" alt="" width="16" height="12" class="h-3 w-4 rounded-[2px] object-cover" />{{ l.code.toUpperCase() }}<span class="sr-only"> {{ l.label }}</span>
        </a>
    </nav>
</template>
