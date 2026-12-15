<script setup lang="ts">
import { BLOCK_MAP, BLOCKS, MAX_DEPTH, STYLE_GROUPS, blockSummary, cloneBlock, newBlock, normalize, type Block, type FieldDef } from '@/components/constructeur/blocks';
import FieldInput from '@/components/constructeur/FieldInput.vue';
import type { FormDef } from '@/components/constructeur/FormBlock.vue';
import { READY_SECTIONS } from '@/components/constructeur/sections';
import FlashToasts from '@/components/ui/FlashToasts.vue';
import MediaDialog, { type Media } from '@/components/ui/MediaDialog.vue';
import { formatDate } from '@/lib/format';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft, ChevronDown, ExternalLink, Eye, EyeOff, History, Laptop, ListTree, Plus, Redo2, RotateCcw, Search, Settings, Smartphone, Tablet, Trash2, Undo2, X,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';

/** Éditeur visuel plein écran : palette à gauche, page réelle au centre, structure à droite. */
interface PageMeta {
    id: string; title: string; slug: string; status: string; status_label: string; seo_title: string | null; seo_description: string | null; seo_image: string | null;
    publish_at: string | null; updated_at: string | null; has_unpublished: boolean; public_url: string | null; system: string | null; region: string;
}
interface Version { number: number; note: string | null; title: string; author: string | null; created_at: string | null; preview_url: string }
type Template = { id: string; name: string; blocks: Block[] };
type Part = { texts: string[]; images: string[]; links: string[] };
type Device = 'desktop' | 'tablet' | 'mobile';

const props = defineProps<{
    page: PageMeta; blocks: Block[]; versions: Version[]; previewUrl: string; canvasUrl: string; templates: Template[];
    forms: FormDef[]; feeds: Record<string, Record<string, any>[]>; canHtml: boolean; canPublish: boolean; canManage: boolean;
}>();

const mediaStore = route().has('admin.builder.media.store') ? route('admin.builder.media.store') : undefined;
const mediaList = route().has('admin.builder.media.list') ? route('admin.builder.media.list') : undefined;
const formMap = Object.fromEntries(props.forms.map((f) => [f.id, f]));

const copyOf = <T,>(v: T): T => JSON.parse(JSON.stringify(v));
const blocks = ref<Block[]>(normalize(copyOf(props.blocks)));
const selectedId = ref<string | null>(null);
const parts = reactive<Record<string, Part>>({});
const device = ref<Device>('desktop');
const panel = ref<'content' | 'style' | 'advanced'>('content');
const palette = ref<'widgets' | 'models'>('widgets');
const filter = ref('');
const structure = ref(false);
const dialog = ref<'settings' | 'versions' | 'publish' | null>(null);
const templates = ref<Template[]>(copyOf(props.templates));
const meta = reactive({ title: props.page.title, slug: props.page.slug, seo_title: props.page.seo_title ?? '', seo_description: props.page.seo_description ?? '', seo_image: props.page.seo_image ?? '' });
const publishAt = ref('');
const saveState = ref<'saved' | 'dirty' | 'saving' | 'error'>('saved');
const errorText = ref('');
const notice = ref('');

// ---------------------------------------------------------------- Arbre

type Found = { block: Block; list: Block[]; index: number; parent: Block | null; depth: number };
function find(id: string | null, list = blocks.value, parent: Block | null = null, depth = 0): Found | null {
    if (!id) return null;
    for (let index = 0; index < list.length; index++) {
        const block = list[index];
        if (block.id === id) return { block, list, index, parent, depth };
        const inside = find(id, block.children ?? [], block, depth + 1);
        if (inside) return inside;
    }
    return null;
}
const selected = computed(() => find(selectedId.value)?.block ?? null);
const def = computed(() => (selected.value ? BLOCK_MAP[selected.value.type] : null));
const height = (b: Block): number => 1 + Math.max(0, ...(b.children ?? []).map(height));

const tree = computed(() => {
    const out: { block: Block; depth: number }[] = [];
    const walk = (list: Block[], depth: number) => list.forEach((block) => {
        out.push({ block, depth });
        walk(block.children ?? [], depth + 1);
    });
    walk(blocks.value, 0);
    return out;
});
const label = (b: Block) => (b.type === 'page_part' ? b.props.name || `Section ${Number(b.props.part) + 1}` : (BLOCK_MAP[b.type]?.label ?? b.type));

// ---------------------------------------------------------------- Historique

const past = ref<string[]>([]);
const future = ref<string[]>([]);
let lastKey = '';
let lastAt = 0;

/** Toute modification passe ici : une frappe continue ne compte que pour une étape d'annulation. */
function change(mutate: () => void, key = '') {
    if (!props.canManage) return;
    const now = Date.now();
    if (!key || key !== lastKey || now - lastAt > 900) {
        past.value.push(JSON.stringify(blocks.value));
        if (past.value.length > 80) past.value.shift();
        future.value = [];
    }
    lastKey = key;
    lastAt = now;
    mutate();
    touched();
}
function travel(from: string[], to: string[]) {
    const state = from.pop();
    if (!state) return;
    to.push(JSON.stringify(blocks.value));
    blocks.value = JSON.parse(state);
    lastKey = '';
    if (!find(selectedId.value)) selectedId.value = null;
    touched(true);
}
const undo = () => travel(past.value, future.value);
const redo = () => travel(future.value, past.value);

// ---------------------------------------------------------------- Aperçu

const frame = ref<HTMLIFrameElement | null>(null);
const stage = ref<HTMLElement | null>(null);
const size = reactive({ w: 1200, h: 700 });
const frameStyle = computed(() => {
    const width = device.value === 'mobile' ? 390 : device.value === 'tablet' ? 820 : Math.max(1200, size.w);
    const scale = Math.min(1, size.w / width);
    return { width: `${width}px`, height: `${size.h / scale}px`, transform: `scale(${scale})`, left: `${Math.max(0, (size.w - width * scale) / 2)}px` };
});
let observer: ResizeObserver | null = null;

const tell = (data: Record<string, any>) => frame.value?.contentWindow?.postMessage({ from: 'bb-editor', ...copyOf(data) }, window.location.origin);
const sync = (refresh = false) => tell({ type: 'state', blocks: blocks.value, selected: selectedId.value, feeds: props.feeds, forms: formMap, refresh });

function touched(refresh = false) {
    saveState.value = 'dirty';
    sync(refresh);
    schedule();
}

function select(id: string | null, reveal = false) {
    selectedId.value = id;
    panel.value = 'content';
    sync(true);
    if (reveal && id) tell({ type: 'reveal', id });
}

// ---------------------------------------------------------------- Ajout, déplacement, suppression

/** Place des blocs dans un conteneur (ou au premier niveau), avant `before` ou à la fin. */
function insert(list: Block[], parent: string | null, slot: number, before: string | null): boolean {
    const host = parent ? find(parent) : null;
    if (parent && (!host || !BLOCK_MAP[host.block.type]?.container)) return false;
    if (host && (list.some((b) => b.type === 'page_part') || host.depth + Math.max(...list.map(height)) > MAX_DEPTH)) {
        notice.value = 'Ce bloc ne peut pas être placé à cet endroit.';
        return false;
    }
    const target = host ? (host.block.children ??= []) : blocks.value;
    if (host) list.forEach((b) => (b.slot = slot));
    else list.forEach((b) => delete b.slot);
    const at = before ? target.findIndex((b) => b.id === before) : -1;
    target.splice(at < 0 ? target.length : at, 0, ...list);
    return true;
}

/** Clic sur un élément de la palette : dans le conteneur choisi, sinon après le bloc choisi, sinon à la fin. */
function add(list: Block[]) {
    const current = find(selectedId.value);
    let parent: string | null = null;
    let slot = 0;
    let before: string | null = null;
    if (current && BLOCK_MAP[current.block.type]?.container) parent = current.block.id;
    else if (current) {
        parent = current.parent?.id ?? null;
        slot = Number(current.block.slot ?? 0);
        before = current.list[current.index + 1]?.id ?? null;
    }
    change(() => insert(list, parent, slot, before));
    if (find(list[0].id)) select(list[0].id, true);
}

function fresh(payload: { type?: string; template?: string; ready?: number }): Block[] | null {
    if (payload.type && BLOCK_MAP[payload.type]) return [newBlock(payload.type)];
    if (payload.ready !== undefined) return READY_SECTIONS[payload.ready]?.build() ?? null;
    const template = templates.value.find((t) => t.id === payload.template);
    return template ? normalize(template.blocks).map(cloneBlock) : null;
}

function onDrop(data: { payload: Record<string, any>; parent: string | null; slot: number; before: string | null }) {
    if (!data.payload.id) {
        const list = fresh(data.payload);
        if (!list) return;
        change(() => insert(list, data.parent, data.slot, data.before));
        if (find(list[0].id)) select(list[0].id);
        return;
    }
    const moved = find(data.payload.id);
    if (!moved || data.before === moved.block.id || (data.parent && (data.parent === moved.block.id || find(data.parent, moved.block.children ?? [])))) return;
    change(() => {
        const origin = { list: moved.list, index: moved.index, slot: moved.block.slot };
        moved.list.splice(moved.index, 1);
        if (!insert([moved.block], data.parent, data.slot, data.before)) {
            moved.block.slot = origin.slot;
            origin.list.splice(origin.index, 0, moved.block);
        }
    });
}

function duplicate(id = selectedId.value) {
    const found = find(id);
    if (!found || found.block.type === 'page_part') return;
    const clone = cloneBlock(found.block);
    change(() => found.list.splice(found.index + 1, 0, clone));
    select(clone.id, true);
}

/** Une section d'origine n'est jamais perdue : elle est masquée et peut être réaffichée. */
function remove(id = selectedId.value) {
    const found = find(id);
    if (!found) return;
    if (found.block.type === 'page_part') return change(() => (found.block.hidden = !found.block.hidden));
    change(() => found.list.splice(found.index, 1));
    if (!find(selectedId.value)) select(null);
}

function shift(id: string, d: number) {
    const found = find(id);
    if (!found) return;
    const same = found.list.filter((b) => Number(b.slot ?? 0) === Number(found.block.slot ?? 0));
    const other = same[same.indexOf(found.block) + d];
    if (!other) return;
    change(() => {
        const j = found.list.indexOf(other);
        found.list[found.index] = other;
        found.list[j] = found.block;
    });
}

const toggle = (b: Block) => change(() => (b.hidden = !b.hidden));

const CLIP = 'bb-clipboard';
function copySelected() {
    if (selected.value && selected.value.type !== 'page_part') {
        localStorage.setItem(CLIP, JSON.stringify(selected.value));
        notice.value = 'Bloc copié.';
    }
}
function paste() {
    try {
        const block = JSON.parse(localStorage.getItem(CLIP) ?? 'null');
        if (block && BLOCK_MAP[block.type]) add([cloneBlock(normalize([block])[0])]);
    } catch {
        /* rien à coller */
    }
}

// ---------------------------------------------------------------- Réglages

const setProp = (key: string, value: unknown) => {
    const b = selected.value;
    if (b) change(() => (b.props[key] = value), `${b.id}.${key}`);
};
/** Les réglages par écran sont enregistrés à part pour la tablette et le mobile. */
const styleKey = (f: FieldDef) => (f.responsive && device.value !== 'desktop' ? `${f.key}_${device.value[0]}` : f.key);
const styleValue = (f: FieldDef) => {
    const v = selected.value?.style[styleKey(f)];
    return ['desktop', 'tablet', 'mobile'].includes(f.key) ? v !== false : v;
};
function setStyle(f: FieldDef, value: unknown) {
    const b = selected.value;
    if (!b) return;
    const key = styleKey(f);
    change(() => {
        if (value === '' || value === null) delete b.style[key];
        else b.style[key] = value;
    }, `${b.id}.${key}`);
}
const styleGroups = computed(() => STYLE_GROUPS.filter((g) => g.tab === panel.value));
const used = (fields: FieldDef[]) => fields.some((f) => selected.value?.style[styleKey(f)] !== undefined);

function setPath(id: string, path: string, value: string) {
    const b = find(id)?.block;
    if (!b) return;
    const keys = path.split('.');
    change(() => {
        let target: any = b.props;
        for (const k of keys.slice(0, -1)) target = target?.[k];
        if (target) target[keys[keys.length - 1]] = value;
    });
}

// ---------------------------------------------------------------- Sections d'origine

type Kind = 'texts' | 'images' | 'links';
const replacement = (b: Block, kind: Kind, from: string): string | undefined => (b.props[kind] as { from: string; to: string }[] | undefined)?.find((r) => r.from === from)?.to;
function replace(id: string, kind: Kind, from: string, to: string | null) {
    const b = find(id)?.block;
    if (!b) return;
    change(() => {
        const rest = ((b.props[kind] ?? []) as { from: string; to: string }[]).filter((r) => r.from !== from);
        b.props[kind] = to === null || to === from ? rest : [...rest, { from, to }];
    }, `${id}.${kind}.${from}`);
}
const picking = ref(false);
let pickFor: { id: string; from: string } | null = null;
function pickImage(id: string, from: string) {
    pickFor = { id, from };
    picking.value = true;
}
const picked = (m: Media) => pickFor && replace(pickFor.id, 'images', pickFor.from, m.url);

// ---------------------------------------------------------------- Messages de l'aperçu

function onMessage(e: MessageEvent) {
    const data = e.data;
    if (e.origin !== window.location.origin || e.source !== frame.value?.contentWindow || data?.from !== 'bb-canvas') return;
    if (data.type === 'ready') {
        // Première ouverture d'une page du site : l'aperçu la décrit par ses sections d'origine.
        if (!blocks.value.length && data.blocks?.length) blocks.value = normalize(data.blocks);
        sync(true);
    }
    if (data.type === 'select') {
        if (selectedId.value !== data.id) panel.value = 'content';
        selectedId.value = data.id;
        sync();
    }
    if (data.type === 'partContent') parts[data.id] = { texts: data.texts, images: data.images, links: data.links };
    if (data.type === 'partText') replace(data.id, 'texts', data.from, data.to);
    if (data.type === 'partImage') pickImage(data.id, data.from);
    if (data.type === 'input') setPath(data.id, data.path, data.value);
    if (data.type === 'drop') onDrop(data);
    if (data.type === 'action') {
        if (data.name === 'duplicate') duplicate(data.id);
        if (data.name === 'delete') remove(data.id);
        if (data.name === 'up') shift(data.id, -1);
        if (data.name === 'down') shift(data.id, 1);
        if (data.name === 'parent') select(find(data.id)?.parent?.id ?? null);
    }
    if (data.type === 'key') shortcut(data.key, data.ctrl, data.shift);
}

function shortcut(key: string, ctrl: boolean, shiftKey: boolean): boolean {
    if (ctrl && key === 'z') shiftKey ? redo() : undo();
    else if (ctrl && key === 'y') redo();
    else if (ctrl && key === 's') save();
    else if (ctrl && key === 'c') copySelected();
    else if (ctrl && key === 'v') paste();
    else if (ctrl && key === 'd') duplicate();
    else if (key === 'delete') remove();
    else if (key === 'escape') dialog.value ? (dialog.value = null) : select(null);
    else return false;
    return true;
}
function onKey(e: KeyboardEvent) {
    const t = e.target as HTMLElement;
    const typing = t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName);
    const key = e.key.toLowerCase();
    const ctrl = e.ctrlKey || e.metaKey;
    if (typing && !(ctrl && key === 's')) return;
    if (ctrl && key === 'c' && window.getSelection()?.toString()) return;
    if (shortcut(key, ctrl, e.shiftKey)) e.preventDefault();
}

// ---------------------------------------------------------------- Enregistrement

let timer: ReturnType<typeof setTimeout> | undefined;
let revision = 0;
function schedule() {
    revision++;
    clearTimeout(timer);
    if (props.canManage) timer = setTimeout(() => send(true), 2500);
}

function send(autosave: boolean, after?: () => void) {
    clearTimeout(timer);
    const sent = revision;
    saveState.value = 'saving';
    router.put(route('admin.builder.pages.update', props.page.id), { ...copyOf(meta), blocks: copyOf(blocks.value) as any, autosave }, {
        preserveState: true,
        preserveScroll: true,
        only: ['page', 'versions', 'flash', 'errors'],
        showProgress: !autosave,
        onSuccess: () => {
            saveState.value = sent === revision ? 'saved' : 'dirty';
            errorText.value = '';
            after?.();
        },
        onError: (errors) => {
            saveState.value = 'error';
            errorText.value = Object.values(errors)[0] ?? 'L’enregistrement a échoué.';
        },
    });
}
const save = () => props.canManage && send(false);

function publish(at = '') {
    dialog.value = null;
    send(false, () => router.post(route('admin.builder.pages.publish', props.page.id), { publish_at: at || null }, { preserveState: true, preserveScroll: true }));
}
function unpublish() {
    const message = props.page.system ? 'Remettre en ligne l’affichage d’origine ? Vos modifications restent en brouillon.' : 'Dépublier cette page ?';
    if (confirm(message)) router.post(route('admin.builder.pages.unpublish', props.page.id), {}, { preserveState: true, preserveScroll: true });
}
function destroy() {
    const message = props.page.system ? 'Effacer toutes vos modifications et leur historique, et revenir à la page d’origine ?' : 'Supprimer définitivement cette page et son historique ?';
    if (!confirm(message)) return;
    clearTimeout(timer);
    saveState.value = 'saved';
    router.delete(route('admin.builder.pages.destroy', props.page.id));
}
function restore(v: Version) {
    if (!confirm(`Remplacer le brouillon par la version ${v.number} ?`)) return;
    clearTimeout(timer);
    saveState.value = 'saved';
    router.post(route('admin.builder.pages.restore', [props.page.id, v.number]), {}, { preserveState: false });
}

// ---------------------------------------------------------------- Modèles enregistrés

const xsrf = () => decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
const headers = () => ({ Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': xsrf() });

async function saveTemplate() {
    const b = selected.value;
    if (!b) return;
    const name = prompt('Nom du modèle', label(b))?.trim();
    if (!name) return;
    const response = await fetch(route('admin.builder.templates.store'), { method: 'POST', headers: headers(), body: JSON.stringify({ name, blocks: [b] }) });
    const data = await response.json().catch(() => null);
    if (!response.ok) return void (notice.value = data?.message ?? 'Le modèle n’a pas pu être enregistré.');
    templates.value.unshift(data);
    notice.value = 'Modèle enregistré.';
}
async function dropTemplate(t: Template) {
    if (!confirm(`Supprimer le modèle « ${t.name} » ?`)) return;
    const response = await fetch(route('admin.builder.templates.destroy', t.id), { method: 'DELETE', headers: headers() });
    if (response.ok) templates.value = templates.value.filter((x) => x.id !== t.id);
}

// ---------------------------------------------------------------- Palette

const groups = computed(() => {
    const q = filter.value.trim().toLowerCase();
    const out: Record<string, typeof BLOCKS> = {};
    for (const b of BLOCKS) {
        if (b.internal || b.type === 'page_part' || (b.restricted && !props.canHtml) || (q && !b.label.toLowerCase().includes(q))) continue;
        (out[b.group] ??= []).push(b);
    }
    return out;
});
function drag(e: DragEvent, payload: Record<string, any>) {
    e.dataTransfer?.setData('text/plain', JSON.stringify({ bb: payload }));
}

// ---------------------------------------------------------------- Cycle de vie

watch(notice, (v) => v && setTimeout(() => (notice.value = ''), 3500));
watch(() => [meta.title, meta.slug, meta.seo_title, meta.seo_description, meta.seo_image], () => {
    saveState.value = 'dirty';
});
const beforeUnload = (e: BeforeUnloadEvent) => saveState.value !== 'saved' && e.preventDefault();

onMounted(() => {
    window.addEventListener('message', onMessage);
    window.addEventListener('keydown', onKey);
    window.addEventListener('beforeunload', beforeUnload);
    observer = new ResizeObserver(([entry]) => {
        size.w = entry.contentRect.width;
        size.h = entry.contentRect.height;
    });
    observer.observe(stage.value!);
});
onBeforeUnmount(() => {
    clearTimeout(timer);
    window.removeEventListener('message', onMessage);
    window.removeEventListener('keydown', onKey);
    window.removeEventListener('beforeunload', beforeUnload);
    observer?.disconnect();
});

const SAVE_LABEL = { saved: 'Enregistré', dirty: 'Modifications en cours', saving: 'Enregistrement…', error: 'Non enregistré' };
</script>

<template>
    <Head :title="`Éditeur · ${page.title}`" />
    <div class="flex h-screen flex-col overflow-hidden bg-soft">
        <!-- Barre supérieure -->
        <header class="flex flex-wrap items-center gap-2 border-b border-line bg-white px-3 py-2">
            <Link :href="route('admin.builder.pages.index')" class="icon-btn" aria-label="Retour aux pages"><ArrowLeft class="size-4" aria-hidden="true" /></Link>
            <div class="mr-auto min-w-0">
                <b class="block truncate text-sm text-navy">{{ meta.title }}</b>
                <span class="text-[11px]" :class="saveState === 'error' ? 'text-err' : 'muted'" role="status">{{ page.status_label }} · {{ SAVE_LABEL[saveState] }}<template v-if="page.has_unpublished"> · brouillon non publié</template></span>
            </div>

            <div class="flex gap-1" role="group" aria-label="Taille d’écran">
                <button v-for="d in ([['desktop', Laptop, 'Ordinateur'], ['tablet', Tablet, 'Tablette'], ['mobile', Smartphone, 'Mobile']] as const)" :key="d[0]" type="button" class="icon-btn" :class="device === d[0] ? '!border-navy bg-navy !text-white' : ''" :aria-pressed="device === d[0]" :title="d[2]" :aria-label="d[2]" @click="device = d[0]"><component :is="d[1]" class="size-4" aria-hidden="true" /></button>
            </div>
            <button type="button" class="icon-btn" title="Annuler (Ctrl+Z)" aria-label="Annuler" :disabled="!past.length" @click="undo"><Undo2 class="size-4" aria-hidden="true" /></button>
            <button type="button" class="icon-btn" title="Rétablir (Ctrl+Y)" aria-label="Rétablir" :disabled="!future.length" @click="redo"><Redo2 class="size-4" aria-hidden="true" /></button>
            <button type="button" class="icon-btn" :class="structure ? '!border-navy bg-navy !text-white' : ''" title="Structure" aria-label="Structure de la page" :aria-pressed="structure" @click="structure = !structure"><ListTree class="size-4" aria-hidden="true" /></button>
            <button type="button" class="icon-btn" title="Réglages de la page" aria-label="Réglages de la page" @click="dialog = 'settings'"><Settings class="size-4" aria-hidden="true" /></button>
            <button type="button" class="icon-btn" title="Historique" aria-label="Historique" @click="dialog = 'versions'"><History class="size-4" aria-hidden="true" /></button>
            <a :href="previewUrl" target="_blank" rel="noopener" class="icon-btn" title="Aperçu du brouillon" aria-label="Aperçu du brouillon"><Eye class="size-4" aria-hidden="true" /></a>
            <a v-if="page.public_url" :href="page.public_url" target="_blank" rel="noopener" class="icon-btn" title="Voir la page en ligne" aria-label="Voir la page en ligne"><ExternalLink class="size-4" aria-hidden="true" /></a>
            <button v-if="canManage" type="button" class="btn btn-ghost btn-sm" :disabled="saveState === 'saving'" @click="save">Enregistrer</button>
            <div v-if="canPublish && canManage" class="flex">
                <button type="button" class="btn btn-gold btn-sm rounded-r-none" @click="publish()">Publier</button>
                <button type="button" class="btn btn-gold btn-sm rounded-l-none border-l border-white/50 px-2" aria-label="Autres choix de publication" @click="dialog = 'publish'"><ChevronDown class="size-4" aria-hidden="true" /></button>
            </div>
        </header>

        <p v-if="errorText" class="bg-err-bg px-4 py-2 text-sm text-err" role="alert">{{ errorText }}</p>

        <div class="flex min-h-0 flex-1">
            <!-- Panneau de gauche -->
            <aside class="flex w-[320px] flex-none flex-col border-r border-line bg-white">
                <template v-if="selected && def">
                    <div class="flex items-center gap-2 border-b border-line px-3 py-2">
                        <b class="min-w-0 flex-1 truncate text-sm text-navy">{{ label(selected) }}</b>
                        <button type="button" class="btn btn-ghost btn-sm" @click="select(null)"><Plus class="size-3.5" aria-hidden="true" /> Éléments</button>
                    </div>
                    <div class="flex border-b border-line" role="tablist">
                        <button v-for="t in ([['content', 'Contenu'], ['style', 'Style'], ['advanced', 'Avancé']] as const)" :key="t[0]" type="button" role="tab" class="flex-1 cursor-pointer border-0 border-b-2 bg-transparent py-2 text-[13px] font-semibold" :class="panel === t[0] ? 'border-gold text-navy' : 'border-transparent text-muted'" :aria-selected="panel === t[0]" @click="panel = t[0]">{{ t[1] }}</button>
                    </div>
                    <div :key="`${selected.id}-${panel}-${device}`" class="flex min-h-0 flex-1 flex-col gap-4 overflow-y-auto p-3">
                        <!-- Section d'origine : textes, images et liens de la page -->
                        <template v-if="panel === 'content' && selected.type === 'page_part'">
                            <p class="rounded-xl bg-navy-50 p-3 text-[12px] text-navy">Section d’origine de la page. Modifiez ses textes, images et liens ci-dessous, ou double-cliquez dessus dans l’aperçu.</p>
                            <label class="flex items-center justify-between text-sm">Section affichée <input type="checkbox" class="size-4" :checked="!selected.hidden" @change="toggle(selected)" /></label>
                            <template v-if="parts[selected.id]">
                                <div v-for="(t, i) in parts[selected.id].texts" :key="`t${i}`" class="field">
                                    <div class="flex items-center justify-between"><span class="text-[11px] muted">Texte {{ i + 1 }}</span>
                                        <button v-if="replacement(selected, 'texts', t) !== undefined" type="button" class="cursor-pointer border-0 bg-transparent text-[11px] text-navy underline" @click="replace(selected.id, 'texts', t, null)">Texte d’origine</button>
                                    </div>
                                    <textarea class="textarea min-h-10" :rows="t.length > 45 ? 3 : 1" :value="replacement(selected, 'texts', t) ?? t" :aria-label="`Texte ${i + 1}`" @input="replace(selected.id, 'texts', t, ($event.target as HTMLTextAreaElement).value)" />
                                </div>
                                <div v-for="(src, i) in parts[selected.id].images" :key="`i${i}`" class="flex items-center gap-2">
                                    <img :src="replacement(selected, 'images', src) || src" alt="" class="size-14 rounded-lg border border-line object-cover" />
                                    <button type="button" class="btn btn-ghost btn-sm" @click="pickImage(selected.id, src)">Remplacer l’image</button>
                                    <button v-if="replacement(selected, 'images', src) !== undefined" type="button" class="icon-btn" aria-label="Image d’origine" title="Image d’origine" @click="replace(selected.id, 'images', src, null)"><RotateCcw class="size-4" aria-hidden="true" /></button>
                                </div>
                                <div v-for="(url, i) in parts[selected.id].links" :key="`l${i}`" class="field">
                                    <span class="text-[11px] muted">Lien {{ i + 1 }}</span>
                                    <input class="input" :value="replacement(selected, 'links', url) ?? url" :aria-label="`Lien ${i + 1}`" @change="replace(selected.id, 'links', url, ($event.target as HTMLInputElement).value || null)" />
                                </div>
                            </template>
                        </template>

                        <template v-else-if="panel === 'content'">
                            <p v-if="!def.fields.length" class="muted text-sm">Ce bloc n’a pas de réglage de contenu.</p>
                            <FieldInput v-for="f in def.fields" :key="f.key" :field="f" :model-value="selected.props[f.key]" :forms="forms" :media-url="mediaStore" :list-url="mediaList" @update:model-value="setProp(f.key, $event)" />
                        </template>

                        <template v-else>
                            <p v-if="device !== 'desktop'" class="rounded-lg bg-gold-50 px-3 py-2 text-[12px] text-gold-700">Les réglages marqués d’un écran valent pour : {{ device === 'tablet' ? 'la tablette' : 'le mobile' }}.</p>
                            <details v-for="(g, i) in styleGroups" :key="g.title" class="rounded-xl border border-line" :open="i === 0 || used(g.fields)">
                                <summary class="cursor-pointer px-3 py-2 text-[13px] font-semibold text-navy">{{ g.title }}<span v-if="used(g.fields)" class="ml-1 text-gold-700">•</span></summary>
                                <div class="flex flex-col gap-3 border-t border-line p-3">
                                    <div v-for="f in g.fields" :key="f.key" class="relative">
                                        <component :is="device === 'tablet' ? Tablet : Smartphone" v-if="f.responsive && device !== 'desktop'" class="absolute top-0 right-0 size-3.5 text-gold-700" aria-hidden="true" />
                                        <FieldInput :field="f" :model-value="styleValue(f)" :media-url="mediaStore" :list-url="mediaList" @update:model-value="setStyle(f, $event)" />
                                    </div>
                                </div>
                            </details>
                        </template>
                    </div>
                    <div v-if="selected.type !== 'page_part'" class="flex flex-wrap gap-2 border-t border-line p-3">
                        <button type="button" class="btn btn-ghost btn-sm" @click="duplicate()">Dupliquer</button>
                        <button type="button" class="btn btn-ghost btn-sm" @click="saveTemplate">Enregistrer comme modèle</button>
                        <button type="button" class="btn btn-ghost btn-sm !text-err" @click="remove()">Supprimer</button>
                    </div>
                </template>

                <template v-else>
                    <div class="flex border-b border-line" role="tablist">
                        <button v-for="t in ([['widgets', 'Éléments'], ['models', 'Modèles']] as const)" :key="t[0]" type="button" role="tab" class="flex-1 cursor-pointer border-0 border-b-2 bg-transparent py-2.5 text-[13px] font-semibold" :class="palette === t[0] ? 'border-gold text-navy' : 'border-transparent text-muted'" :aria-selected="palette === t[0]" @click="palette = t[0]">{{ t[1] }}</button>
                    </div>
                    <div class="min-h-0 flex-1 overflow-y-auto p-3">
                        <template v-if="palette === 'widgets'">
                            <div class="relative mb-3">
                                <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                                <input v-model="filter" type="search" class="input pl-9" placeholder="Rechercher un élément" aria-label="Rechercher un élément" />
                            </div>
                            <p class="muted mb-2 text-[12px]">Glissez un élément dans la page, ou cliquez dessus.</p>
                            <section v-for="(list, name) in groups" :key="name" class="mb-4">
                                <h2 class="mb-2 text-[11px] font-bold tracking-[.14em] text-muted uppercase">{{ name }}</h2>
                                <div class="grid grid-cols-3 gap-2">
                                    <button v-for="w in list" :key="w.type" type="button" draggable="true" class="flex cursor-grab flex-col items-center gap-1.5 rounded-xl border border-line bg-white px-1 py-3 text-center text-[11px] leading-tight text-navy hover:border-gold hover:bg-gold-50" @dragstart="drag($event, { type: w.type })" @click="add([newBlock(w.type)])">
                                        <component :is="w.icon" class="size-5" aria-hidden="true" />{{ w.label }}
                                    </button>
                                </div>
                            </section>
                        </template>

                        <template v-else>
                            <h2 class="mb-2 text-[11px] font-bold tracking-[.14em] text-muted uppercase">Sections prêtes à l’emploi</h2>
                            <ul class="m-0 mb-4 flex list-none flex-col gap-2 p-0">
                                <li v-for="(s, i) in READY_SECTIONS" :key="s.name">
                                    <button type="button" draggable="true" class="w-full cursor-grab rounded-xl border border-line bg-white px-3 py-2.5 text-left text-[13px] text-navy hover:border-gold hover:bg-gold-50" @dragstart="drag($event, { ready: i })" @click="add(s.build())">{{ s.name }}</button>
                                </li>
                            </ul>
                            <h2 class="mb-2 text-[11px] font-bold tracking-[.14em] text-muted uppercase">Mes modèles</h2>
                            <p v-if="!templates.length" class="muted text-[12px]">Sélectionnez un bloc puis « Enregistrer comme modèle ».</p>
                            <ul class="m-0 flex list-none flex-col gap-2 p-0">
                                <li v-for="t in templates" :key="t.id" class="flex gap-1">
                                    <button type="button" draggable="true" class="min-w-0 flex-1 cursor-grab truncate rounded-xl border border-line bg-white px-3 py-2.5 text-left text-[13px] text-navy hover:border-gold" @dragstart="drag($event, { template: t.id })" @click="add(fresh({ template: t.id })!)">{{ t.name }}</button>
                                    <button type="button" class="icon-btn" :aria-label="`Supprimer le modèle ${t.name}`" @click="dropTemplate(t)"><Trash2 class="size-4" aria-hidden="true" /></button>
                                </li>
                            </ul>
                        </template>
                    </div>
                </template>
            </aside>

            <!-- Page réelle -->
            <main ref="stage" class="relative min-w-0 flex-1 overflow-hidden">
                <iframe ref="frame" :src="canvasUrl" title="Aperçu modifiable de la page" class="absolute top-0 origin-top-left border-0 bg-white shadow-xl" :style="frameStyle" />
                <p v-if="notice" class="absolute bottom-4 left-1/2 -translate-x-1/2 rounded-full bg-navy px-4 py-2 text-sm text-white shadow-lg" role="status">{{ notice }}</p>
            </main>

            <!-- Structure -->
            <aside v-if="structure" class="flex w-[260px] flex-none flex-col border-l border-line bg-white">
                <div class="flex items-center justify-between border-b border-line px-3 py-2">
                    <b class="text-sm text-navy">Structure</b>
                    <button type="button" class="icon-btn size-7" aria-label="Fermer la structure" @click="structure = false"><X class="size-4" aria-hidden="true" /></button>
                </div>
                <ul class="m-0 min-h-0 flex-1 list-none overflow-y-auto p-2">
                    <li v-for="n in tree" :key="n.block.id" class="flex items-center gap-1 rounded-lg" :class="n.block.id === selectedId ? 'bg-gold-50' : ''" :style="{ paddingLeft: `${n.depth * 14}px` }">
                        <button type="button" class="min-w-0 flex-1 cursor-pointer truncate border-0 bg-transparent px-2 py-1.5 text-left text-[13px]" :class="n.block.hidden ? 'text-muted line-through' : 'text-navy'" @click="select(n.block.id, true)">
                            {{ label(n.block) }} <span class="muted text-[11px]">{{ n.block.type === 'page_part' ? '' : blockSummary(n.block) }}</span>
                        </button>
                        <button type="button" class="icon-btn size-7 border-0" :aria-label="n.block.hidden ? 'Afficher' : 'Masquer'" @click="toggle(n.block)"><component :is="n.block.hidden ? EyeOff : Eye" class="size-3.5" aria-hidden="true" /></button>
                    </li>
                </ul>
            </aside>
        </div>

        <!-- Fenêtres -->
        <div v-if="dialog" class="fixed inset-0 z-[70] grid place-items-center bg-navy-900/50 p-4" role="dialog" aria-modal="true" @click.self="dialog = null">
            <div class="card flex max-h-[85vh] w-full max-w-lg flex-col gap-4 overflow-y-auto p-6">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold text-navy">{{ { settings: 'Réglages de la page', versions: 'Historique', publish: 'Publication' }[dialog] }}</h2>
                    <button type="button" class="icon-btn" aria-label="Fermer" @click="dialog = null"><X class="size-4" aria-hidden="true" /></button>
                </div>

                <template v-if="dialog === 'settings'">
                    <template v-if="!page.system">
                        <label class="field">Titre de la page<input v-model="meta.title" class="input" maxlength="160" /></label>
                        <label class="field">Adresse : /p/<input v-model="meta.slug" class="input" maxlength="120" /></label>
                    </template>
                    <template v-if="page.region === 'body'">
                        <label class="field">Titre pour les moteurs de recherche<input v-model="meta.seo_title" class="input" maxlength="160" /></label>
                        <label class="field">Description pour les moteurs de recherche<textarea v-model="meta.seo_description" class="textarea" maxlength="300" /></label>
                        <label class="field">Image de partage (adresse)<input v-model="meta.seo_image" class="input" maxlength="255" /></label>
                    </template>
                    <p v-else class="muted text-sm">Cette zone apparaît sur toutes les pages du site.</p>
                    <div class="flex flex-wrap justify-between gap-2">
                        <button v-if="canPublish" type="button" class="btn btn-ghost btn-sm !text-err" @click="destroy">{{ page.system ? 'Revenir à la page d’origine' : 'Supprimer la page' }}</button>
                        <button type="button" class="btn btn-navy btn-sm ml-auto" @click="save(); dialog = null">Enregistrer</button>
                    </div>
                </template>

                <template v-else-if="dialog === 'publish'">
                    <label class="field">Programmer la publication (heure de Ouagadougou)<input v-model="publishAt" type="datetime-local" class="input" /></label>
                    <button type="button" class="btn btn-gold" :disabled="!publishAt" @click="publish(publishAt)">Programmer</button>
                    <button v-if="page.status !== 'draft'" type="button" class="btn btn-ghost" @click="unpublish(); dialog = null">{{ page.system ? 'Remettre l’affichage d’origine en ligne' : 'Dépublier' }}</button>
                </template>

                <template v-else>
                    <p v-if="!versions.length" class="muted text-sm">Aucune version enregistrée pour le moment.</p>
                    <ul class="m-0 flex list-none flex-col gap-2 p-0">
                        <li v-for="v in versions" :key="v.number" class="flex items-center gap-2 rounded-xl border border-line p-3 text-sm">
                            <span class="min-w-0 flex-1"><b>Version {{ v.number }}</b> · {{ v.note }}<br /><span class="muted text-[12px]">{{ v.created_at ? formatDate(v.created_at, { dateStyle: 'medium', timeStyle: 'short' }) : '' }}<template v-if="v.author"> · {{ v.author }}</template></span></span>
                            <a :href="v.preview_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Voir</a>
                            <button v-if="canManage" type="button" class="btn btn-ghost btn-sm" @click="restore(v)">Restaurer</button>
                        </li>
                    </ul>
                </template>
            </div>
        </div>

        <MediaDialog v-model:open="picking" :upload-url="mediaStore" :list-url="mediaList" accept="image/jpeg,image/png,image/webp,image/svg+xml" help="Image de 5 Mo au maximum" @insert="picked" />
        <FlashToasts />
    </div>
</template>
