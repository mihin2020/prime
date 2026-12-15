<script setup lang="ts">
import { videoEmbed } from '@/lib/video';
import { Bold, Heading2, ImagePlus, Italic, Link2, List, ListOrdered, Quote, RemoveFormatting, Trash2, Unlink } from 'lucide-vue-next';
import { nextTick, onMounted, ref, watch } from 'vue';
import MediaDialog, { type Media } from './MediaDialog.vue';

/**
 * Éditeur de texte riche ; le HTML est filtré par le serveur (Purify) à l'enregistrement.
 * Une adresse YouTube ou Vimeo collée ou ajoutée comme lien affiche directement la vidéo.
 */
const model = defineModel<string>({ required: true });
defineProps<{
    id: string;
    label: string;
    /** Adresse d'envoi des fichiers ; sans elle, « Ajouter un média » ne propose que les adresses. */
    uploadUrl?: string;
    /** Adresse de la liste des fichiers déjà envoyés. */
    listUrl?: string;
    accept?: string;
    help?: string;
}>();

const box = ref<HTMLDivElement | null>(null);
const media = ref(false);
const linking = ref(false);
const link = ref('');
const linkError = ref('');
const linkInput = ref<HTMLInputElement | null>(null);
const selected = ref<HTMLElement | null>(null);
let saved: Range | null = null;

const tools = [
    { cmd: 'bold', icon: Bold, label: 'Gras' },
    { cmd: 'italic', icon: Italic, label: 'Italique' },
    { cmd: 'formatBlock', value: 'h3', icon: Heading2, label: 'Intertitre' },
    { cmd: 'insertUnorderedList', icon: List, label: 'Liste à puces' },
    { cmd: 'insertOrderedList', icon: ListOrdered, label: 'Liste numérotée' },
    { cmd: 'formatBlock', value: 'blockquote', icon: Quote, label: 'Encadré' },
    { cmd: 'unlink', icon: Unlink, label: 'Retirer le lien' },
    { cmd: 'removeFormat', icon: RemoveFormatting, label: 'Effacer la mise en forme' },
];

const sync = () => (model.value = box.value?.innerHTML ?? '');
function run(t: (typeof tools)[number]) {
    box.value?.focus();
    document.execCommand(t.cmd, false, t.value);
    sync();
}

/** La fenêtre de média ou de lien prend le curseur : on retient où insérer. */
function remember() {
    const sel = window.getSelection();
    saved = sel?.rangeCount && box.value?.contains(sel.anchorNode) ? sel.getRangeAt(0).cloneRange() : null;
}
function restore() {
    box.value?.focus();
    const sel = window.getSelection();
    if (!sel) return;
    sel.removeAllRanges();
    if (saved) sel.addRange(saved);
    else {
        const end = document.createRange();
        end.selectNodeContents(box.value!);
        end.collapse(false);
        sel.addRange(end);
    }
}

const element = <K extends keyof HTMLElementTagNameMap>(tag: K, attrs: Record<string, string> = {}) => {
    const el = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => el.setAttribute(k, v));
    return el;
};

/** Place un bloc (image, vidéo) après le paragraphe courant, suivi d'une ligne vide pour continuer d'écrire. */
function insertBlock(node: HTMLElement) {
    restore();
    const sel = window.getSelection()!;
    let line: Node | null = sel.anchorNode;
    while (line && line.parentNode !== box.value) line = line.parentNode;
    if (line) (line as ChildNode).after(node);
    else box.value!.append(node);
    if (line instanceof HTMLElement && !line.textContent?.trim() && !line.querySelector('img,iframe,video')) line.remove();
    const next = element('p');
    next.append(element('br'));
    node.after(next);
    const range = document.createRange();
    range.setStart(next, 0);
    sel.removeAllRanges();
    sel.addRange(range);
    remember();
    sync();
}

function embedFigure(src: string) {
    const figure = element('figure', { class: 'media-embed' });
    figure.append(element('iframe', { src, title: 'Vidéo', allowfullscreen: 'allowfullscreen', width: '560', height: '315' }));
    return figure;
}

function insert(m: Media) {
    if (m.kind === 'embed') return insertBlock(embedFigure(m.url));
    if (m.kind === 'video') {
        const figure = element('figure', { class: 'media-embed' });
        figure.append(element('video', { src: m.url, controls: 'controls', preload: 'metadata' }));
        return insertBlock(figure);
    }
    if (m.kind === 'image') {
        const figure = element('figure', { class: 'media-image' });
        figure.append(element('img', { src: m.url, alt: m.alt || m.name.replace(/\.[^.]+$/, '') }));
        return insertBlock(figure);
    }
    addLink(m.url, m.name);
}

function addLink(url: string, text: string) {
    restore();
    const sel = window.getSelection()!;
    if (sel.isCollapsed) {
        const a = element('a', { href: url });
        a.textContent = text;
        const range = sel.getRangeAt(0);
        range.insertNode(a);
        range.setStartAfter(a);
        range.collapse(true);
        sel.removeAllRanges();
        sel.addRange(range);
    } else document.execCommand('createLink', false, url);
    remember();
    sync();
}

async function openLink() {
    remember();
    link.value = '';
    linkError.value = '';
    linking.value = true;
    await nextTick();
    linkInput.value?.focus();
}
function applyLink() {
    const url = link.value.trim();
    if (!/^(https?:\/\/|mailto:|tel:|\/(?!\/))/i.test(url)) return (linkError.value = 'Collez une adresse qui commence par https://');
    linking.value = false;
    const video = videoEmbed(url);
    if (video) insertBlock(embedFigure(video));
    else addLink(url, url);
}

function paste(e: ClipboardEvent) {
    // Collage en texte brut : évite d'importer la mise en forme d'un autre document.
    e.preventDefault();
    const text = e.clipboardData?.getData('text/plain') ?? '';
    const video = /^\S+$/.test(text.trim()) ? videoEmbed(text) : null;
    if (video) {
        remember();
        return insertBlock(embedFigure(video));
    }
    document.execCommand('insertText', false, text);
    sync();
}
/** Une adresse de vidéo tapée seule sur sa ligne se transforme à la validation. */
function enter(e: KeyboardEvent) {
    const node = window.getSelection()?.anchorNode;
    const video = node?.nodeType === Node.TEXT_NODE ? videoEmbed(node.textContent) : null;
    if (!video || !node || /\s/.test(node.textContent!.trim())) return;
    e.preventDefault();
    node.textContent = '';
    remember();
    insertBlock(embedFigure(video));
}

/** Cliquer sur une image ou une vidéo la sélectionne pour pouvoir la retirer. */
function pick(e: MouseEvent) {
    selected.value?.removeAttribute('data-picked');
    const target = e.target as HTMLElement;
    selected.value = target.closest<HTMLElement>('figure') ?? (target.tagName === 'IMG' ? target : null);
    selected.value?.setAttribute('data-picked', '');
}
function removeSelected() {
    selected.value?.remove();
    selected.value = null;
    sync();
}

const load = (html: string) => {
    selected.value = null;
    box.value!.innerHTML = html ?? '';
};
onMounted(() => load(model.value));
watch(model, (v) => {
    if (box.value && v !== box.value.innerHTML) load(v);
});
</script>

<template>
    <div class="field">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span :id="`${id}-l`" class="lbl">{{ label }}</span>
            <button type="button" class="btn btn-ghost btn-sm" @mousedown.prevent="remember" @click="media = true"><ImagePlus class="size-4" aria-hidden="true" /> Ajouter un média</button>
        </div>
        <div class="overflow-hidden rounded-xl border border-line bg-white focus-within:border-navy">
            <div class="flex flex-wrap items-center gap-1 border-b border-line bg-soft p-1.5" role="toolbar" :aria-label="`Mise en forme : ${label}`">
                <button v-for="t in tools.slice(0, 6)" :key="t.label" type="button" class="icon-btn size-8 border-0" :title="t.label" :aria-label="t.label" @mousedown.prevent @click="run(t)">
                    <component :is="t.icon" class="size-4" aria-hidden="true" />
                </button>
                <button type="button" class="icon-btn size-8 border-0" title="Ajouter un lien" aria-label="Ajouter un lien" :aria-expanded="linking" @mousedown.prevent @click="openLink"><Link2 class="size-4" aria-hidden="true" /></button>
                <button v-for="t in tools.slice(6)" :key="t.label" type="button" class="icon-btn size-8 border-0" :title="t.label" :aria-label="t.label" @mousedown.prevent @click="run(t)">
                    <component :is="t.icon" class="size-4" aria-hidden="true" />
                </button>
                <button v-if="selected" type="button" class="btn btn-ghost btn-sm !text-err ml-auto" @click="removeSelected"><Trash2 class="size-3.5" aria-hidden="true" /> Retirer le média</button>
            </div>
            <div v-if="linking" class="flex flex-wrap items-center gap-2 border-b border-line bg-gold-50 p-2">
                <input ref="linkInput" v-model="link" class="input min-w-0 flex-1" inputmode="url" placeholder="Collez le lien (page, YouTube, Vimeo…)" aria-label="Adresse du lien" @keydown.enter.prevent="applyLink" @keydown.esc.stop="linking = false" />
                <button type="button" class="btn btn-navy btn-sm" @click="applyLink">Ajouter</button>
                <button type="button" class="btn btn-ghost btn-sm" @click="linking = false">Annuler</button>
                <span v-if="linkError" class="err-t w-full" role="alert">{{ linkError }}</span>
            </div>
            <div
                :id="id" ref="box" class="rich max-h-[60vh] min-h-48 overflow-y-auto px-3.5 py-3 text-sm leading-relaxed outline-none" contenteditable="true" role="textbox" aria-multiline="true" :aria-labelledby="`${id}-l`"
                @input="sync" @paste="paste" @keydown.enter="enter" @click="pick"
            />
        </div>
        <span class="help">Collez un lien YouTube ou Vimeo : la vidéo s’affiche toute seule.</span>
        <MediaDialog v-model:open="media" :upload-url="uploadUrl" :list-url="listUrl" :accept="accept" :help="help" @insert="insert" />
    </div>
</template>

<style scoped>
.rich :deep(h3) { font-size: 18px; font-weight: 600; margin: 10px 0 6px; }
.rich :deep(ul) { list-style: disc; padding-left: 20px; }
.rich :deep(ol) { list-style: decimal; padding-left: 20px; }
.rich :deep(blockquote) { margin: 8px 0; padding: 10px 14px; border-left: 3px solid var(--color-gold); background: var(--color-gold-50); }
.rich :deep(img) { max-width: 100%; height: auto; border-radius: 10px; margin: 8px 0; }
.rich :deep(a) { text-decoration: underline; }
.rich :deep(figure) { cursor: pointer; max-width: 460px; }
.rich :deep(iframe), .rich :deep(video) { pointer-events: none; }
.rich :deep([data-picked]) { outline: 3px solid var(--color-gold); outline-offset: 2px; }
</style>
