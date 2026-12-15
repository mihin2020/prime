<script setup lang="ts">
import NewsletterForm from '@/components/site/NewsletterForm.vue';
import BrandLogo from '@/components/ui/BrandLogo.vue';
import { useShared } from '@/composables/useShared';
import { formatDate, whatsappLink } from '@/lib/format';
import { videoEmbed } from '@/lib/video';
import { Link } from '@inertiajs/vue3';
import { ArrowRight, Facebook, Instagram, Linkedin, Mail, MapPin, MessageCircle, Phone, Search, X, Youtube } from 'lucide-vue-next';
import { computed, ref, type Component } from 'vue';
import { type Block } from './blocks';
import FormBlock, { type FormDef } from './FormBlock.vue';
import { ICONS } from './icons';
import { cssFor } from './style';
import BbCarousel from './widgets/BbCarousel.vue';
import BbCountdown from './widgets/BbCountdown.vue';
import BbTabs from './widgets/BbTabs.vue';

/**
 * Rendu récursif d'un arbre de blocs (site public et aperçu de l'éditeur).
 * En édition, l'éditeur repère les blocs par `data-b`, les textes modifiables par `data-e`
 * (texte simple) ou `data-r` (texte riche), et les zones de dépôt par `data-drop`.
 * Aucun v-html sauf sur du HTML purifié côté serveur (§20.9).
 */
const props = withDefaults(
    defineProps<{
        blocks: Block[];
        feeds?: Record<string, Record<string, any>[]>;
        forms?: Record<string, FormDef>;
        editor?: boolean;
        depth?: number;
        dark?: boolean;
    }>(),
    { depth: 0 },
);
defineSlots<{ part?: (p: { block: Block }) => unknown }>();

const { page, site } = useShared();
const zoomed = ref<string | null>(null);
const query = ref('');

const visible = computed(() => props.blocks.filter((b) => props.editor || !b.hidden));
const css = computed(() => (props.depth === 0 ? cssFor(props.blocks) : ''));

const PAD: Record<string, string> = { none: '0', sm: '1.5rem', md: '3rem', lg: '5rem' };
const WIDTHS: Record<string, string> = { text: '48rem', faq: '48rem', form: '42rem', cta: '48rem', quote: '48rem', testimonial: '42rem', hero: '64rem', heading: '56rem', video: '48rem', alert: '48rem', table: '56rem', tabs: '56rem', timeline: '48rem', image: '56rem', newsletter: '42rem' };
const FEEDS = ['programmes', 'cohorts', 'courses', 'posts', 'sectors', 'formulas', 'services'];
const SOCIALS: Record<string, { label: string; icon: Component }> = {
    facebook: { label: 'Facebook', icon: Facebook }, linkedin: { label: 'LinkedIn', icon: Linkedin },
    youtube: { label: 'YouTube', icon: Youtube }, instagram: { label: 'Instagram', icon: Instagram },
};

const num = (v: unknown, d: number) => (v !== '' && v !== null && v !== undefined && !Number.isNaN(Number(v)) ? Number(v) : d);
const isDark = (b: Block) => props.dark || ['navy', 'gradient', 'image', 'gradient2'].includes(b.style?.bg);
const list = (b: Block, key = 'items'): Record<string, any>[] => (Array.isArray(b.props[key]) ? b.props[key] : []);
const lines = (v: unknown) => String(v ?? '').split('\n').map((s) => s.trim()).filter(Boolean);
const cells = (v: unknown) => String(v ?? '').split('|').map((s) => s.trim());
const icon = (name: string) => ICONS[name] ?? ICONS.star;
const out = (url: string) => (/^https?:\/\//i.test(url ?? '') ? { target: '_blank', rel: 'noopener noreferrer' } : {});
/** Lien seulement s'il y a une adresse, et jamais cliquable dans l'éditeur. */
const linkAs = (url: string | undefined, other = 'div') => (url && !props.editor ? { is: 'a', href: url, ...out(url) } : { is: other });

function wrapperClass(b: Block) {
    const s = b.style ?? {};
    return [
        'bb', `bb-${b.type}`,
        isDark(b) && !props.dark ? 'bb-dark' : '',
        s.bg === 'soft' ? 'bg-soft' : s.bg === 'navy' ? 'bg-navy' : s.bg === 'gold' ? 'bg-gold-50' : s.bg === 'gradient' ? 'bg-gradient-to-br from-navy to-navy-700' : s.bg === 'image' ? 'bg-navy' : '',
        s.hover ? `bb-hv-${s.hover}` : '',
        props.editor && b.hidden ? 'opacity-40' : '',
    ];
}
/** Marges par défaut : aérées pour un bloc posé sur la page, aucune à l'intérieur d'un conteneur. */
function wrapperStyle(b: Block) {
    if (b.type === 'page_part') return undefined;
    const pad = PAD[b.style?.padding] ?? (props.depth === 0 && !['spacer', 'banner'].includes(b.type) ? PAD.md : '0');
    return pad === '0' ? undefined : `--bb-py:${pad}`;
}
function innerStyle(b: Block) {
    const width = b.type === 'section' && b.props.boxed === 'full' ? 'none' : WIDTHS[b.type];
    return width ? { '--bb-d': width } : undefined;
}
const inner = (b: Block) => ['bb-w', props.depth === 0 && !['banner', 'spacer', 'page_part'].includes(b.type) && !(b.type === 'section' && b.props.boxed === 'full') ? 'px-5' : ''];

const slots = (b: Block) => Math.max(2, Math.min(6, num(b.props.count, 2)));
const inSlot = (b: Block, i: number) => (b.children ?? []).filter((c) => Math.min(Number(c.slot ?? 0), slots(b) - 1) === i);
const template = (b: Block) => (slots(b) === 2 ? String(b.props.ratio ?? '1-1').split('-').map((n) => `minmax(0,${n}fr)`).join(' ') : `repeat(${slots(b)},minmax(0,1fr))`);
const grid = (b: Block, fallback = 3) => {
    const n = Math.max(1, Math.min(8, num(b.props.columns, fallback)));
    return { '--n': n, '--n2': Math.min(n, 2) };
};

const feed = (b: Block) => (props.feeds?.[b.type] ?? []).slice(0, num(b.props.limit, 6));
const feedTitle = (i: Record<string, any>) => i.title ?? i.name ?? '';
const feedText = (i: Record<string, any>) => i.subtitle ?? i.excerpt ?? i.summary ?? i.description ?? '';
const feedImage = (i: Record<string, any>) => i.image ?? i.visual_url ?? null;
const feedMeta = (i: Record<string, any>) => (i.date ? formatDate(i.date, { day: 'numeric', month: 'long', year: 'numeric' }) : (i.price_label ?? i.slots_label ?? ''));

const mapUrl = (b: Block) => {
    const lat = Number(b.props.lat);
    const lng = Number(b.props.lng);
    if (!lat && !lng) return '';
    return `https://www.openstreetmap.org/export/embed.html?bbox=${lng - 0.02},${lat - 0.012},${lng + 0.02},${lat + 0.012}&layer=mapnik&marker=${lat},${lng}`;
};
const embed = (b: Block) => videoEmbed(b.props.url);
const menu = (b: Block) => ((page.props as any).menus?.[b.props.location ?? 'main'] ?? []) as { label: string; url: string; external: boolean }[];
const hasCatalogue = () => route().has('catalogue.index');
function search() {
    if (!props.editor && hasCatalogue()) window.location.assign(route('catalogue.index', query.value ? { q: query.value } : {}));
}
</script>

<template>
    <component :is="'style'" v-if="css">{{ css }}</component>
    <template v-for="b in visible" :key="b.id">
        <div :id="b.style?.anchor || undefined" :data-b="b.id" :data-bt="b.type" :class="wrapperClass(b)" :style="wrapperStyle(b)">
            <slot v-if="b.type === 'page_part'" name="part" :block="b" />

            <div v-else :class="inner(b)" :style="innerStyle(b)">
                <!-- Mise en page -->
                <template v-if="b.type === 'section'">
                    <div
                        class="bb-sec" :class="[b.props.dir === 'row' ? (b.props.row_m ? 'bb-row bb-row-m' : 'bb-row') : 'bb-col', editor && !b.children.length ? 'bb-drop-empty' : '']"
                        :style="{ '--bb-gap': `${num(b.props.gap, 20)}px`, justifyContent: b.props.justify, alignItems: b.props.items, flexWrap: b.props.wrap ? 'wrap' : 'nowrap' }"
                        :data-drop="editor ? b.id : undefined" data-slot="0"
                    >
                        <BlockRenderer :blocks="b.children ?? []" :feeds="feeds" :forms="forms" :editor="editor" :depth="depth + 1" :dark="isDark(b)" />
                    </div>
                    <a v-if="b.props.link && !editor" :href="b.props.link" v-bind="out(b.props.link)" class="bb-cover" aria-label="Ouvrir" />
                </template>

                <div v-else-if="b.type === 'columns'" class="bb-cols" :class="b.props.reverse ? 'bb-rev' : ''" :style="{ '--bb-tpl': template(b), '--bb-gap': `${num(b.props.gap, 24)}px`, alignItems: b.props.items }">
                    <div v-for="i in slots(b)" :key="i" class="min-w-0" :class="editor && !inSlot(b, i - 1).length ? 'bb-drop-empty' : ''" :data-drop="editor ? b.id : undefined" :data-slot="i - 1">
                        <BlockRenderer :blocks="inSlot(b, i - 1)" :feeds="feeds" :forms="forms" :editor="editor" :depth="depth + 1" :dark="isDark(b)" />
                    </div>
                </div>

                <div v-else-if="b.type === 'spacer'" :style="{ height: `${num(b.props.height, 48)}px` }" aria-hidden="true" />

                <hr v-else-if="b.type === 'divider'" class="bb-hr" :style="{ borderTopStyle: b.props.kind, borderTopWidth: `${num(b.props.size, 1)}px`, width: `${num(b.props.width, 100)}%`, borderTopColor: b.props.tint || undefined }" />

                <!-- Textes -->
                <div v-else-if="b.type === 'heading'" class="flex flex-col gap-2">
                    <p v-if="b.props.eyebrow" class="bb-eyebrow" data-e="eyebrow">{{ b.props.eyebrow }}</p>
                    <component :is="`h${b.props.level ?? 2}`" class="bb-h font-bold leading-tight" :class="{ 1: 'text-3xl md:text-5xl', 2: 'text-2xl md:text-3xl', 3: 'text-xl md:text-2xl' }[Number(b.props.level ?? 2)] ?? 'text-lg'">
                        <component v-bind="linkAs(b.props.link, 'span')" :is="linkAs(b.props.link, 'span').is" data-e="title" class="whitespace-pre-line">{{ b.props.title }}</component>
                    </component>
                    <p v-if="b.props.subtitle" class="bb-mut whitespace-pre-line" data-e="subtitle">{{ b.props.subtitle }}</p>
                </div>

                <div v-else-if="b.type === 'text'" class="bb-rich" :class="b.props.dropcap ? 'bb-dropcap' : ''" :style="num(b.props.cols, 1) > 1 ? { columnCount: num(b.props.cols, 1), columnGap: '2rem' } : undefined" data-r="html" v-html="b.props.html" />

                <figure v-else-if="b.type === 'quote'" class="border-l-4 border-gold pl-5">
                    <blockquote class="bb-txt text-xl italic whitespace-pre-line" data-e="quote">{{ b.props.quote }}</blockquote>
                    <figcaption v-if="b.props.author" class="bb-mut mt-2 text-sm font-semibold" data-e="author">{{ b.props.author }}</figcaption>
                </figure>

                <div v-else-if="b.type === 'alert'" role="note" class="rounded-card border-l-4 p-4 text-left text-ink" :class="{ info: 'border-navy bg-navy-50', ok: 'border-ok bg-ok-bg', warn: 'border-gold bg-gold-50', err: 'border-err bg-err-bg' }[String(b.props.kind ?? 'info')]">
                    <b v-if="b.props.title" class="block text-navy" data-e="title">{{ b.props.title }}</b>
                    <p class="text-sm whitespace-pre-line" data-e="text">{{ b.props.text }}</p>
                </div>

                <div v-else-if="b.type === 'table'" class="overflow-x-auto">
                    <table class="bb-table" :class="b.props.striped ? 'bb-striped' : ''">
                        <thead v-if="b.props.head"><tr><th v-for="(c, i) in cells(b.props.head)" :key="i" scope="col">{{ c }}</th></tr></thead>
                        <tbody><tr v-for="(r, i) in list(b, 'rows')" :key="i"><td v-for="(c, j) in cells(r.cells)" :key="j">{{ c }}</td></tr></tbody>
                    </table>
                </div>

                <!-- Boutons et icônes -->
                <div v-else-if="b.type === 'button'" class="bb-flex">
                    <component
                        :is="editor ? 'span' : 'a'" :href="editor ? undefined : b.props.url || '#'" v-bind="b.props.blank ? { target: '_blank', rel: 'noopener noreferrer' } : out(b.props.url)"
                        :class="[b.props.variant === 'link' ? 'bb-link' : `btn btn-${b.props.variant ?? 'gold'}`, b.props.size === 'sm' ? 'btn-sm' : b.props.size === 'lg' ? 'btn-lg' : '', b.props.full ? 'w-full justify-center' : '', b.props.icon_pos === 'left' ? 'flex-row-reverse' : '']"
                    >
                        <span data-e="label">{{ b.props.label }}</span>
                        <component :is="icon(b.props.icon)" v-if="b.props.icon" class="bb-ico size-4" aria-hidden="true" />
                    </component>
                </div>

                <div v-else-if="b.type === 'buttons'" class="bb-flex">
                    <component v-bind="linkAs(c.url, 'span')" :is="linkAs(c.url, 'span').is" v-for="(c, i) in list(b)" :key="i" :class="c.variant === 'link' ? 'bb-link' : `btn btn-${c.variant ?? 'gold'}`" :data-e="`items.${i}.label`">{{ c.label }}</component>
                </div>

                <div v-else-if="b.type === 'icon'" class="bb-flex">
                    <component
                        v-bind="linkAs(b.props.link, 'span')" :is="linkAs(b.props.link, 'span').is" class="bb-ico inline-grid place-items-center text-gold-700"
                        :class="b.props.shape === 'circle' ? 'rounded-full bg-gold-100 p-4' : b.props.shape === 'square' ? 'rounded-xl bg-gold-100 p-4' : b.props.shape === 'ring' ? 'rounded-full border-2 border-gold p-4' : ''"
                        :style="{ color: b.props.tint || undefined, backgroundColor: b.props.shape === 'ring' ? undefined : b.props.shape_color || undefined, borderColor: b.props.shape === 'ring' ? b.props.shape_color || undefined : undefined }"
                    >
                        <component :is="icon(b.props.icon)" :style="{ width: `${num(b.props.size, 40)}px`, height: `${num(b.props.size, 40)}px` }" aria-hidden="true" />
                    </component>
                </div>

                <ul v-else-if="b.type === 'icon_list'" class="m-0 flex list-none p-0" :class="b.props.inline ? 'bb-flex flex-row' : 'flex-col'" :style="{ gap: `${num(b.props.gap, 12)}px` }">
                    <li v-for="(c, i) in list(b)" :key="i" class="flex items-start gap-2.5 text-left">
                        <component :is="icon(c.icon)" class="bb-ico mt-0.5 size-5 flex-none text-gold-700" aria-hidden="true" />
                        <component v-bind="linkAs(c.url, 'span')" :is="linkAs(c.url, 'span').is" :data-e="`items.${i}.text`">{{ c.text }}</component>
                    </li>
                </ul>

                <!-- Médias -->
                <figure v-else-if="b.type === 'image'" class="m-0">
                    <component v-bind="linkAs(b.props.link, 'span')" :is="linkAs(b.props.link, 'span').is" class="inline-block" :style="{ width: `${num(b.props.img_w, 100)}%` }">
                        <img v-if="b.props.src" :src="b.props.src" :alt="b.props.alt ?? ''" class="w-full rounded-card" :style="num(b.props.img_h, 0) > 0 ? { height: `${b.props.img_h}px`, objectFit: b.props.fit } : undefined" loading="lazy" />
                        <span v-else class="bb-ph">Choisissez une image</span>
                    </component>
                    <figcaption v-if="b.props.caption" class="bb-mut mt-2 text-sm" data-e="caption">{{ b.props.caption }}</figcaption>
                </figure>

                <div v-else-if="b.type === 'gallery'">
                    <div class="bb-grid" :style="{ ...grid(b), '--n2': 2, '--bb-gg': `${num(b.props.gap, 12)}px` }">
                        <button v-for="(img, i) in list(b, 'images')" :key="i" type="button" class="block cursor-pointer border-0 bg-transparent p-0" :aria-label="`Agrandir ${img.alt || 'l’image'}`" data-bb-live @click="!editor && b.props.zoom && (zoomed = img.src)">
                            <img :src="img.src" :alt="img.alt ?? ''" class="w-full rounded-card object-cover" :style="{ aspectRatio: b.props.ratio === 'auto' ? 'auto' : String(b.props.ratio ?? '4/3') }" loading="lazy" />
                        </button>
                    </div>
                    <p v-if="!list(b, 'images').length" class="bb-ph">Galerie vide : ajoutez des images</p>
                </div>

                <BbCarousel v-else-if="b.type === 'carousel'" :items="list(b)" :per="num(b.props.per, 1)" />

                <div v-else-if="b.type === 'video'">
                    <iframe v-if="embed(b)" :src="embed(b)!" :title="b.props.title || 'Vidéo'" class="aspect-video w-full rounded-card border-0" :class="editor ? 'pointer-events-none' : ''" loading="lazy" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen />
                    <video v-else-if="/\.(mp4|webm)$/i.test(b.props.url ?? '')" :src="b.props.url" controls preload="metadata" class="w-full rounded-card" />
                    <p v-else class="bb-ph">Collez un lien YouTube ou Vimeo</p>
                </div>

                <iframe v-else-if="b.type === 'map' && mapUrl(b)" :src="mapUrl(b)" :title="b.props.label || 'Carte'" class="w-full rounded-card border-0" :class="editor ? 'pointer-events-none' : ''" :style="{ height: `${num(b.props.height, 360)}px` }" loading="lazy" />

                <div v-else-if="b.type === 'logos'">
                    <ul class="bb-grid m-0 list-none items-center p-0" :style="{ ...grid(b, 5), '--n2': 2 }">
                        <li v-for="(l, i) in list(b)" :key="i" class="grid place-items-center">
                            <component v-bind="linkAs(l.url, 'span')" :is="linkAs(l.url, 'span').is"><img :src="l.src" :alt="l.alt ?? ''" class="max-h-16 w-auto object-contain" :class="b.props.gray ? 'bb-gray' : ''" loading="lazy" /></component>
                        </li>
                    </ul>
                    <p v-if="!list(b).length" class="bb-ph">Ajoutez des logos</p>
                </div>

                <!-- Blocs composés -->
                <div v-else-if="b.type === 'hero'" class="grid items-center gap-8" :class="b.props.layout !== 'simple' && b.props.image ? 'md:grid-cols-2' : ''">
                    <div class="flex flex-col gap-4">
                        <p v-if="b.props.eyebrow" class="bb-eyebrow" data-e="eyebrow">{{ b.props.eyebrow }}</p>
                        <h1 class="bb-h text-3xl font-bold leading-tight whitespace-pre-line md:text-5xl" data-e="title">{{ b.props.title }}</h1>
                        <p v-if="b.props.subtitle" class="bb-mut text-lg whitespace-pre-line" data-e="subtitle">{{ b.props.subtitle }}</p>
                        <div v-if="b.props.btn1_label || b.props.btn2_label" class="bb-flex">
                            <component v-bind="linkAs(b.props.btn1_url, 'span')" :is="linkAs(b.props.btn1_url, 'span').is" v-if="b.props.btn1_label" class="btn btn-gold" data-e="btn1_label">{{ b.props.btn1_label }}</component>
                            <component v-bind="linkAs(b.props.btn2_url, 'span')" :is="linkAs(b.props.btn2_url, 'span').is" v-if="b.props.btn2_label" class="btn bb-ghost" data-e="btn2_label">{{ b.props.btn2_label }}</component>
                        </div>
                    </div>
                    <img v-if="b.props.layout !== 'simple' && b.props.image" :src="b.props.image" alt="" class="w-full rounded-card" :class="b.props.layout === 'left' ? 'md:order-first' : ''" />
                </div>

                <div v-else-if="b.type === 'cta'" class="flex flex-col gap-4">
                    <h2 class="bb-h text-2xl font-bold md:text-3xl" data-e="title">{{ b.props.title }}</h2>
                    <p v-if="b.props.text" class="bb-mut whitespace-pre-line" data-e="text">{{ b.props.text }}</p>
                    <div class="bb-flex">
                        <component v-bind="linkAs(b.props.url, 'span')" :is="linkAs(b.props.url, 'span').is" v-if="b.props.label" class="btn btn-gold" data-e="label">{{ b.props.label }}</component>
                        <component v-bind="linkAs(b.props.url2, 'span')" :is="linkAs(b.props.url2, 'span').is" v-if="b.props.label2" class="btn bb-ghost" data-e="label2">{{ b.props.label2 }}</component>
                    </div>
                </div>

                <div v-else-if="b.type === 'banner'" class="bb-banner" :style="{ minHeight: `${num(b.props.height, 380)}px` }">
                    <img v-if="b.props.src" :src="b.props.src" alt="" />
                    <div class="bb-shade" :style="{ opacity: num(b.props.shade, 50) / 100 }" />
                    <div class="bb-dark relative flex max-w-3xl flex-col gap-3 p-6">
                        <h2 class="bb-h text-2xl font-bold md:text-4xl" data-e="title">{{ b.props.title }}</h2>
                        <p v-if="b.props.text" class="bb-mut whitespace-pre-line" data-e="text">{{ b.props.text }}</p>
                        <div v-if="b.props.label" class="bb-flex"><component v-bind="linkAs(b.props.url, 'span')" :is="linkAs(b.props.url, 'span').is" class="btn btn-gold" data-e="label">{{ b.props.label }}</component></div>
                    </div>
                </div>

                <div v-else-if="b.type === 'image_text'" class="grid items-center gap-8 md:grid-cols-2">
                    <div :class="b.props.side === 'right' ? 'md:order-last' : ''">
                        <img v-if="b.props.src" :src="b.props.src" :alt="b.props.alt ?? ''" class="w-full rounded-card object-cover" loading="lazy" />
                        <p v-else class="bb-ph">Choisissez une image</p>
                    </div>
                    <div class="flex flex-col gap-3">
                        <p v-if="b.props.eyebrow" class="bb-eyebrow" data-e="eyebrow">{{ b.props.eyebrow }}</p>
                        <h2 class="bb-h text-2xl font-bold md:text-3xl" data-e="title">{{ b.props.title }}</h2>
                        <div class="bb-rich" data-r="html" v-html="b.props.html" />
                        <div v-if="b.props.label" class="bb-flex"><component v-bind="linkAs(b.props.url, 'span')" :is="linkAs(b.props.url, 'span').is" class="btn btn-gold" data-e="label">{{ b.props.label }}</component></div>
                    </div>
                </div>

                <article v-else-if="b.type === 'image_box'" class="card overflow-hidden">
                    <img v-if="b.props.src" :src="b.props.src" :alt="b.props.alt ?? ''" class="aspect-[4/3] w-full object-cover" loading="lazy" />
                    <div class="flex flex-col gap-2 p-5">
                        <h3 class="bb-h font-semibold" data-e="title">{{ b.props.title }}</h3>
                        <p class="bb-mut text-sm whitespace-pre-line" data-e="text">{{ b.props.text }}</p>
                        <component v-bind="linkAs(b.props.url, 'span')" :is="linkAs(b.props.url, 'span').is" v-if="b.props.label" class="bb-link text-sm"><span data-e="label">{{ b.props.label }}</span> <ArrowRight class="inline size-3.5" aria-hidden="true" /></component>
                    </div>
                </article>

                <component v-bind="linkAs(b.props.url)" :is="linkAs(b.props.url).is" v-else-if="b.type === 'icon_box'" class="flex gap-4" :class="b.props.pos === 'left' ? 'flex-row items-start text-left' : 'bb-stack flex-col'">
                    <span class="bb-ico bb-badge"><component :is="icon(b.props.icon)" class="size-6" aria-hidden="true" /></span>
                    <span class="flex flex-col gap-1.5">
                        <b class="bb-h text-lg" data-e="title">{{ b.props.title }}</b>
                        <span class="bb-mut bb-txt text-sm whitespace-pre-line" data-e="text">{{ b.props.text }}</span>
                    </span>
                </component>

                <div v-else-if="b.type === 'cards'" class="bb-grid" :style="grid(b)">
                    <component v-bind="linkAs(c.url)" :is="linkAs(c.url).is" v-for="(c, i) in list(b)" :key="i" class="card flex flex-col gap-2 overflow-hidden p-5 text-left">
                        <img v-if="c.image" :src="c.image" :alt="c.title" class="-mx-5 -mt-5 mb-2 aspect-[4/3] w-[calc(100%+2.5rem)] max-w-none object-cover" loading="lazy" />
                        <span v-else-if="c.icon" class="bb-ico bb-badge"><component :is="icon(c.icon)" class="size-5" aria-hidden="true" /></span>
                        <h3 class="bb-h font-semibold" :data-e="`items.${i}.title`">{{ c.title }}</h3>
                        <p class="bb-mut text-sm whitespace-pre-line" :data-e="`items.${i}.text`">{{ c.text }}</p>
                    </component>
                </div>

                <dl v-else-if="b.type === 'stats'" class="bb-grid m-0 text-center" :style="{ ...grid(b, 4), '--n2': 2 }">
                    <div v-for="(c, i) in list(b)" :key="i" class="flex flex-col-reverse">
                        <dt class="bb-mut mt-1 text-sm" :data-e="`items.${i}.label`">{{ c.label }}</dt>
                        <dd class="bb-h m-0 text-3xl font-bold" :data-e="`items.${i}.value`">{{ c.value }}</dd>
                    </div>
                </dl>

                <div v-else-if="b.type === 'progress'" class="flex flex-col gap-4 text-left">
                    <div v-for="(c, i) in list(b)" :key="i">
                        <div class="mb-1 flex justify-between text-sm font-medium"><span :data-e="`items.${i}.label`">{{ c.label }}</span><span>{{ num(c.value, 0) }} %</span></div>
                        <div class="h-2.5 overflow-hidden rounded-full bg-navy-50" role="progressbar" :aria-label="c.label" :aria-valuenow="num(c.value, 0)" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full bg-gold" :style="{ width: `${num(c.value, 0)}%`, backgroundColor: c.tint || undefined }" />
                        </div>
                    </div>
                </div>

                <div v-else-if="b.type === 'faq'" class="flex flex-col gap-2 text-left">
                    <details v-for="(q, i) in list(b)" :key="i" class="card p-4" :open="editor || (i === 0 && b.props.open_first)">
                        <summary class="bb-h cursor-pointer font-semibold" :data-e="`items.${i}.q`">{{ q.q }}</summary>
                        <div class="bb-rich mt-3 text-sm" :data-r="`items.${i}.a`" v-html="q.a" />
                    </details>
                </div>

                <BbTabs v-else-if="b.type === 'tabs'" :items="list(b) as any" class="text-left" />

                <ol v-else-if="b.type === 'steps'" class="bb-grid m-0 list-none p-0" :style="grid(b)">
                    <li v-for="(c, i) in list(b)" :key="i" class="card flex flex-col gap-2 p-5 text-left">
                        <span class="bb-badge bb-ico font-bold">{{ i + 1 }}</span>
                        <h3 class="bb-h font-semibold" :data-e="`items.${i}.title`">{{ c.title }}</h3>
                        <p class="bb-mut text-sm whitespace-pre-line" :data-e="`items.${i}.text`">{{ c.text }}</p>
                    </li>
                </ol>

                <ol v-else-if="b.type === 'timeline'" class="m-0 list-none border-l-2 border-gold p-0 text-left">
                    <li v-for="(c, i) in list(b)" :key="i" class="relative pb-6 pl-6 last:pb-0">
                        <span class="absolute top-1.5 -left-[7px] size-3 rounded-full bg-gold" aria-hidden="true" />
                        <span class="bb-eyebrow" :data-e="`items.${i}.date`">{{ c.date }}</span>
                        <h3 class="bb-h font-semibold" :data-e="`items.${i}.title`">{{ c.title }}</h3>
                        <p class="bb-mut text-sm whitespace-pre-line" :data-e="`items.${i}.text`">{{ c.text }}</p>
                    </li>
                </ol>

                <div v-else-if="b.type === 'pricing'" class="bb-grid items-stretch" :style="{ '--n': Math.min(4, list(b).length || 1), '--n2': Math.min(2, list(b).length || 1) }">
                    <div v-for="(c, i) in list(b)" :key="i" class="card flex flex-col gap-3 p-6 text-left" :class="c.hot ? '!border-gold !border-2' : ''">
                        <h3 class="bb-h text-lg font-semibold" :data-e="`items.${i}.name`">{{ c.name }}</h3>
                        <p><b class="bb-h text-3xl" :data-e="`items.${i}.price`">{{ c.price }}</b> <span class="bb-mut text-sm">{{ c.period }}</span></p>
                        <ul class="m-0 flex list-none flex-col gap-1.5 p-0 text-sm"><li v-for="(f, j) in lines(c.features)" :key="j" class="flex gap-2"><span class="text-gold-700" aria-hidden="true">✓</span>{{ f }}</li></ul>
                        <component v-bind="linkAs(c.url, 'span')" :is="linkAs(c.url, 'span').is" v-if="c.label" class="btn mt-auto justify-center" :class="c.hot ? 'btn-gold' : 'btn-navy'">{{ c.label }}</component>
                    </div>
                </div>

                <BbCountdown v-else-if="b.type === 'countdown'" :date="String(b.props.date ?? '')" :done="String(b.props.done ?? '')" />

                <figure v-else-if="b.type === 'testimonial'" class="m-0 flex flex-col gap-3" :class="'bb-stack'">
                    <img v-if="b.props.photo" :src="b.props.photo" :alt="b.props.author" class="size-16 rounded-full object-cover" loading="lazy" />
                    <blockquote class="bb-txt text-lg italic whitespace-pre-line">« <span data-e="quote">{{ b.props.quote }}</span> »</blockquote>
                    <figcaption class="text-sm"><b data-e="author">{{ b.props.author }}</b><span v-if="b.props.role" class="bb-mut"> · <span data-e="role">{{ b.props.role }}</span></span></figcaption>
                </figure>

                <div v-else-if="b.type === 'testimonials'" class="bb-grid" :style="grid(b)">
                    <figure v-for="(c, i) in list(b)" :key="i" class="card m-0 flex flex-col gap-3 p-5 text-left">
                        <blockquote class="bb-txt text-sm italic">« <span :data-e="`items.${i}.quote`">{{ c.quote }}</span> »</blockquote>
                        <figcaption class="mt-auto flex items-center gap-3 text-sm">
                            <img v-if="c.photo" :src="c.photo" :alt="c.author" class="size-10 rounded-full object-cover" loading="lazy" />
                            <span><b class="bb-h block" :data-e="`items.${i}.author`">{{ c.author }}</b><span class="bb-mut">{{ c.role }}</span></span>
                        </figcaption>
                    </figure>
                </div>

                <div v-else-if="b.type === 'team'" class="bb-grid" :style="grid(b, 4)">
                    <component v-bind="linkAs(c.url)" :is="linkAs(c.url).is" v-for="(c, i) in list(b)" :key="i" class="card flex flex-col items-center gap-1.5 p-5 text-center">
                        <img v-if="c.photo" :src="c.photo" :alt="c.name" class="size-24 rounded-full object-cover" loading="lazy" />
                        <span v-else class="grid size-24 place-items-center rounded-full bg-navy-50 text-2xl font-bold text-navy" aria-hidden="true">{{ String(c.name ?? '').charAt(0) }}</span>
                        <h3 class="bb-h mt-2 font-semibold" :data-e="`items.${i}.name`">{{ c.name }}</h3>
                        <p class="text-sm font-medium text-gold-700" :data-e="`items.${i}.role`">{{ c.role }}</p>
                        <p v-if="c.text" class="bb-mut text-sm">{{ c.text }}</p>
                    </component>
                </div>

                <!-- Listes alimentées par le site -->
                <div v-else-if="FEEDS.includes(b.type)" class="flex flex-col gap-4">
                    <h2 v-if="b.props.title" class="bb-h text-2xl font-bold" data-e="title">{{ b.props.title }}</h2>
                    <div v-if="feed(b).length" class="bb-grid" :style="grid(b)">
                        <component v-bind="linkAs(item.url)" :is="linkAs(item.url).is" v-for="(item, i) in feed(b)" :key="item.ulid ?? i" class="card flex flex-col gap-1.5 overflow-hidden p-5 text-left">
                            <img v-if="feedImage(item)" :src="feedImage(item)" :alt="feedTitle(item)" class="-mx-5 -mt-5 mb-2 aspect-[4/3] w-[calc(100%+2.5rem)] max-w-none object-cover" loading="lazy" />
                            <span v-if="item.badge" class="chip c-gold self-start">{{ item.badge }}</span>
                            <h3 class="bb-h font-semibold">{{ feedTitle(item) }}</h3>
                            <p v-if="feedText(item)" class="bb-mut line-clamp-3 text-sm">{{ feedText(item) }}</p>
                            <p v-if="feedMeta(item)" class="mt-auto pt-1 text-sm font-medium text-gold-700">{{ feedMeta(item) }}</p>
                        </component>
                    </div>
                    <p v-else class="bb-ph">{{ editor ? 'La liste apparaîtra après l’enregistrement (aucun élément pour le moment).' : 'Bientôt disponible.' }}</p>
                </div>

                <!-- Formulaires et contact -->
                <div v-else-if="b.type === 'form'" class="text-left text-ink">
                    <FormBlock v-if="forms?.[b.props.form_id]" :def="forms[b.props.form_id]" :preview="editor" />
                    <p v-else-if="editor" class="bb-ph">Choisissez un formulaire actif. Il apparaîtra après l’enregistrement.</p>
                </div>

                <div v-else-if="b.type === 'newsletter'" class="card flex flex-col gap-2 p-6 text-left">
                    <h3 class="bb-h text-xl font-bold" data-e="title">{{ b.props.title }}</h3>
                    <p class="bb-mut text-sm" data-e="text">{{ b.props.text }}</p>
                    <NewsletterForm variant="card" :inert="editor || undefined" />
                </div>

                <ul v-else-if="b.type === 'contact_info'" class="m-0 flex list-none gap-3 p-0" :class="b.props.inline ? 'bb-flex' : 'flex-col text-left'">
                    <li v-if="site.phone" class="flex items-center gap-2"><Phone class="bb-ico size-4 text-gold-700" aria-hidden="true" /><a :href="`tel:${site.phone}`">{{ site.phone }}</a></li>
                    <li v-if="site.email" class="flex items-center gap-2"><Mail class="bb-ico size-4 text-gold-700" aria-hidden="true" /><a :href="`mailto:${site.email}`">{{ site.email }}</a></li>
                    <li v-if="site.address" class="flex items-center gap-2"><MapPin class="bb-ico size-4 text-gold-700" aria-hidden="true" />{{ site.address }}</li>
                </ul>

                <div v-else-if="b.type === 'social'" class="bb-flex">
                    <a v-for="(url, name) in (site.socials ?? {})" :key="name" :href="editor ? undefined : String(url)" target="_blank" rel="noopener" :aria-label="SOCIALS[name]?.label" class="bb-ico inline-grid place-items-center rounded-full bg-navy text-white" :style="{ width: `${num(b.props.size, 40)}px`, height: `${num(b.props.size, 40)}px` }">
                        <component :is="SOCIALS[name]?.icon" class="size-1/2" aria-hidden="true" />
                    </a>
                    <p v-if="editor && !Object.keys(site.socials ?? {}).length" class="bb-ph">Renseignez vos réseaux dans Paramètres.</p>
                </div>

                <div v-else-if="b.type === 'whatsapp'" class="bb-flex">
                    <component :is="editor ? 'span' : 'a'" :href="editor ? undefined : whatsappLink(site.whatsapp, String(b.props.message ?? ''))" target="_blank" rel="noopener" class="btn bg-[#25d366] text-[#0b2b17]">
                        <MessageCircle class="size-4" aria-hidden="true" /> <span data-e="label">{{ b.props.label }}</span>
                    </component>
                </div>

                <form v-else-if="b.type === 'search'" class="flex gap-2" role="search" @submit.prevent="search">
                    <input v-model="query" type="search" class="input min-w-0 flex-1" :placeholder="String(b.props.placeholder ?? '')" aria-label="Rechercher" />
                    <button type="submit" class="btn btn-navy"><Search class="size-4" aria-hidden="true" /> {{ b.props.label }}</button>
                </form>

                <!-- Éléments du site -->
                <div v-else-if="b.type === 'logo'" class="bb-flex">
                    <component :is="editor ? 'span' : Link" :href="editor ? undefined : '/'"><BrandLogo :light="b.props.light" :size="b.props.size" /></component>
                </div>

                <nav v-else-if="b.type === 'menu'" aria-label="Menu">
                    <ul class="m-0 flex list-none gap-5 p-0 text-sm font-medium" :class="b.props.vertical ? 'flex-col gap-2 text-left' : 'bb-flex'">
                        <li v-for="(m, i) in menu(b)" :key="i"><component :is="editor ? 'span' : 'a'" :href="editor ? undefined : m.url" v-bind="m.external ? { target: '_blank', rel: 'noopener' } : {}">{{ m.label }}</component></li>
                    </ul>
                    <p v-if="editor && !menu(b).length" class="bb-ph">Ce menu est vide : composez-le dans Constructeur › Menus.</p>
                </nav>

                <nav v-else-if="b.type === 'breadcrumb'" aria-label="Fil d’Ariane" class="bb-mut text-sm">
                    <component :is="editor ? 'span' : 'a'" :href="editor ? undefined : '/'">Accueil</component>
                    <span aria-hidden="true" class="mx-2">/</span>
                    <span aria-current="page" data-e="label">{{ b.props.label }}</span>
                </nav>

                <!-- HTML personnalisé (super-administrateur ; purifié et journalisé côté serveur) -->
                <div v-else-if="b.type === 'html'" class="bb-rich" v-html="b.props.code" />
            </div>
        </div>
    </template>

    <Teleport v-if="zoomed" to="body">
        <div class="fixed inset-0 z-[90] grid place-items-center bg-navy-900/90 p-4" role="dialog" aria-modal="true" aria-label="Image agrandie" tabindex="-1" @click="zoomed = null" @keydown.esc="zoomed = null">
            <button type="button" class="icon-btn absolute top-4 right-4 bg-white" aria-label="Fermer"><X class="size-5" aria-hidden="true" /></button>
            <img :src="zoomed" alt="" class="max-h-full max-w-full rounded-card" />
        </div>
    </Teleport>
</template>

<style>
.bb { position: relative; text-align: inherit; padding-block: var(--bb-py, 0); min-width: 0; }
.bb-w { width: 100%; max-width: var(--bb-w, var(--bb-d, 72rem)); margin-inline: auto; }
.bb-dark { color: #fff; --bb-head: #fff; --bb-muted: #c9d5e6; --bb-eyebrow: var(--color-gold-100); }
.bb .card { color: var(--color-ink); --bb-head: var(--color-navy); --bb-muted: var(--color-muted); --bb-eyebrow: var(--color-gold-700); }
.bb-h { color: var(--bb-head, var(--color-navy)); }
.bb-mut { color: var(--bb-muted, var(--color-muted)); }
.bb-eyebrow { font-size: 12px; font-weight: 700; letter-spacing: 0.18em; text-transform: uppercase; color: var(--bb-eyebrow, var(--color-gold-700)); }
.bb-ghost { border: 1px solid currentColor; color: var(--bb-head, var(--color-navy)); }
.bb-link { display: inline-flex; align-items: center; gap: 0.4rem; font-weight: 600; text-decoration: underline; }
.bb-badge { display: grid; width: 2.75rem; height: 2.75rem; flex: none; place-items: center; border-radius: 999px; background: var(--color-gold-100); color: var(--color-gold-700); }

/* L'alignement choisi (--bb-j) agit aussi sur les rangées de boutons et d'icônes. */
.bb-flex { display: flex; flex-wrap: wrap; align-items: center; gap: 0.75rem; justify-content: var(--bb-j, flex-start); }
.bb-stack { align-items: var(--bb-j, center); }

.bb-sec { display: flex; flex-direction: column; gap: var(--bb-gap); }
.bb-sec.bb-row { flex-direction: row; }
:where(.bb-row) > .bb { flex: 1 1 0; }
.bb-cover { position: absolute; inset: 0; z-index: 1; }
.bb-cols { display: grid; grid-template-columns: var(--bb-tpl); gap: var(--bb-gap); }
.bb-cols > * { display: flex; flex-direction: column; gap: 1rem; }
.bb-grid { display: grid; grid-template-columns: repeat(var(--n, 3), minmax(0, 1fr)); gap: var(--bb-gg, 1rem); }

.bb-hr { border: 0; border-top: 1px solid var(--color-line); margin-inline: auto; }
.bb-track { display: grid; grid-auto-flow: column; grid-auto-columns: calc((100% - (var(--per) - 1) * 1rem) / var(--per)); gap: 1rem; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: thin; }
.bb-track > * { scroll-snap-align: start; }
.bb-banner { position: relative; display: flex; align-items: center; justify-content: var(--bb-j, center); overflow: hidden; background: var(--color-navy); }
.bb-banner > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
.bb-shade { position: absolute; inset: 0; background: var(--color-navy-900); }
.bb-gray { filter: grayscale(1); opacity: 0.7; transition: filter 0.3s, opacity 0.3s; }
.bb-gray:hover { filter: none; opacity: 1; }
.bb-ph { display: block; border-radius: var(--radius-card, 14px); background: var(--color-navy-50); padding: 2rem 1rem; text-align: center; font-size: 0.875rem; color: var(--color-muted); }
.bb-drop-empty { min-height: 4rem; border: 1px dashed var(--color-navy-100); border-radius: 10px; }
[data-bb-empty] { display: none !important; }

.bb-rich > * + * { margin-top: 0.75rem; }
.bb-rich h2 { font-size: 1.5rem; font-weight: 700; color: var(--bb-head, var(--color-navy)); }
.bb-rich h3 { font-size: 1.2rem; font-weight: 600; color: var(--bb-head, var(--color-navy)); }
.bb-rich ul { list-style: disc; padding-left: 1.25rem; }
.bb-rich ol { list-style: decimal; padding-left: 1.25rem; }
.bb-rich a { text-decoration: underline; }
.bb-rich img { max-width: 100%; height: auto; border-radius: 12px; }
.bb-rich blockquote { border-left: 3px solid var(--color-gold); padding-left: 1rem; font-style: italic; }
.bb-rich table, .bb-table { width: 100%; border-collapse: collapse; text-align: left; }
.bb-rich th, .bb-rich td, .bb-table th, .bb-table td { border: 1px solid var(--color-line); padding: 0.55rem 0.75rem; }
.bb-table th { background: var(--color-navy); color: #fff; }
.bb-striped tbody tr:nth-child(even) { background: color-mix(in srgb, var(--color-navy) 6%, transparent); }
.bb-dropcap > p:first-child::first-letter { float: left; font-size: 3.2em; line-height: 0.9; font-weight: 700; padding-right: 0.5rem; color: var(--color-gold-700); }

/* Survols (aucun mouvement automatique). */
.bb-hv-lift, .bb-hv-zoom, .bb-hv-shadow, .bb-hv-fade { transition: transform 0.25s, box-shadow 0.25s, opacity 0.25s; }
.bb-hv-lift:hover { transform: translateY(-6px); }
.bb-hv-zoom:hover { transform: scale(1.03); }
.bb-hv-shadow:hover { box-shadow: 0 24px 48px -24px rgba(6, 30, 58, 0.4); }
.bb-hv-fade:hover { opacity: 0.75; }

@media (max-width: 1024px) {
    .bb-grid { grid-template-columns: repeat(var(--n2, 2), minmax(0, 1fr)); }
}
@media (max-width: 767px) {
    .bb-grid { grid-template-columns: 1fr; }
    .bb-stats .bb-grid, .bb-logos .bb-grid, .bb-gallery .bb-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .bb-sec.bb-row:not(.bb-row-m) { flex-direction: column; }
    .bb-cols { grid-template-columns: 1fr; }
    .bb-cols.bb-rev { display: flex; flex-direction: column-reverse; }
}
</style>
