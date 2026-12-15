import type { Point, Zone } from './types';

export interface QuestionData {
    pairs: { left: string; right: string }[];
    items: string[];
    text: string;
    images: { url: string; answer: string }[];
    image: string;
    zones: Zone[];
    min: number;
    max: number;
    step: number;
    unit: string;
    from: number | null;
    to: number | null;
    points: Point[];
    size: number;
}

export const blankData = (type: string): QuestionData => ({
    pairs: [{ left: '', right: '' }, { left: '', right: '' }],
    items: ['', '', ''],
    text: '',
    images: [],
    image: '',
    zones: [],
    min: type === 'graph' ? -5 : 0,
    max: type === 'graph' ? 5 : 100,
    step: 1,
    unit: '',
    from: null,
    to: null,
    points: [],
    size: 3,
});
