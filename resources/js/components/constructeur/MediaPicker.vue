<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { ref, watch } from 'vue';

/** Sélecteur de média de l'éditeur : liste des images de la médiathèque. */
interface Item { id: string; url: string; name: string; alt: string | null }
const open = defineModel<boolean>({ default: false });
const emit = defineEmits<{ pick: [item: Item] }>();
const items = ref<Item[]>([]);
const loading = ref(false);
const failed = ref(false);

watch(open, async (v) => {
    if (!v) return;
    loading.value = true;
    failed.value = false;
    try {
        const res = await fetch(route('admin.builder.media.list'), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!res.ok) throw new Error(String(res.status));
        items.value = await res.json();
    } catch {
        failed.value = true;
    } finally {
        loading.value = false;
    }
});
function pick(i: Item) {
    emit('pick', i);
    open.value = false;
}
</script>

<template>
    <div v-if="open" class="fixed inset-0 z-50 grid place-items-center bg-navy-900/60 p-4" role="dialog" aria-modal="true" aria-label="Choisir une image" @keydown.esc="open = false">
        <div class="card flex max-h-[85vh] w-full max-w-2xl flex-col gap-4 p-5">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-semibold text-navy">Choisir une image</h2>
                <button type="button" class="icon-btn" aria-label="Fermer" @click="open = false"><X class="size-5" aria-hidden="true" /></button>
            </div>
            <p v-if="loading" class="muted">Chargement…</p>
            <p v-else-if="failed" class="err-t" role="alert">Impossible de charger la médiathèque (droit « médiathèque » requis).</p>
            <p v-else-if="!items.length" class="muted">Aucune image. <Link :href="route('admin.builder.media.index')" class="underline">Ouvrir la médiathèque</Link> pour en téléverser.</p>
            <ul v-else class="grid flex-1 grid-cols-2 gap-3 overflow-y-auto sm:grid-cols-3">
                <li v-for="i in items" :key="i.id">
                    <button type="button" class="block w-full rounded-card border border-line p-1 text-left hover:border-gold focus-visible:border-gold" @click="pick(i)">
                        <img :src="i.url" :alt="i.alt ?? ''" class="aspect-[4/3] w-full rounded object-cover" loading="lazy" />
                        <span class="mt-1 block truncate text-[12px] muted">{{ i.name }}</span>
                    </button>
                </li>
            </ul>
        </div>
    </div>
</template>
