import type { Component } from 'vue';
import catalog from '../../../../app/Modules/Constructeur/catalog.json';
import { ICONS } from './icons';

/** Arbre de blocs : validé côté serveur avec le même catalogue (app/Modules/Constructeur/catalog.json). */
export interface Block {
    id: string;
    type: string;
    props: Record<string, any>;
    style: Record<string, any>;
    children: Block[];
    slot?: number;
    hidden?: boolean;
}
export type FieldKind = 'text' | 'textarea' | 'rich' | 'code' | 'css' | 'url' | 'media' | 'icon' | 'select' | 'number' | 'toggle' | 'color' | 'datetime' | 'id' | 'form' | 'list';
export interface FieldDef {
    key: string;
    label: string;
    kind: FieldKind;
    options?: { value: string; label: string }[];
    int?: boolean;
    min?: number;
    max?: number;
    unit?: string;
    item?: FieldDef[];
    maxItems?: number;
    altKey?: string;
    optional?: boolean;
    responsive?: boolean;
    default?: unknown;
    help?: string;
}
export interface BlockDef {
    type: string;
    label: string;
    group: string;
    icon: Component;
    fields: FieldDef[];
    defaults: Record<string, any>;
    container?: boolean;
    restricted?: boolean;
    internal?: boolean;
}
export interface StyleGroup {
    tab: 'style' | 'advanced';
    title: string;
    fields: FieldDef[];
}

export const BLOCKS: BlockDef[] = catalog.widgets.map((w) => ({ ...w, icon: ICONS[w.icon] ?? ICONS.square }) as unknown as BlockDef);
export const BLOCK_MAP: Record<string, BlockDef> = Object.fromEntries(BLOCKS.map((b) => [b.type, b]));
export const STYLE_GROUPS = catalog.style as unknown as StyleGroup[];
export const MAX_DEPTH: number = catalog.maxDepth;

export const uid = () => Math.random().toString(36).slice(2, 12);
const copy = <T>(v: T): T => JSON.parse(JSON.stringify(v));

export function newBlock(type: string, props: Record<string, any> = {}, style: Record<string, any> = {}, children: Block[] = []): Block {
    return { id: uid(), type, props: { ...copy(BLOCK_MAP[type].defaults), ...props }, style, children, hidden: false };
}

/** Copie profonde avec de nouveaux identifiants. */
export function cloneBlock(b: Block): Block {
    const out = copy(b);
    const reid = (x: Block) => {
        x.id = uid();
        x.children?.forEach(reid);
    };
    reid(out);
    return out;
}

/** Les objets vides arrivent du serveur sous forme de listes `[]` : on les normalise. */
export function normalize(list: Block[]): Block[] {
    return (list ?? []).map((b) => ({ ...b, props: Array.isArray(b.props) ? {} : { ...b.props }, style: Array.isArray(b.style) ? {} : { ...b.style }, children: normalize(b.children ?? []) }));
}

export function blockSummary(b: Block): string {
    const p = b.props ?? {};
    const text = p.name || p.title || p.quote || p.label || (p.html ? String(p.html).replace(/<[^>]+>/g, ' ') : '') || p.items?.[0]?.title || '';
    return String(text).replace(/\s+/g, ' ').trim().slice(0, 40);
}
