<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Megaphone, Pin } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

/**
 * Tableau d'affichage (CDC §12.3). Sans `items`, charge les annonces visibles de
 * l'utilisateur via la route `apprenant.announcements` (utilisable sur le tableau de bord).
 * Le contenu est purifié côté serveur.
 */
export interface AnnouncementItem {
    ulid: string;
    title: string;
    content: string;
    pinned: boolean;
    published_at: string | null;
}

const props = defineProps<{ items?: AnnouncementItem[] }>();
const list = ref<AnnouncementItem[]>(props.items ?? []);
const loaded = ref(props.items !== undefined);

onMounted(async () => {
    if (loaded.value || !route().has('apprenant.announcements')) return;
    try {
        const res = await fetch(route('apprenant.announcements'), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (res.ok) list.value = (await res.json()).announcements;
    } finally {
        loaded.value = true;
    }
});
</script>

<template>
    <section aria-label="Annonces" class="flex flex-col gap-3">
        <p v-if="loaded && !list.length" class="muted text-sm">Aucune annonce pour le moment.</p>
        <article v-for="a in list" :key="a.ulid" class="card flex flex-col gap-2 p-5" :class="{ goldsoft: a.pinned }">
            <header class="flex items-center gap-2">
                <component :is="a.pinned ? Pin : Megaphone" class="size-4 text-gold-700" aria-hidden="true" />
                <h3 class="flex-1 text-[15px] font-semibold">{{ a.title }}</h3>
                <time v-if="a.published_at" class="text-[12px] muted" :datetime="a.published_at">{{ formatDate(a.published_at) }}</time>
            </header>
            <!-- eslint-disable-next-line vue/no-v-html : contenu purifié côté serveur -->
            <div class="prose-sm text-sm" v-html="a.content" />
        </article>
    </section>
</template>
