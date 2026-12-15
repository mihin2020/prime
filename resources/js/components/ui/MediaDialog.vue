<script setup lang="ts">
import { isImageUrl, isVideoFileUrl, videoEmbed } from '@/lib/video';
import { FileText, Film, Link2, Search, Upload, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

/** « Ajouter un média » : envoyer un fichier, reprendre un fichier déjà envoyé ou coller une adresse. */
export interface Media {
    kind: 'image' | 'video' | 'embed' | 'file';
    url: string;
    name: string;
    alt?: string | null;
}
interface Item { id: string; url: string; name: string; mime: string; alt: string | null }

const props = defineProps<{ uploadUrl?: string; listUrl?: string; accept?: string; help?: string }>();
const open = defineModel<boolean>('open', { required: true });
const emit = defineEmits<{ insert: [media: Media] }>();

const tab = ref<'upload' | 'library' | 'url'>('upload');
const items = ref<Item[]>([]);
const query = ref('');
const address = ref('');
const error = ref('');
const loading = ref(false);
const progress = ref<number | null>(null);
const over = ref(false);

const found = computed(() => items.value.filter((i) => i.name.toLowerCase().includes(query.value.trim().toLowerCase())));
const kindOf = (mime: string): Media['kind'] => (mime.startsWith('image/') ? 'image' : mime.startsWith('video/') ? 'video' : 'file');
const embed = computed(() => videoEmbed(address.value));

/** Un `<dialog>` modal natif passe au-dessus de tout : la boîte doit alors s'ouvrir à l'intérieur de celui-ci. */
const target = ref<string | HTMLElement>('body');
watch(open, (v) => {
    if (!v) return;
    target.value = (document.querySelector('dialog[open]') as HTMLElement | null) ?? 'body';
    tab.value = props.uploadUrl ? 'upload' : 'url';
    address.value = '';
    error.value = '';
});
watch(tab, async (v) => {
    if (v !== 'library' || !props.listUrl) return;
    loading.value = true;
    error.value = '';
    try {
        const response = await fetch(props.listUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (!response.ok) throw new Error();
        items.value = await response.json();
    } catch {
        error.value = 'La médiathèque n’a pas pu être chargée.';
    } finally {
        loading.value = false;
    }
});

function done(media: Media) {
    emit('insert', media);
    open.value = false;
}
const choose = (i: Item) => done({ kind: kindOf(i.mime), url: i.url, name: i.name, alt: i.alt });

function send(file: File | undefined) {
    if (!file || !props.uploadUrl || progress.value !== null) return;
    error.value = '';
    progress.value = 0;
    const body = new FormData();
    body.append('file', file);
    const request = new XMLHttpRequest();
    request.open('POST', props.uploadUrl);
    request.setRequestHeader('Accept', 'application/json');
    request.setRequestHeader('X-XSRF-TOKEN', decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? ''));
    request.upload.onprogress = (e) => e.lengthComputable && (progress.value = Math.round((e.loaded / e.total) * 100));
    const fail = (message?: string) => (error.value = message ?? 'Le fichier n’a pas pu être envoyé (il est peut-être trop lourd).');
    request.onload = () => {
        progress.value = null;
        let data: any = null;
        try {
            data = JSON.parse(request.responseText);
        } catch {
            /* réponse non lisible : message général ci-dessous */
        }
        if (request.status >= 300 || !data?.url) return fail(Object.values<string[]>(data?.errors ?? {})[0]?.[0]);
        choose(data as Item);
    };
    request.onerror = () => {
        progress.value = null;
        fail();
    };
    request.send(body);
}

function fromAddress() {
    const url = address.value.trim();
    if (!/^(https?:\/\/|\/)/i.test(url)) return (error.value = 'Collez une adresse qui commence par https://');
    const name = decodeURIComponent(url.split(/[?#]/)[0].split('/').filter(Boolean).pop() ?? url);
    if (embed.value) return done({ kind: 'embed', url: embed.value, name: 'Vidéo' });
    done({ kind: isImageUrl(url) ? 'image' : isVideoFileUrl(url) ? 'video' : 'file', url, name });
}
</script>

<template>
    <Teleport :to="target">
        <div v-if="open" data-bb-ui class="fixed inset-0 z-[80] grid place-items-center bg-navy-900/60 p-4" role="dialog" aria-modal="true" aria-label="Ajouter un média" @keydown.esc.stop.prevent="open = false" @click.self="open = false">
            <div class="flex h-[min(620px,90vh)] w-full max-w-3xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-line px-5 py-3">
                    <h2 class="text-lg font-semibold text-navy">Ajouter un média</h2>
                    <button type="button" class="icon-btn" aria-label="Fermer" @click="open = false"><X class="size-5" aria-hidden="true" /></button>
                </div>
                <div class="flex gap-1 border-b border-line px-4" role="tablist">
                    <template v-for="t in ([['upload', 'Téléverser', !!uploadUrl], ['library', 'Médiathèque', !!listUrl], ['url', 'Depuis une adresse', true]] as const)" :key="t[0]">
                        <button v-if="t[2]" type="button" role="tab" class="cursor-pointer border-0 border-b-2 bg-transparent px-3 py-2.5 text-sm font-semibold" :class="tab === t[0] ? 'border-gold text-navy' : 'border-transparent text-muted'" :aria-selected="tab === t[0]" @click="tab = t[0]">{{ t[1] }}</button>
                    </template>
                </div>
                <div class="min-h-0 flex-1 overflow-y-auto p-5">
                    <p v-if="error" class="mb-3 rounded-xl bg-err-bg px-3 py-2 text-sm text-err" role="alert">{{ error }}</p>

                    <label v-if="tab === 'upload'" class="flex h-full min-h-56 cursor-pointer flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed p-6 text-center" :class="over ? 'border-gold bg-gold-50' : 'border-line bg-soft'" @dragover.prevent="over = true" @dragleave="over = false" @drop.prevent="over = false; send($event.dataTransfer?.files[0])">
                        <Upload class="size-8 text-navy" aria-hidden="true" />
                        <span v-if="progress === null" class="font-semibold text-navy">Déposez un fichier ici ou cliquez pour le choisir</span>
                        <span v-else class="font-semibold text-navy" role="status">Envoi en cours : {{ progress }} %</span>
                        <progress v-if="progress !== null" class="h-2 w-64" :value="progress" max="100" />
                        <span class="text-[12px] muted">{{ help ?? 'Image, vidéo MP4 ou WebM, PDF' }}</span>
                        <input type="file" class="sr-only" :accept="accept ?? 'image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,application/pdf'" :disabled="progress !== null" @change="send(($event.target as HTMLInputElement).files?.[0]); ($event.target as HTMLInputElement).value = ''" />
                    </label>

                    <template v-else-if="tab === 'library'">
                        <div class="relative mb-3">
                            <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                            <input v-model="query" type="search" class="input pl-9" placeholder="Rechercher un média" aria-label="Rechercher un média" />
                        </div>
                        <p v-if="loading" class="muted">Chargement…</p>
                        <p v-else-if="!found.length" class="muted">Aucun média pour le moment. Envoyez-en un dans l’onglet « Téléverser ».</p>
                        <ul v-else class="m-0 grid list-none grid-cols-2 gap-3 p-0 sm:grid-cols-4">
                            <li v-for="i in found" :key="i.id">
                                <button type="button" class="block w-full cursor-pointer rounded-xl border border-line bg-white p-1 text-left hover:border-gold" @click="choose(i)">
                                    <img v-if="kindOf(i.mime) === 'image'" :src="i.url" :alt="i.alt ?? ''" class="aspect-square w-full rounded-lg object-cover" loading="lazy" />
                                    <span v-else class="grid aspect-square w-full place-items-center rounded-lg bg-navy-50 text-navy"><component :is="kindOf(i.mime) === 'video' ? Film : FileText" class="size-9" aria-hidden="true" /></span>
                                    <span class="mt-1 block truncate text-[12px] muted">{{ i.name }}</span>
                                </button>
                            </li>
                        </ul>
                    </template>

                    <form v-else class="flex flex-col gap-3" @submit.prevent.stop="fromAddress">
                        <label class="text-sm font-medium" for="media-url">Adresse du média</label>
                        <div class="flex gap-2">
                            <input id="media-url" v-model="address" class="input min-w-0 flex-1" inputmode="url" placeholder="https://www.youtube.com/watch?v=…" />
                            <button type="submit" class="btn btn-navy"><Link2 class="size-4" aria-hidden="true" /> Insérer</button>
                        </div>
                        <p class="text-[12px] muted">Une adresse YouTube ou Vimeo affiche la vidéo. Une adresse d’image ou de vidéo MP4 l’affiche aussi ; toute autre adresse devient un lien.</p>
                        <iframe v-if="embed" :src="embed" title="Aperçu de la vidéo" class="aspect-video w-full rounded-xl border-0" allowfullscreen />
                        <img v-else-if="isImageUrl(address)" :src="address" alt="" class="max-h-64 self-start rounded-xl" />
                    </form>
                </div>
            </div>
        </div>
    </Teleport>
</template>
