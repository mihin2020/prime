import { DomText, norm } from '@/lib/domText';
import { onBeforeUnmount, onMounted, watch, type Ref } from 'vue';
import { BLOCK_MAP, type Block } from './blocks';

/**
 * Côté aperçu de l'éditeur (page affichée dans le cadre) : sélection, édition sur place,
 * glisser-déposer et échanges avec l'éditeur par postMessage (même origine uniquement).
 */
export interface CanvasApi {
    host: Ref<HTMLElement | null>;
    selected: Ref<string | null>;
    /** Remplacements de textes appliqués à une section d'origine. */
    textsOf: (el: Element) => DomText | undefined;
    onState: (state: Record<string, any>) => void;
    ready: () => Record<string, any>;
    blocks: () => Block[];
}

const post = (type: string, data: Record<string, any> = {}) => window.parent.postMessage({ from: 'bb-canvas', type, ...JSON.parse(JSON.stringify(data)) }, window.location.origin);

/** Contenus modifiables d'une section d'origine, tels qu'ils sont avant remplacement. */
export function partContent(el: HTMLElement, dt: DomText) {
    const texts = new Set<string>();
    const images = new Set<string>();
    const links = new Set<string>();
    const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
    for (let n = walker.nextNode(); n; n = walker.nextNode()) {
        if ((n as Text).parentElement?.closest('script,style,[data-bb-ui]')) continue;
        const source = dt.sourceOf(n as Text);
        if (/[\p{L}\p{N}]/u.test(source)) texts.add(source);
    }
    const all = [el, ...Array.from(el.querySelectorAll<HTMLElement>('*'))];
    for (const e of all) {
        if (e.hasAttribute('placeholder')) texts.add(norm(dt.attrSource(e, 'placeholder')));
        if (e instanceof HTMLImageElement) images.add(dt.attrSource(e, 'src'));
        const style = e.getAttribute('style') ?? '';
        if (style.includes('url(')) for (const m of dt.attrSource(e, 'style').matchAll(/url\((["']?)(.*?)\1\)/g)) images.add(m[2]);
        if (e instanceof HTMLAnchorElement && e.hasAttribute('href')) links.add(dt.attrSource(e, 'href'));
    }
    return { texts: [...texts], images: [...images], links: [...links] };
}

export function useCanvas(api: CanvasApi) {
    let toolbar: HTMLDivElement | null = null;
    let line: HTMLDivElement | null = null;
    let popover: HTMLDivElement | null = null;
    let dragged: string | null = null;
    let drop: { parent: string | null; slot: number; before: string | null } | null = null;

    const el = (id: string) => api.host.value?.querySelector<HTMLElement>(`[data-b="${id}"]`) ?? null;

    /** Bloc, liste de ses frères et parent, d'après l'arbre. */
    function find(id: string, list = api.blocks(), parent: Block | null = null): { block: Block; list: Block[]; parent: Block | null } | null {
        for (const block of list) {
            if (block.id === id) return { block, list, parent };
            const inside = find(id, block.children ?? [], block);
            if (inside) return inside;
        }
        return null;
    }

    function ui<K extends keyof HTMLElementTagNameMap>(tag: K, css: string, text = ''): HTMLElementTagNameMap[K] {
        const node = document.createElement(tag);
        node.setAttribute('data-bb-ui', '');
        node.style.cssText = css;
        node.textContent = text;
        return node;
    }

    function place() {
        const target = api.selected.value ? el(api.selected.value) : null;
        const found = api.selected.value ? find(api.selected.value) : null;
        api.host.value?.querySelectorAll('[data-bb-on]').forEach((n) => n.removeAttribute('data-bb-on'));
        if (!toolbar) return;
        if (!target || !found) return void (toolbar.style.display = 'none');
        target.setAttribute('data-bb-on', '');
        const rect = target.getBoundingClientRect();
        // Bloc sorti de l'écran : sa barre d'outils disparaît avec lui.
        if (rect.bottom < 0 || rect.top > innerHeight) return void (toolbar.style.display = 'none');
        toolbar.style.display = 'flex';
        toolbar.style.top = `${Math.max(0, rect.top - 30)}px`;
        toolbar.style.left = `${Math.max(0, rect.left)}px`;
        toolbar.firstElementChild!.textContent = BLOCK_MAP[found.block.type]?.label ?? found.block.type;
    }

    function select(id: string | null) {
        api.selected.value = id;
        post('select', { id });
        sendPart(id);
        requestAnimationFrame(place);
    }

    function sendPart(id: string | null) {
        const node = id ? el(id) : null;
        const dt = node && api.textsOf(node);
        if (node && dt && node.dataset.bt === 'page_part') post('partContent', { id, ...partContent(node, dt) });
    }

    /** Petite fenêtre de saisie pour un texte d'une section d'origine. */
    function editPartText(target: HTMLElement, id: string, node: Text, dt: DomText) {
        popover?.remove();
        const from = dt.sourceOf(node);
        const rect = target.getBoundingClientRect();
        popover = ui('div', `position:fixed;z-index:2147483000;top:${Math.min(innerHeight - 170, rect.bottom + 6)}px;left:${Math.max(8, Math.min(rect.left, innerWidth - 348))}px;width:340px;padding:10px;background:#fff;border:1px solid #cbd5e1;border-radius:12px;box-shadow:0 20px 40px -12px rgba(6,30,58,.35)`);
        const area = ui('textarea', 'width:100%;height:90px;padding:8px;border:1px solid #cbd5e1;border-radius:8px;font:14px/1.4 system-ui;color:#0f172a');
        area.value = norm(node.data);
        const row = ui('div', 'display:flex;justify-content:flex-end;gap:8px;margin-top:8px');
        const cancel = ui('button', 'padding:6px 12px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;font:600 13px system-ui;cursor:pointer;color:#0f172a', 'Annuler');
        const ok = ui('button', 'padding:6px 14px;border:0;border-radius:8px;background:#0a325d;color:#fff;font:600 13px system-ui;cursor:pointer', 'Appliquer');
        const close = () => popover?.remove();
        cancel.onclick = close;
        ok.onclick = () => {
            post('partText', { id, from, to: norm(area.value) });
            close();
        };
        area.onkeydown = (e) => {
            if (e.key === 'Escape') close();
            if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) ok.click();
        };
        row.append(cancel, ok);
        popover.append(area, row);
        document.body.append(popover);
        area.focus();
    }

    /** Texte simple (`data-e`) ou riche (`data-r`) modifié directement dans la page. */
    function editInPlace(field: HTMLElement, id: string) {
        if (field.isContentEditable) return;
        const rich = field.hasAttribute('data-r');
        const path = field.getAttribute(rich ? 'data-r' : 'data-e')!;
        const before = rich ? field.innerHTML : field.innerText;
        field.setAttribute('contenteditable', rich ? 'true' : 'plaintext-only');
        field.focus();
        const done = () => {
            field.removeAttribute('contenteditable');
            field.removeEventListener('blur', done);
            const value = rich ? field.innerHTML : field.innerText.replace(/\n+$/, '');
            if (value !== before) post('input', { id, path, value });
        };
        field.addEventListener('blur', done);
    }

    function click(e: MouseEvent) {
        const target = e.target as HTMLElement;
        if (target.closest('[data-bb-ui]')) return;
        // Onglets, flèches de carrousel et questions restent utilisables dans l'aperçu.
        const live = target.closest('[data-bb-live],summary');
        if (!live) {
            e.preventDefault();
            e.stopPropagation();
        }
        if (target.isContentEditable) return;
        const block = api.host.value?.contains(target) ? target.closest<HTMLElement>('[data-b]') : null;
        const id = block?.dataset.b ?? null;
        const again = id !== null && id === api.selected.value;
        select(id);
        const field = target.closest<HTMLElement>('[data-e],[data-r]');
        if (again && field && id && !live && block!.contains(field)) editInPlace(field, id);
    }

    function dblclick(e: MouseEvent) {
        const target = e.target as HTMLElement;
        if (target.closest('[data-bb-ui]') || target.isContentEditable) return;
        e.preventDefault();
        const block = target.closest<HTMLElement>('[data-b]');
        const id = block?.dataset.b;
        if (!block || !id || !api.host.value?.contains(block)) return;
        if (block.dataset.bt !== 'page_part') {
            const field = target.closest<HTMLElement>('[data-e],[data-r]');
            if (field) editInPlace(field, id);
            return;
        }
        const dt = api.textsOf(block);
        if (!dt) return;
        const image = target.closest('img');
        if (image) return post('partImage', { id, from: dt.attrSource(image, 'src') });
        const node = Array.from(target.childNodes).find((n): n is Text => n.nodeType === Node.TEXT_NODE && !!norm((n as Text).data));
        if (node) editPartText(target, id, node, dt);
    }

    /** Où déposer : dans une zone de conteneur ou de colonne, sinon au premier niveau. */
    function locate(e: DragEvent) {
        const target = e.target as HTMLElement;
        const zone = target.closest<HTMLElement>('[data-drop]');
        const inside = zone && api.host.value?.contains(zone) ? zone : null;
        const parent = inside?.dataset.drop ?? null;
        const slot = Number(inside?.dataset.slot ?? 0);
        const siblings = (parent ? (find(parent)?.block.children ?? []).filter((c) => Number(c.slot ?? 0) === slot) : api.blocks())
            .filter((b) => b.id !== dragged)
            .map((b) => ({ id: b.id, rect: el(b.id)?.getBoundingClientRect() }))
            .filter((b): b is { id: string; rect: DOMRect } => !!b.rect && b.rect.height > 0);
        const row = inside?.classList.contains('bb-row') && getComputedStyle(inside).flexDirection === 'row';
        const next = siblings.find((s) => (row ? e.clientX < s.rect.left + s.rect.width / 2 : e.clientY < s.rect.top + s.rect.height / 2));
        const last = siblings[siblings.length - 1];
        const box = inside?.getBoundingClientRect() ?? api.host.value!.getBoundingClientRect();
        const edge = next ? next.rect : (last?.rect ?? box);
        Object.assign(line!.style, {
            display: 'block',
            left: `${row ? (next ? edge.left : edge.right) - 2 : edge.left}px`,
            top: `${row ? edge.top : next ? edge.top - 2 : last ? edge.bottom : box.top}px`,
            width: row ? '4px' : `${edge.width}px`,
            height: row ? `${edge.height}px` : '4px',
        });
        drop = { parent, slot, before: next?.id ?? null };
    }

    function dragover(e: DragEvent) {
        if (!e.dataTransfer?.types.includes('text/plain')) return;
        e.preventDefault();
        locate(e);
    }
    function dragend() {
        if (line) line.style.display = 'none';
        drop = null;
        dragged = null;
    }
    function onDrop(e: DragEvent) {
        e.preventDefault();
        let data: { type?: string; id?: string; template?: string } | null = null;
        try {
            data = JSON.parse(e.dataTransfer?.getData('text/plain') ?? '')?.bb ?? null;
        } catch {
            /* ce qui est déposé ne vient pas de l'éditeur */
        }
        if (data && drop) post('drop', { payload: data, ...drop });
        dragend();
    }

    function keydown(e: KeyboardEvent) {
        const target = e.target as HTMLElement;
        if (target.isContentEditable || /^(INPUT|TEXTAREA)$/.test(target.tagName)) {
            if (e.key === 'Escape' || (e.key === 'Enter' && target.getAttribute('contenteditable') === 'plaintext-only' && !e.shiftKey)) target.blur();
            return;
        }
        const ctrl = e.ctrlKey || e.metaKey;
        if ((ctrl && ['z', 'y', 's', 'c', 'v', 'd'].includes(e.key.toLowerCase())) || e.key === 'Delete' || e.key === 'Escape') {
            e.preventDefault();
            post('key', { key: e.key.toLowerCase(), ctrl, shift: e.shiftKey });
        }
    }

    function message(e: MessageEvent) {
        if (e.origin !== window.location.origin || e.source !== window.parent || e.data?.from !== 'bb-editor') return;
        if (e.data.type === 'state') {
            api.onState(e.data);
            api.selected.value = e.data.selected ?? null;
            requestAnimationFrame(() => {
                place();
                if (e.data.refresh) sendPart(api.selected.value);
            });
        }
        if (e.data.type === 'reveal') el(e.data.id)?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function build() {
        toolbar = ui('div', 'position:fixed;z-index:2147482000;display:none;align-items:center;gap:2px;height:30px;padding:0 4px;background:#c19537;color:#061e3a;border-radius:8px 8px 0 0;font:600 12px system-ui');
        toolbar.append(ui('span', 'padding:0 8px;white-space:nowrap'));
        const button = (label: string, text: string, run: () => void) => {
            const b = ui('button', 'width:26px;height:24px;border:0;background:transparent;color:inherit;font:700 14px system-ui;cursor:pointer;border-radius:6px', text);
            b.title = label;
            b.setAttribute('aria-label', label);
            b.onclick = run;
            toolbar!.append(b);
            return b;
        };
        const act = (name: string) => () => api.selected.value && post('action', { name, id: api.selected.value });
        const handle = button('Déplacer (glisser)', '✥', () => {});
        handle.draggable = true;
        handle.style.cursor = 'grab';
        handle.addEventListener('dragstart', (e) => {
            dragged = api.selected.value;
            e.dataTransfer?.setData('text/plain', JSON.stringify({ bb: { id: dragged } }));
            const node = dragged ? el(dragged) : null;
            if (node) e.dataTransfer?.setDragImage(node, 20, 20);
        });
        handle.addEventListener('dragend', dragend);
        button('Monter', '↑', act('up'));
        button('Descendre', '↓', act('down'));
        button('Dupliquer', '⧉', act('duplicate'));
        button('Sélectionner le conteneur', '⬒', act('parent'));
        button('Supprimer', '✕', act('delete'));
        line = ui('div', 'position:fixed;z-index:2147482500;display:none;background:#c19537;border-radius:2px;pointer-events:none');
        const style = document.createElement('style');
        style.textContent = '[data-bb-on]{outline:2px solid #c19537!important;outline-offset:-2px}.bb-region [data-b]:not([data-bb-on]):hover{outline:1px dashed #0a325d;outline-offset:-1px}.bb-region{min-height:120px}[contenteditable]{outline:2px solid #0a325d!important;cursor:text}';
        style.setAttribute('data-bb-ui', '');
        document.head.append(style);
        document.body.append(toolbar, line);
        return style;
    }

    let style: HTMLStyleElement | null = null;
    const listeners: [EventTarget, string, any][] = [
        [document, 'click', click], [document, 'dblclick', dblclick], [document, 'dragover', dragover], [document, 'drop', onDrop],
        [document, 'keydown', keydown], [window, 'message', message], [window, 'scroll', place], [window, 'resize', place],
    ];

    onMounted(() => {
        style = build();
        listeners.forEach(([t, n, f]) => t.addEventListener(n, f, true));
        requestAnimationFrame(() => post('ready', api.ready()));
    });
    onBeforeUnmount(() => {
        listeners.forEach(([t, n, f]) => t.removeEventListener(n, f, true));
        [toolbar, line, popover, style].forEach((n) => n?.remove());
    });
    watch(api.selected, () => requestAnimationFrame(place));
}
