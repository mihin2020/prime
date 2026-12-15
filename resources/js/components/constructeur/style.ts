import type { Block } from './blocks';

/** CSS de chaque bloc d'après ses réglages. Les valeurs sont déjà contrôlées par le serveur. */
const FONTS: Record<string, string> = { serif: 'Georgia,"Times New Roman",serif', mono: 'ui-monospace,Consolas,monospace', system: 'system-ui,sans-serif' };
const SHADOWS: Record<string, string> = { none: 'none', sm: '0 2px 8px rgba(6,30,58,.08)', md: '0 14px 30px -14px rgba(6,30,58,.28)', lg: '0 30px 60px -24px rgba(6,30,58,.42)' };
const HEADS = ':is(h1,h2,h3,h4,h5,h6)';
const TEXTS = ':is(p,li,dd,dt,blockquote,figcaption,summary,td,th,.bb-rich,.bb-txt)';
const set = (v: unknown) => v !== undefined && v !== null && v !== '';

function rules(id: string, s: Record<string, any>, x: string): string {
    const g = (k: string) => s[k + x];
    const base = x === '';
    const out: Record<string, string[]> = {};
    const add = (sel: string, css: string) => (out[sel] ??= []).push(css);
    const px = (k: string, prop: string, sel = '') => set(g(k)) && add(sel, `${prop}:${g(k)}px`);
    const raw = (k: string, prop: string, sel = '', unit = '') => set(g(k)) && add(sel, `${prop}:${g(k)}${unit}`);

    raw('align', 'text-align');
    if (set(g('align'))) add('', `--bb-j:${{ left: 'flex-start', center: 'center', right: 'flex-end' }[g('align') as string] ?? 'flex-start'}`);
    for (const [k, p] of [['pt', 'padding-top'], ['pr', 'padding-right'], ['pb', 'padding-bottom'], ['pl', 'padding-left'], ['mt', 'margin-top'], ['mr', 'margin-right'], ['mb', 'margin-bottom'], ['ml', 'margin-left']]) px(k, p);
    if (set(g('w'))) add('', `flex:0 0 auto;width:calc(${g('w')}% - var(--bb-gap,0px)*${(1 - g('w') / 100).toFixed(3)})`);
    px('maxw', '--bb-w');
    px('minh', 'min-height');
    raw('order', 'order');
    px('br', 'border-radius');
    px('h_fs', 'font-size', HEADS);
    raw('h_lh', 'line-height', HEADS, '%');
    px('t_fs', 'font-size', TEXTS);
    raw('t_lh', 'line-height', TEXTS, '%');
    px('b_fs', 'font-size', '.btn');

    if (base) {
        if (s.full) add('', '--bb-w:none');
        if (s.fit) add('', 'flex:none;width:auto;container-type:normal');
        for (const [p, sel] of [['h', HEADS], ['t', TEXTS]] as const) {
            raw(`${p}_color`, 'color', sel);
            raw(`${p}_fw`, 'font-weight', sel);
            raw(`${p}_tt`, 'text-transform', sel);
            if (FONTS[s[`${p}_ff`]]) add(sel, `font-family:${FONTS[s[`${p}_ff`]]}`);
        }
        px('h_ls', 'letter-spacing', HEADS);
        raw('a_color', 'color', 'a:not(.btn)');
        raw('b_bg', 'background-color', '.btn');
        raw('b_color', 'color', '.btn');
        raw('b_hover', 'background-color', '.btn:hover');
        px('b_br', 'border-radius', '.btn');
        raw('c_bg', 'background-color', '.card');
        px('c_br', 'border-radius', '.card');
        raw('i_color', 'color', '.bb-ico');
        px('m_br', 'border-radius', 'img');
        if (s.bg === 'color') raw('bg_color', 'background-color');
        if (s.bg === 'gradient2') add('', `background-image:linear-gradient(${s.bg_angle ?? 135}deg,${s.bg_color || '#0a325d'},${s.bg_color2 || '#c19537'})`);
        if (s.bg === 'image' && s.bg_image) {
            const shade = (s.bg_shade ?? 55) / 100;
            add('', `background-image:linear-gradient(rgba(6,30,58,${shade}),rgba(6,30,58,${shade})),url(${JSON.stringify(String(s.bg_image))});background-size:${s.bg_size || 'cover'};background-position:${s.bg_pos || 'center'};background-repeat:no-repeat${s.bg_fixed ? ';background-attachment:fixed' : ''}`);
        }
        if (set(s.bw)) add('', `border:${s.bw}px ${s.bs || 'solid'} ${s.bc || 'var(--color-line)'}`);
        if (SHADOWS[s.shadow]) add('', `box-shadow:${SHADOWS[s.shadow]}`);
        raw('opacity', 'opacity', '', '%');
        raw('rotate', 'rotate', '', 'deg');
        if (set(s.z)) add('', `position:relative;z-index:${s.z}`);
        if (s.sticky) add('', `position:sticky;top:0;z-index:${s.z ?? 30}`);
    }
    const me = `[data-b="${id}"]`;
    let css = Object.entries(out).map(([sel, d]) => `${me}${sel ? ` ${sel}` : ''}{${d.join(';')}}`).join('');
    if (base && s.css) css += `${me}{${s.css}}`;
    return css;
}

/** Feuille de style d'un arbre ; les enfants viennent après leur conteneur pour garder la priorité. */
export function cssFor(blocks: Block[]): string {
    let all = '';
    let tablet = '';
    let mobile = '';
    let desktop = '';
    let tabletOnly = '';
    const walk = (list: Block[]) => {
        for (const b of list) {
            const s = b.style ?? {};
            all += rules(b.id, s, '');
            tablet += rules(b.id, s, '_t');
            mobile += rules(b.id, s, '_m');
            const hide = `[data-b="${b.id}"]{display:none!important}`;
            if (s.desktop === false) desktop += hide;
            if (s.tablet === false) tabletOnly += hide;
            if (s.mobile === false) mobile += hide;
            walk(b.children ?? []);
        }
    };
    walk(blocks);
    return all
        + (desktop && `@media (min-width:1025px){${desktop}}`)
        + (tabletOnly && `@media (min-width:768px) and (max-width:1024px){${tabletOnly}}`)
        + (tablet && `@media (max-width:1024px){${tablet}}`)
        + (mobile && `@media (max-width:767px){${mobile}}`);
}

/** Vrai si le bloc a au moins un réglage : sinon une section d'origine garde exactement sa mise en page. */
export const hasStyle = (b: Block) => Object.entries(b.style ?? {}).some(([k, v]) => set(v) && v !== false && !(['desktop', 'tablet', 'mobile'].includes(k) && v === true));
