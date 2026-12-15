import { newBlock, type Block } from './blocks';

/** Sections prêtes à l'emploi proposées dans l'onglet « Modèles ». */
const section = (children: Block[], style: Record<string, any> = {}) => newBlock('section', {}, style, children);
const title = (t: string, sub = '') => newBlock('heading', { title: t, subtitle: sub }, { align: 'center' });

export const READY_SECTIONS: { name: string; build: () => Block[] }[] = [
    { name: 'En-tête de page avec image', build: () => [newBlock('hero', { layout: 'right', image: '/images/photos/pexels-6684514.jpg' }, { bg: 'soft', padding: 'lg' })] },
    { name: 'Bannière sur photo', build: () => [newBlock('banner')] },
    { name: 'Trois avantages', build: () => [section([title('Pourquoi nous choisir', 'Trois raisons concrètes.'), newBlock('cards')])] },
    { name: 'Texte et image', build: () => [newBlock('image_text')] },
    { name: 'Chiffres clés sur fond bleu', build: () => [newBlock('stats', {}, { bg: 'navy' })] },
    { name: 'Étapes du parcours', build: () => [section([title('Comment ça marche'), newBlock('steps')], { bg: 'soft' })] },
    { name: 'Formations à la une', build: () => [newBlock('programmes')] },
    { name: 'Témoignages', build: () => [section([title('Ils en parlent'), newBlock('testimonials')])] },
    { name: 'Tarifs', build: () => [section([title('Nos formules'), newBlock('pricing')], { bg: 'soft' })] },
    { name: 'Questions fréquentes', build: () => [section([title('Questions fréquentes'), newBlock('faq')])] },
    { name: 'Appel à l’action', build: () => [newBlock('cta', {}, { bg: 'gradient', align: 'center' })] },
    { name: 'Coordonnées et carte', build: () => [newBlock('columns', {}, {}, [{ ...newBlock('contact_info'), slot: 0 }, { ...newBlock('map'), slot: 1 }])] },
];
