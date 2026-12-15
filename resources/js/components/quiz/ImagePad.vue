<script setup lang="ts">
import type { Point, Zone } from './types';
import { ref } from 'vue';

/** Image cliquable : dessiner des zones (formateur) ou placer des repères (apprenant). Tout est en pourcentage. */
const props = defineProps<{ src: string; mode: 'zones' | 'points'; count?: number }>();
const zones = defineModel<Zone[]>('zones', { default: () => [] });
const points = defineModel<Point[]>('points', { default: () => [] });

const box = ref<HTMLElement | null>(null);
const draft = ref<Zone | null>(null);
let start: Point | null = null;
const clamp = (v: number) => Math.min(100, Math.max(0, Math.round(v * 100) / 100));
function at(e: PointerEvent): Point {
    const r = box.value!.getBoundingClientRect();
    return [clamp(((e.clientX - r.left) / r.width) * 100), clamp(((e.clientY - r.top) / r.height) * 100)];
}
function down(e: PointerEvent) {
    if (props.mode === 'points') {
        points.value = [...points.value, at(e)].slice(-(props.count ?? 1));
        return;
    }
    start = at(e);
    box.value?.setPointerCapture(e.pointerId);
}
function move(e: PointerEvent) {
    if (!start) return;
    const [x, y] = at(e);
    draft.value = { x: Math.min(start[0], x), y: Math.min(start[1], y), w: Math.abs(x - start[0]), h: Math.abs(y - start[1]) };
}
function up() {
    if (draft.value && draft.value.w >= 1 && draft.value.h >= 1) zones.value = [...zones.value, draft.value];
    draft.value = null;
    start = null;
}
const style = (z: Zone) => ({ left: `${z.x}%`, top: `${z.y}%`, width: `${z.w}%`, height: `${z.h}%` });
</script>

<template>
    <div ref="box" class="relative w-full max-w-[640px] cursor-crosshair touch-none overflow-hidden rounded-xl border border-line select-none" @pointerdown.prevent="down" @pointermove="move" @pointerup="up">
        <img :src="src" alt="Image de la question" class="pointer-events-none block w-full" draggable="false" />
        <template v-if="mode === 'zones'">
            <button v-for="(z, i) in zones" :key="i" type="button" class="absolute cursor-pointer border-2 border-gold bg-gold/25 text-xs font-bold text-navy" :style="style(z)" :aria-label="`Retirer la zone ${i + 1}`" title="Retirer la zone" @pointerdown.stop @click="zones = zones.filter((_, k) => k !== i)">{{ i + 1 }}</button>
            <span v-if="draft" class="absolute border-2 border-dashed border-navy bg-navy/10" :style="style(draft)" />
        </template>
        <template v-else>
            <button v-for="(p, i) in points" :key="i" type="button" class="absolute grid size-7 -translate-x-1/2 -translate-y-1/2 cursor-pointer place-items-center rounded-full border-2 border-white bg-gold text-xs font-bold text-navy shadow" :style="{ left: `${p[0]}%`, top: `${p[1]}%` }" :aria-label="`Retirer le repère ${i + 1}`" title="Retirer le repère" @pointerdown.stop @click="points = points.filter((_, k) => k !== i)">{{ i + 1 }}</button>
        </template>
    </div>
</template>
