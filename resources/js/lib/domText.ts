/**
 * Remplacement de textes, d'images et de liens dans une partie de page déjà affichée.
 * Sert aux sections d'origine modifiées dans l'éditeur et à la traduction en anglais.
 * Les nœuds gérés par Vue sont conservés : seul leur contenu change, et il est réappliqué si Vue le met à jour.
 */
export interface Rules {
    /** Texte affiché (espaces normalisés) → remplacement, ou undefined pour le laisser tel quel. */
    text: (source: string) => string | undefined;
    image?: (source: string) => string | undefined;
    link?: (source: string) => string | undefined;
}

export const norm = (s: string) => s.replace(/\s+/g, ' ').trim();
const ATTRS = ['placeholder', 'aria-label', 'title', 'alt'];
const SKIP = 'script,style,noscript,code,[data-no-translate],[data-bb-ui],[contenteditable]';

type Done = { source: string; out: string };

export class DomText {
    private texts = new WeakMap<Text, Done>();
    private attrs = new WeakMap<Element, Record<string, Done>>();
    private observer: MutationObserver | null = null;

    constructor(
        private root: HTMLElement,
        private rules: Rules,
    ) {}

    start() {
        this.run(this.root);
        this.observer = new MutationObserver((list) => {
            for (const m of list) {
                if (m.type === 'characterData') this.text(m.target as Text);
                else if (m.type === 'attributes') this.element(m.target as Element);
                else m.addedNodes.forEach((n) => this.run(n));
            }
        });
        this.observer.observe(this.root, { subtree: true, childList: true, characterData: true, attributes: true, attributeFilter: [...ATTRS, 'src', 'href', 'style'] });
    }

    stop() {
        this.observer?.disconnect();
        this.observer = null;
    }

    update(rules: Rules) {
        this.rules = rules;
        this.run(this.root);
    }

    /** Texte d'origine d'un nœud (avant remplacement). */
    sourceOf(node: Text): string {
        const done = this.texts.get(node);
        return norm(done && done.out === node.data ? done.source : node.data);
    }

    attrSource(el: Element, name: string): string {
        const done = this.attrs.get(el)?.[name];
        const current = el.getAttribute(name) ?? '';
        return done && done.out === current ? done.source : current;
    }

    private run(node: Node) {
        if (node.nodeType === Node.TEXT_NODE) return this.text(node as Text);
        if (!(node instanceof Element)) return;
        if (node.matches(SKIP)) return;
        this.element(node);
        node.childNodes.forEach((c) => this.run(c));
    }

    private text(node: Text) {
        const parent = node.parentElement;
        if (!parent || parent.closest(SKIP)) return;
        const done = this.texts.get(node);
        const source = done && done.out === node.data ? done.source : node.data;
        const key = norm(source);
        if (!key) return;
        const to = this.rules.text(key);
        const out = to === undefined ? source : to === '' ? '' : (/^\s/.test(source) ? ' ' : '') + to + (/\s$/.test(source) ? ' ' : '');
        this.texts.set(node, { source, out });
        if (node.data !== out) node.data = out;
        // Un texte vidé masque l'élément qui ne contenait que lui.
        if (to === '' && parent !== this.root && !norm(parent.textContent ?? '') && !parent.querySelector('img,svg,input')) parent.setAttribute('data-bb-empty', '');
        else if (to !== '' && parent.hasAttribute('data-bb-empty')) parent.removeAttribute('data-bb-empty');
    }

    private attr(el: Element, name: string, change: (source: string) => string | undefined) {
        const current = el.getAttribute(name);
        if (current === null) return;
        const all = this.attrs.get(el) ?? {};
        const source = all[name]?.out === current ? all[name].source : current;
        const out = change(source) ?? source;
        all[name] = { source, out };
        this.attrs.set(el, all);
        if (out !== current) el.setAttribute(name, out);
    }

    private element(el: Element) {
        if (el.closest(SKIP)) return;
        for (const a of ATTRS) if (el.hasAttribute(a)) this.attr(el, a, (s) => this.rules.text(norm(s)));
        const { image, link } = this.rules;
        if (image && el instanceof HTMLImageElement) {
            this.attr(el, 'src', image);
            el.toggleAttribute('data-bb-empty', image(this.attrSource(el, 'src')) === '');
        }
        if (image && (el.getAttribute('style') ?? '').includes('url('))
            this.attr(el, 'style', (s) => s.replace(/url\((["']?)(.*?)\1\)/g, (all, _q, u: string) => {
                const to = image(u);
                return to === undefined ? all : to === '' ? 'none' : `url("${to}")`;
            }));
        if (link && el instanceof HTMLAnchorElement) this.attr(el, 'href', link);
    }
}
