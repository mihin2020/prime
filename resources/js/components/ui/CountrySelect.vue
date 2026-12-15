<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { countries, flagUrl } from '@/lib/countries';
import { Check, ChevronDown, Search } from 'lucide-vue-next';
import { computed, nextTick, onBeforeUnmount, ref } from 'vue';

/**
 * Choix d'un pays par son drapeau, avec recherche et clavier.
 * `compact` : bouton court (drapeau + indicatif) pour les numéros de téléphone.
 */
const props = defineProps<{ id: string; compact?: boolean; invalid?: boolean; only?: string[]; label?: string }>();
const model = defineModel<string>({ required: true });
const { page } = useShared();
const all = countries(page.props.locale).filter((c) => !props.only || props.only.includes(c.code));
const open = ref(false);
const query = ref('');
const cursor = ref(0);
const root = ref<HTMLElement | null>(null);
const search = ref<HTMLInputElement | null>(null);
const button = ref<HTMLButtonElement | null>(null);
const current = computed(() => all.find((c) => c.code === model.value));
const plain = (s: string) => s.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
const found = computed(() => {
    const q = plain(query.value.trim()).replace(/^\+/, '');
    return q ? all.filter((c) => plain(c.name).includes(q) || c.code.toLowerCase() === q || c.dial.startsWith(q)) : all;
});

const outside = (e: PointerEvent) => !root.value?.contains(e.target as Node) && close(false);
async function show() {
    open.value = true;
    query.value = '';
    cursor.value = Math.max(0, all.findIndex((c) => c.code === model.value));
    document.addEventListener('pointerdown', outside);
    await nextTick();
    search.value?.focus();
    reveal();
}
function close(focus = true) {
    open.value = false;
    document.removeEventListener('pointerdown', outside);
    if (focus) button.value?.focus();
}
function choose(code: string) {
    model.value = code;
    close();
}
const reveal = () => nextTick(() => document.getElementById(`${props.id}-o${cursor.value}`)?.scrollIntoView({ block: 'nearest' }));
function key(e: KeyboardEvent) {
    if (e.key === 'Escape') return close();
    if (e.key === 'Tab') return close(false);
    if (e.key === 'Enter') {
        e.preventDefault();
        if (found.value[cursor.value]) choose(found.value[cursor.value].code);
    } else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
        e.preventDefault();
        cursor.value = Math.min(found.value.length - 1, Math.max(0, cursor.value + (e.key === 'ArrowDown' ? 1 : -1)));
        reveal();
    }
}
onBeforeUnmount(() => document.removeEventListener('pointerdown', outside));
</script>

<template>
    <div ref="root" class="relative" :class="compact ? 'flex-none' : 'w-full'">
        <button :id="id" ref="button" type="button" class="flex items-center gap-2.5 text-left" :class="[compact ? 'h-full min-h-[46px] cursor-pointer rounded-l-xl border border-r-0 border-line bg-soft px-3 text-sm' : 'input cursor-pointer', { 'is-err': invalid }]" aria-haspopup="listbox" :aria-expanded="open" :aria-label="compact ? `${label ?? 'Pays'} : ${current?.name ?? ''} +${current?.dial ?? ''}` : undefined" @click="open ? close() : show()">
            <img v-if="current" :src="flagUrl(current.code)" alt="" width="24" height="18" class="h-[18px] w-6 flex-none rounded-[3px] object-cover shadow-[0_0_0_1px_rgba(6,30,58,.12)]" />
            <span v-if="compact">+{{ current?.dial }}</span>
            <span v-else class="min-w-0 flex-1 truncate">{{ current?.name ?? 'Choisir un pays' }}</span>
            <ChevronDown class="size-4 flex-none text-muted" aria-hidden="true" />
        </button>
        <div v-if="open" class="absolute top-[calc(100%+6px)] left-0 z-30 flex max-h-[320px] flex-col overflow-hidden rounded-2xl border border-line bg-white shadow-[0_24px_50px_-20px_rgba(6,30,58,.35)]" :class="compact ? 'w-[min(300px,80vw)]' : 'w-full'">
            <div class="flex flex-none items-center gap-2 border-b border-line px-3.5">
                <Search class="size-4 flex-none text-muted" aria-hidden="true" />
                <input ref="search" v-model="query" type="text" class="min-h-11 w-full min-w-0 border-0 bg-transparent text-sm outline-none" placeholder="Rechercher un pays" role="combobox" aria-expanded="true" :aria-controls="`${id}-list`" :aria-activedescendant="`${id}-o${cursor}`" aria-label="Rechercher un pays" autocomplete="off" @input="cursor = 0" @keydown="key" />
            </div>
            <ul :id="`${id}-list`" class="m-0 list-none overflow-y-auto p-1.5" role="listbox" :aria-label="label ?? 'Pays'" data-no-translate>
                <li v-for="(c, i) in found" :id="`${id}-o${i}`" :key="c.code" role="option" :aria-selected="c.code === model" class="flex cursor-pointer items-center gap-3 rounded-lg px-2.5 py-2 text-sm" :class="{ 'bg-navy-50': i === cursor }" @pointermove="cursor = i" @click="choose(c.code)">
                    <img :src="flagUrl(c.code)" alt="" width="24" height="18" loading="lazy" class="h-[18px] w-6 flex-none rounded-[3px] object-cover shadow-[0_0_0_1px_rgba(6,30,58,.12)]" />
                    <span class="min-w-0 flex-1 truncate">{{ c.name }}</span>
                    <span class="text-[12px] muted">+{{ c.dial }}</span>
                    <Check v-if="c.code === model" class="size-4 text-gold-700" aria-hidden="true" />
                </li>
                <li v-if="!found.length" class="px-2.5 py-3 text-sm muted">Aucun pays trouvé.</li>
            </ul>
        </div>
    </div>
</template>
