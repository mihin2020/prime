<script setup lang="ts">
import GraphPad from './GraphPad.vue';
import ImagePad from './ImagePad.vue';
import type { Point, QuizQuestion } from './types';
import { ArrowDown, ArrowUp, GripVertical } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Réponse de l'apprenant à une question, quel que soit son type. */
const props = defineProps<{ q: QuizQuestion }>();
// La forme de la réponse dépend du type de la question (voir types.ts).
const value = defineModel<any>({ required: true });

const set = (key: string | number, v: string) => (value.value = { ...value.value, [key]: v });
const setBlank = (i: number, v: string) => (value.value = (value.value as string[]).map((x, k) => (k === i ? v : x)));
const text = (key: string) => props.q.options.find((o) => o.key === key)?.text ?? '';

const dragged = ref<number | null>(null);
function move(from: number, to: number) {
    const list = [...value.value];
    if (to < 0 || to >= list.length || from === to) return;
    const [item] = list.splice(from, 1);
    list.splice(to, 0, item);
    value.value = list;
}

// Puzzle : on échange deux pièces (clic sur l'une puis sur l'autre, ou glisser-déposer).
const size = computed(() => props.q.extra.size ?? 3);
const picked = ref<number | null>(null);
function swap(a: number, b: number) {
    const list = [...value.value];
    [list[a], list[b]] = [list[b], list[a]];
    value.value = list;
}
function pick(i: number) {
    if (picked.value === null) picked.value = i;
    else {
        swap(picked.value, i);
        picked.value = null;
    }
}
function drop(i: number) {
    if (dragged.value !== null) swap(dragged.value, i);
    dragged.value = null;
}
const tileStyle = (tile: number) => {
    const n = size.value;
    return {
        backgroundImage: `url("${props.q.extra.image}")`,
        backgroundSize: `${n * 100}% ${n * 100}%`,
        backgroundPosition: `${((tile % n) / (n - 1)) * 100}% ${(Math.floor(tile / n) / (n - 1)) * 100}%`,
    };
};
</script>

<template>
    <template v-if="q.type === 'short'">
        <label class="sr-only" :for="`ans-${q.ulid}`">Votre réponse</label>
        <input :id="`ans-${q.ulid}`" v-model="value" class="input" maxlength="255" autocomplete="off" />
    </template>

    <template v-else-if="q.type === 'essay'">
        <label class="sr-only" :for="`ans-${q.ulid}`">Votre réponse</label>
        <textarea :id="`ans-${q.ulid}`" v-model="value" class="textarea min-h-40" maxlength="10000" placeholder="Rédigez votre réponse…" />
        <p class="text-[12px] muted">Cette réponse sera notée par votre formateur.</p>
    </template>

    <template v-else-if="q.type === 'multiple'">
        <label v-for="o in q.options" :key="o.key" class="check rounded-xl border border-line px-4 py-3"><input v-model="value" type="checkbox" :value="o.key" /> {{ o.text }}</label>
    </template>

    <p v-else-if="q.type === 'fill_blank'" class="leading-10">
        <template v-for="(segment, i) in q.extra.segments" :key="i">
            <span class="whitespace-pre-line">{{ segment }}</span>
            <input v-if="i < (q.extra.segments?.length ?? 1) - 1" :value="value[i]" class="input mx-1 inline-block min-h-9 w-44 py-1 text-center" :aria-label="`Mot manquant ${i + 1}`" maxlength="255" autocomplete="off" @input="setBlank(i, ($event.target as HTMLInputElement).value)" />
        </template>
    </p>

    <div v-else-if="q.type === 'matching'" class="flex flex-col gap-2">
        <div v-for="o in q.options" :key="o.key" class="grid items-center gap-2 rounded-xl border border-line px-4 py-3 sm:grid-cols-2">
            <span class="text-sm">{{ o.text }}</span>
            <select class="select" :value="value[o.key] ?? ''" :aria-label="`Correspondance de : ${o.text}`" @change="set(o.key, ($event.target as HTMLSelectElement).value)">
                <option value="">Choisir…</option>
                <option v-for="(c, i) in q.extra.choices" :key="i" :value="c">{{ c }}</option>
            </select>
        </div>
    </div>

    <div v-else-if="q.type === 'ordering'" class="flex flex-col gap-2">
        <p class="text-[12px] muted">Placez les éléments dans le bon ordre.</p>
        <ol class="m-0 flex list-none flex-col gap-2 p-0">
            <li v-for="(key, i) in (value as string[])" :key="key" class="flex items-center gap-2 rounded-xl border border-line bg-white px-3 py-2" draggable="true" @dragstart="dragged = i" @dragover.prevent @drop.prevent="dragged !== null && move(dragged, i)">
                <GripVertical class="size-4 flex-none cursor-grab text-muted" aria-hidden="true" />
                <span class="min-w-0 flex-1 text-sm">{{ text(key) }}</span>
                <button type="button" class="icon-btn size-8" :disabled="i === 0" :aria-label="`Monter : ${text(key)}`" @click="move(i, i - 1)"><ArrowUp class="size-3.5" aria-hidden="true" /></button>
                <button type="button" class="icon-btn size-8" :disabled="i === value.length - 1" :aria-label="`Descendre : ${text(key)}`" @click="move(i, i + 1)"><ArrowDown class="size-3.5" aria-hidden="true" /></button>
            </li>
        </ol>
    </div>

    <div v-else-if="q.type === 'image_answer'" class="grid gap-3 sm:grid-cols-2">
        <figure v-for="(o, i) in q.options" :key="o.key" class="m-0 flex flex-col gap-2 rounded-xl border border-line p-3">
            <img :src="o.image" :alt="`Image ${i + 1}`" class="max-h-48 w-full rounded-lg object-contain" />
            <input class="input" :value="value[o.key] ?? ''" :aria-label="`Réponse pour l’image ${i + 1}`" placeholder="Votre réponse" maxlength="255" autocomplete="off" @input="set(o.key, ($event.target as HTMLInputElement).value)" />
        </figure>
    </div>

    <div v-else-if="q.type === 'pin' || q.type === 'image_marking'" class="flex flex-col gap-2">
        <p class="text-[12px] muted">{{ q.type === 'pin' ? 'Cliquez sur l’image pour placer l’épingle.' : `Marquez ${q.extra.count} zone(s) sur l’image.` }}</p>
        <ImagePad v-model:points="value" :src="q.extra.image ?? ''" mode="points" :count="q.extra.count" />
    </div>

    <div v-else-if="q.type === 'range'" class="flex flex-col gap-2">
        <output class="text-2xl font-bold text-navy">{{ value === null ? '—' : value }} <span class="text-sm font-normal">{{ q.extra.unit }}</span></output>
        <input type="range" class="w-full max-w-[520px] accent-[var(--color-navy)]" :min="q.extra.min" :max="q.extra.max" :step="q.extra.step" :value="value ?? q.extra.min" :aria-label="q.prompt" @input="value = Number(($event.target as HTMLInputElement).value)" />
        <span class="flex max-w-[520px] justify-between text-[12px] muted"><span>{{ q.extra.min }}</span><span>{{ q.extra.max }}</span></span>
    </div>

    <GraphPad v-else-if="q.type === 'graph'" v-model="value as Point[]" :min="q.extra.min ?? -5" :max="q.extra.max ?? 5" :count="q.extra.count ?? 1" />

    <div v-else-if="q.type === 'puzzle'" class="flex flex-col gap-2">
        <p class="text-[12px] muted">Reconstituez l’image : cliquez sur deux pièces pour les échanger.</p>
        <div class="grid w-full max-w-[440px] gap-0.5" :style="{ gridTemplateColumns: `repeat(${size}, 1fr)` }">
            <button v-for="(tile, i) in (value as number[])" :key="tile" type="button" class="aspect-square cursor-pointer rounded border-2 bg-no-repeat" :class="picked === i ? 'border-gold' : 'border-transparent'" :style="tileStyle(tile)" :aria-label="`Pièce en position ${i + 1}`" :aria-pressed="picked === i" draggable="true" @dragstart="dragged = i" @dragover.prevent @drop.prevent="drop(i)" @click="pick(i)" />
        </div>
    </div>

    <template v-else>
        <label v-for="o in q.options" :key="o.key" class="check rounded-xl border border-line px-4 py-3"><input v-model="value" type="radio" :name="q.ulid" :value="o.key" /> {{ o.text }}</label>
    </template>
</template>
