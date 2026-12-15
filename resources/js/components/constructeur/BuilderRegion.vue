<script setup lang="ts">
import { DomText, norm, type Rules } from '@/lib/domText';
import { usePage } from '@inertiajs/vue3';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, shallowRef, useSlots, watch } from 'vue';
import BlockRenderer from './BlockRenderer.vue';
import { newBlock, normalize, type Block } from './blocks';
import { useCanvas } from './canvas';
import type { FormDef } from './FormBlock.vue';
import { cssFor } from './style';

/**
 * Une zone du site (en-tête, contenu ou pied de page) telle que l'éditeur l'a personnalisée.
 * Sans personnalisation, le contenu d'origine est affiché tel quel. Sinon les sections d'origine
 * (blocs `page_part`) restent en place : on les ordonne, masque, habille et on remplace leurs textes,
 * et les nouveaux blocs s'intercalent entre elles.
 */
interface Data {
    blocks: Block[];
    feeds?: Record<string, Record<string, any>[]>;
    forms?: Record<string, FormDef>;
}
const props = defineProps<{ region: 'body' | 'header' | 'footer'; base?: Data }>();

const slots = useSlots();
const page = usePage();
const builder = computed(() => (page.props as any).builder as ({ editing: string | null } & Record<string, Data | null>) | null | undefined);
const editing = builder.value?.editing === props.region;
const data = computed<Data | null>(() => props.base ?? builder.value?.[props.region] ?? null);

const blocks = shallowRef<Block[]>(normalize(data.value?.blocks ?? []));
const feeds = shallowRef(data.value?.feeds ?? {});
const forms = shallowRef(data.value?.forms ?? {});
const active = computed(() => editing || props.base !== undefined || data.value !== null);
watch(data, (d) => {
    if (editing) return;
    blocks.value = normalize(d?.blocks ?? []);
    feeds.value = d?.feeds ?? {};
    forms.value = d?.forms ?? {};
});

const host = ref<HTMLElement | null>(null);
const original = ref<HTMLElement | null>(null);
const selected = ref<string | null>(null);
const sticky = ref(false);
const own = computed(() => blocks.value.filter((b) => b.type !== 'page_part'));
const partCss = computed(() => blocks.value.map((b, i) => `[data-b="${b.id}"]{order:${i}}`).join('') + cssFor(blocks.value.filter((b) => b.type === 'page_part').map((b) => ({ ...b, children: [] }))));

const translators = new Map<HTMLElement, { dt: DomText; block: Block }>();
let watcher: MutationObserver | null = null;

/** Sections d'origine : les éléments de premier niveau du contenu (les fenêtres surgissantes exclues). */
function parts(): HTMLElement[] {
    if (!original.value) return [];
    const children = (e: Element) => Array.from(e.children).filter((c): c is HTMLElement => c instanceof HTMLElement && !c.matches('script,style,[role="dialog"],[data-bb-ui]'));
    let list = children(original.value);
    // Une page enveloppée dans un seul bloc sans style : on descend d'un niveau.
    while (list.length === 1 && list[0].tagName === 'DIV' && !list[0].className && children(list[0]).length > 1) {
        list[0].style.display = 'contents';
        watcher?.observe(list[0], { childList: true });
        list = children(list[0]);
    }
    return list;
}

const nameOf = (e: HTMLElement, n: number) => norm(e.querySelector('h1,h2,h3')?.textContent || e.getAttribute('aria-label') || '').slice(0, 40) || `Section ${n + 1}`;

function rulesFor(block: () => Block): Rules {
    const map = (key: string) => new Map(((block().props[key] ?? []) as { from: string; to: string }[]).map((r) => [r.from, r.to ?? '']));
    return { text: (s) => map('texts').get(s), image: (s) => map('images').get(s), link: (s) => map('links').get(s) };
}

function apply() {
    const byPart = new Map(blocks.value.filter((b) => b.type === 'page_part').map((b) => [Number(b.props.part), b]));
    parts().forEach((e, n) => {
        const block = byPart.get(n);
        e.toggleAttribute('data-bb-gone', !block || (!editing && !!block.hidden));
        e.style.opacity = block?.hidden && editing ? '0.4' : '';
        const known = translators.get(e);
        if (!block) {
            known?.dt.update({ text: () => undefined });
            delete e.dataset.b;
            return;
        }
        e.dataset.b = block.id;
        e.dataset.bt = 'page_part';
        if (block.style.anchor) e.id = block.style.anchor;
        const changed = block.props.texts?.length || block.props.images?.length || block.props.links?.length;
        if (known) {
            known.block = block;
            known.dt.update(rulesFor(() => translators.get(e)!.block));
        } else if (editing || changed) {
            const entry = { block, dt: null as unknown as DomText };
            translators.set(e, entry);
            entry.dt = new DomText(e, rulesFor(() => entry.block));
            entry.dt.start();
        }
    });
    if (props.region === 'header') sticky.value = parts().some((e) => getComputedStyle(e).position === 'sticky');
}

/** Un lien dont l'adresse a été remplacée doit mener à la nouvelle adresse, pas à celle d'origine. */
function follow(e: MouseEvent) {
    if (editing) return;
    const a = (e.target as Element).closest('a');
    const part = a?.closest<HTMLElement>('[data-bt="page_part"]');
    const dt = part ? translators.get(part)?.dt : undefined;
    const href = a?.getAttribute('href');
    if (!a || !dt || !href || dt.attrSource(a, 'href') === href) return;
    e.preventDefault();
    e.stopPropagation();
    if (a.target === '_blank') window.open(href, '_blank', 'noopener');
    else window.location.assign(href);
}

onMounted(async () => {
    if (!active.value || !original.value) return;
    watcher = new MutationObserver(() => apply());
    watcher.observe(original.value, { childList: true });
    await nextTick();
    // Première ouverture dans l'éditeur : la page est décrite par ses sections d'origine.
    if (editing && !blocks.value.length) blocks.value = parts().map((e, n) => newBlock('page_part', { part: n, name: nameOf(e, n) }));
    apply();
});
watch(blocks, () => nextTick(apply));
onBeforeUnmount(() => {
    watcher?.disconnect();
    translators.forEach((t) => t.dt.stop());
});

if (editing) {
    useCanvas({
        host,
        selected,
        blocks: () => blocks.value,
        textsOf: (e) => translators.get(e as HTMLElement)?.dt,
        ready: () => ({ region: props.region, blocks: blocks.value }),
        onState: (s) => {
            blocks.value = s.blocks;
            if (s.feeds) feeds.value = s.feeds;
            if (s.forms) forms.value = s.forms;
        },
    });
}
</script>

<template>
    <slot v-if="!active" />
    <div v-else ref="host" class="bb-region" :class="sticky ? 'bb-region-sticky' : ''" @click.capture="follow">
        <component :is="'style'">{{ partCss }}</component>
        <div v-if="slots.default" ref="original" class="contents"><slot /></div>
        <BlockRenderer :blocks="own" :feeds="feeds" :forms="forms" :editor="editing" />
    </div>
</template>

<style>
.bb-region { display: flex; flex-direction: column; }
.bb-region [data-bt='page_part'] { width: 100%; }
.bb-region-sticky { position: sticky; top: 0; z-index: 40; }
[data-bb-gone] { display: none !important; }
</style>
