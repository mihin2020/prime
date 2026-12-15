<script setup lang="ts">
import MediaDialog, { type Media } from '@/components/ui/MediaDialog.vue';
import RichText from '@/components/ui/RichText.vue';
import { ArrowDown, ArrowUp, Copy, ImagePlus, Plus, Trash2, X } from 'lucide-vue-next';
import { computed, ref, useId } from 'vue';
import type { FieldDef } from './blocks';
import { ICONS } from './icons';

/** Un réglage d'un bloc, selon sa nature dans le catalogue. */
const props = defineProps<{ field: FieldDef; modelValue: any; forms?: { id: string; name: string }[]; mediaUrl?: string; listUrl?: string }>();
const emit = defineEmits<{ 'update:modelValue': [value: any] }>();

const id = useId();
const set = (v: unknown) => emit('update:modelValue', v);
const picking = ref(false);
const search = ref('');
const choosing = ref(false);
const open = ref<number | null>(null);

const icons = computed(() => Object.keys(ICONS).filter((k) => k.includes(search.value.trim().toLowerCase())));
const items = computed<Record<string, any>[]>(() => (Array.isArray(props.modelValue) ? props.modelValue : []));

function pickIcon(name: string) {
    set(name);
    choosing.value = false;
}
const pickMedia = (m: Media) => set(m.url);

const blank = () => Object.fromEntries((props.field.item ?? []).map((f) => [f.key, f.kind === 'toggle' ? false : f.kind === 'select' ? f.options![0].value : '']));
function add() {
    set([...items.value, blank()]);
    open.value = items.value.length;
}
function change(i: number, key: string, v: unknown) {
    set(items.value.map((item, n) => (n === i ? { ...item, [key]: v } : item)));
}
function move(i: number, d: number) {
    const list = [...items.value];
    const j = i + d;
    if (j < 0 || j >= list.length) return;
    [list[i], list[j]] = [list[j], list[i]];
    set(list);
    open.value = j;
}
const copy = (i: number) => set([...items.value.slice(0, i + 1), { ...items.value[i] }, ...items.value.slice(i + 1)]);
const remove = (i: number) => set(items.value.filter((_, n) => n !== i));
const title = (item: Record<string, any>, i: number) => String(item.title || item.label || item.name || item.q || item.text || item.quote || item.author || item.value || item.cells || item.alt || `Élément ${i + 1}`).slice(0, 42);
</script>

<template>
    <div v-if="field.kind === 'toggle'" class="field">
        <label class="flex cursor-pointer items-center justify-between gap-3 text-sm">
            <span>{{ field.label }}</span>
            <input type="checkbox" class="size-4 accent-[var(--color-navy)]" :checked="!!modelValue" @change="set(($event.target as HTMLInputElement).checked)" />
        </label>
    </div>

    <RichText v-else-if="field.kind === 'rich'" :id="id" :model-value="String(modelValue ?? '')" :label="field.label" :upload-url="mediaUrl" :list-url="listUrl" accept="image/jpeg,image/png,image/webp,image/svg+xml,application/pdf" help="Image (5 Mo) ou PDF" @update:model-value="set" />

    <div v-else class="field">
        <label :for="id" class="text-[13px] font-medium">{{ field.label }}</label>

        <input v-if="field.kind === 'text' || field.kind === 'id'" :id="id" class="input" :value="modelValue ?? ''" @input="set(($event.target as HTMLInputElement).value)" />
        <input v-else-if="field.kind === 'url'" :id="id" class="input" :value="modelValue ?? ''" placeholder="https://… ou /contact" @input="set(($event.target as HTMLInputElement).value)" />
        <textarea v-else-if="field.kind === 'textarea'" :id="id" class="textarea min-h-20" :value="modelValue ?? ''" @input="set(($event.target as HTMLTextAreaElement).value)" />
        <textarea v-else-if="field.kind === 'code' || field.kind === 'css'" :id="id" class="textarea min-h-32 font-mono text-[12px]" spellcheck="false" :value="modelValue ?? ''" :placeholder="field.kind === 'css' ? 'border: 2px solid gold;' : ''" @input="set(($event.target as HTMLTextAreaElement).value)" />
        <input v-else-if="field.kind === 'number'" :id="id" type="number" class="input" :min="field.min" :max="field.max" :value="modelValue ?? ''" placeholder="Automatique" @input="set(($event.target as HTMLInputElement).value === '' ? '' : Number(($event.target as HTMLInputElement).value))" />
        <input v-else-if="field.kind === 'datetime'" :id="id" type="datetime-local" class="input" :value="modelValue ?? ''" @input="set(($event.target as HTMLInputElement).value)" />

        <select v-else-if="field.kind === 'select'" :id="id" class="select" :value="String(modelValue ?? field.options![0].value)" @change="set(field.int ? Number(($event.target as HTMLSelectElement).value) : ($event.target as HTMLSelectElement).value)">
            <option v-for="o in field.options" :key="o.value" :value="o.value">{{ o.label }}</option>
        </select>

        <select v-else-if="field.kind === 'form'" :id="id" class="select" :value="modelValue ?? ''" @change="set(($event.target as HTMLSelectElement).value)">
            <option value="">— Choisir —</option>
            <option v-for="f in forms" :key="f.id" :value="f.id">{{ f.name }}</option>
        </select>

        <div v-else-if="field.kind === 'color'" class="flex items-center gap-2">
            <input type="color" class="h-10 w-12 cursor-pointer rounded-lg border border-line bg-white p-1" :value="/^#[0-9a-f]{6}$/i.test(modelValue ?? '') ? modelValue : '#0a325d'" :aria-label="`${field.label} : choisir`" @input="set(($event.target as HTMLInputElement).value)" />
            <input :id="id" class="input min-w-0 flex-1" :value="modelValue ?? ''" placeholder="Automatique" @input="set(($event.target as HTMLInputElement).value)" />
            <button v-if="modelValue" type="button" class="icon-btn" aria-label="Revenir à la couleur automatique" @click="set('')"><X class="size-4" aria-hidden="true" /></button>
        </div>

        <div v-else-if="field.kind === 'media'" class="flex items-center gap-2">
            <button type="button" class="grid size-16 flex-none cursor-pointer place-items-center overflow-hidden rounded-xl border border-line bg-soft" :aria-label="`${field.label} : choisir une image`" @click="picking = true">
                <img v-if="modelValue" :src="modelValue" alt="" class="size-full object-cover" />
                <ImagePlus v-else class="size-5 text-muted" aria-hidden="true" />
            </button>
            <input :id="id" class="input min-w-0 flex-1" :value="modelValue ?? ''" placeholder="Adresse de l’image" @input="set(($event.target as HTMLInputElement).value)" />
            <button v-if="modelValue" type="button" class="icon-btn" aria-label="Retirer l’image" @click="set('')"><X class="size-4" aria-hidden="true" /></button>
            <MediaDialog v-model:open="picking" :upload-url="mediaUrl" :list-url="listUrl" accept="image/jpeg,image/png,image/webp,image/svg+xml" help="Image de 5 Mo au maximum" @insert="pickMedia" />
        </div>

        <div v-else-if="field.kind === 'icon'">
            <div class="flex items-center gap-2">
                <button :id="id" type="button" class="btn btn-ghost btn-sm" :aria-expanded="choosing" @click="choosing = !choosing">
                    <component :is="ICONS[modelValue] ?? ImagePlus" class="size-4" aria-hidden="true" /> {{ modelValue || 'Aucune icône' }}
                </button>
                <button v-if="modelValue" type="button" class="icon-btn" aria-label="Retirer l’icône" @click="set('')"><X class="size-4" aria-hidden="true" /></button>
            </div>
            <div v-if="choosing" class="mt-2 rounded-xl border border-line p-2">
                <input v-model="search" class="input mb-2" placeholder="Chercher (en anglais : star, book…)" aria-label="Chercher une icône" />
                <div class="grid max-h-44 grid-cols-7 gap-1 overflow-y-auto">
                    <button v-for="name in icons" :key="name" type="button" class="icon-btn size-8" :class="name === modelValue ? '!border-gold bg-gold-50' : ''" :title="name" :aria-label="name" @click="pickIcon(name)"><component :is="ICONS[name]" class="size-4" aria-hidden="true" /></button>
                </div>
            </div>
        </div>

        <div v-else-if="field.kind === 'list'" class="flex flex-col gap-2">
            <div v-for="(item, i) in items" :key="i" class="rounded-xl border border-line bg-white">
                <div class="flex items-center gap-1 px-2 py-1">
                    <button type="button" class="min-w-0 flex-1 cursor-pointer truncate border-0 bg-transparent py-1 text-left text-[13px] font-semibold text-navy" :aria-expanded="open === i" @click="open = open === i ? null : i">{{ title(item, i) }}</button>
                    <button type="button" class="icon-btn size-7 border-0" aria-label="Monter" :disabled="i === 0" @click="move(i, -1)"><ArrowUp class="size-3.5" aria-hidden="true" /></button>
                    <button type="button" class="icon-btn size-7 border-0" aria-label="Descendre" :disabled="i === items.length - 1" @click="move(i, 1)"><ArrowDown class="size-3.5" aria-hidden="true" /></button>
                    <button type="button" class="icon-btn size-7 border-0" aria-label="Dupliquer" @click="copy(i)"><Copy class="size-3.5" aria-hidden="true" /></button>
                    <button type="button" class="icon-btn size-7 border-0 !text-err" aria-label="Supprimer" @click="remove(i)"><Trash2 class="size-3.5" aria-hidden="true" /></button>
                </div>
                <div v-if="open === i" class="flex flex-col gap-3 border-t border-line p-3">
                    <FieldInput v-for="f in field.item" :key="f.key" :field="f" :model-value="item[f.key]" :forms="forms" :media-url="mediaUrl" :list-url="listUrl" @update:model-value="change(i, f.key, $event)" />
                </div>
            </div>
            <button type="button" class="btn btn-ghost btn-sm self-start" :disabled="items.length >= (field.maxItems ?? 60)" @click="add"><Plus class="size-3.5" aria-hidden="true" /> Ajouter</button>
        </div>

        <p v-if="field.help" class="help">{{ field.help }}</p>
    </div>
</template>
