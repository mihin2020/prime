<script setup lang="ts">
import ConstructeurTabs from '@/components/constructeur/ConstructeurTabs.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm, Link } from '@inertiajs/vue3';
import { FileText, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

interface Item { id: string; url: string; name: string; mime: string; size: number; alt: string | null; is_image: boolean }
interface Paginated { data: Item[]; links: { url: string | null; label: string; active: boolean }[] }
const props = defineProps<{ media: Paginated; filters: { q: string } }>();
const form = useForm<{ file: File | null; alt: string }>({ file: null, alt: '' });
const q = ref(props.filters.q);
const input = ref<HTMLInputElement | null>(null);
const err = (k: string) => (form.errors as Record<string, string>)[k];
const size = (n: number) => (n > 1_048_576 ? `${(n / 1_048_576).toFixed(1)} Mo` : `${Math.ceil(n / 1024)} Ko`);

function upload() {
    form.post(route('admin.builder.media.store'), { forceFormData: true, preserveScroll: true, onSuccess: () => { form.reset(); if (input.value) input.value.value = ''; } });
}
function remove(m: Item) {
    if (confirm(`Supprimer « ${m.name} » ?`)) router.delete(route('admin.builder.media.destroy', m.id), { preserveScroll: true });
}
const search = () => router.get(route('admin.builder.media.index'), { q: q.value }, { preserveState: true });
</script>

<template>
    <AppLayout space="admin" title="Médiathèque" active="builder">
        <ConstructeurTabs current="media" />
        <form class="card mb-6 grid gap-3 p-4 md:grid-cols-[1fr_1fr_auto]" novalidate @submit.prevent="upload">
            <div class="field"><label for="m-file">Fichier (JPG, PNG, WebP, SVG ou PDF, 5 Mo max.)</label><input id="m-file" ref="input" type="file" class="input" accept=".jpg,.jpeg,.png,.webp,.svg,.pdf" @change="form.file = ($event.target as HTMLInputElement).files?.[0] ?? null" /><span v-if="err('file')" class="err-t" role="alert">{{ err('file') }}</span></div>
            <div class="field"><label for="m-alt">Texte alternatif (obligatoire pour une image)</label><input id="m-alt" v-model="form.alt" class="input" maxlength="190" /><span v-if="err('alt')" class="err-t" role="alert">{{ err('alt') }}</span></div>
            <button type="submit" class="btn btn-navy self-end" :disabled="form.processing || !form.file">Téléverser</button>
        </form>
        <form class="mb-4 flex gap-2" role="search" @submit.prevent="search">
            <label class="sr-only" for="m-q">Rechercher</label>
            <input id="m-q" v-model="q" type="search" class="input max-w-xs" placeholder="Rechercher un fichier…" />
            <button type="submit" class="btn btn-ghost btn-sm">Rechercher</button>
        </form>
        <ul class="grid grid-cols-2 gap-4 md:grid-cols-4 xl:grid-cols-6">
            <li v-for="m in media.data" :key="m.id" class="card flex flex-col gap-1 p-2 text-[12px]">
                <img v-if="m.is_image" :src="m.url" :alt="m.alt ?? ''" class="aspect-[4/3] w-full rounded object-cover" loading="lazy" />
                <div v-else class="grid aspect-[4/3] place-items-center rounded bg-navy-50"><FileText class="size-8 text-navy" aria-hidden="true" /></div>
                <b class="truncate">{{ m.name }}</b>
                <span class="muted">{{ size(m.size) }}</span>
                <input :value="m.url" class="input !h-7 !text-[11px]" readonly :aria-label="`Adresse de ${m.name}`" @focus="($event.target as HTMLInputElement).select()" />
                <button type="button" class="btn btn-ghost btn-sm !text-err" @click="remove(m)"><Trash2 class="size-3.5" aria-hidden="true" /> Supprimer</button>
            </li>
        </ul>
        <p v-if="!media.data.length" class="py-10 text-center muted">Aucun fichier.</p>
        <nav v-if="media.links.length > 3" class="mt-4 flex flex-wrap gap-1" aria-label="Pagination">
            <template v-for="l in media.links" :key="l.label"><Link v-if="l.url" :href="l.url" class="btn btn-sm" :class="l.active ? 'btn-navy' : 'btn-ghost'">{{ l.label.replace('&laquo;', '«').replace('&raquo;', '»') }}</Link></template>
        </nav>
    </AppLayout>
</template>
