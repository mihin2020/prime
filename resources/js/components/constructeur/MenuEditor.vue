<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Plus, Trash2 } from 'lucide-vue-next';

/** Édition d'un menu sur 2 niveaux (CMS-01) : lien interne (liste des pages) ou externe. */
interface Child { label: string; url: string }
interface Item extends Child { children: Child[] }
const props = defineProps<{ menu: { location: string; label: string; items: Item[] }; pages: { title: string; url: string }[] }>();
const form = useForm({ items: props.menu.items.map((i) => ({ label: i.label, url: i.url, children: (i.children ?? []).map((c) => ({ label: c.label, url: c.url })) })) as Item[] });
const err = (k: string) => (form.errors as Record<string, string>)[k];

function move<T>(list: T[], i: number, d: number) {
    const j = i + d;
    if (j >= 0 && j < list.length) [list[i], list[j]] = [list[j], list[i]];
}
const addItem = () => form.items.length < 12 && form.items.push({ label: '', url: '/', children: [] });
const addChild = (it: Item) => it.children.length < 10 && it.children.push({ label: '', url: '/' });
function usePage(target: Child, e: Event) {
    const url = (e.target as HTMLSelectElement).value;
    if (!url) return;
    target.url = url;
    if (!target.label) target.label = props.pages.find((p) => p.url === url)?.title ?? '';
    (e.target as HTMLSelectElement).value = '';
}
const save = () => form.put(route('admin.builder.menus.update', props.menu.location), { preserveScroll: true });
</script>

<template>
    <form class="card flex flex-col gap-3 p-5" novalidate @submit.prevent="save">
        <h2 class="text-lg font-semibold text-navy">{{ menu.label }}</h2>
        <div v-for="(it, i) in form.items" :key="i" class="rounded-card border border-line p-3">
            <div class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]">
                <div class="field"><label :for="`${menu.location}-l-${i}`">Libellé</label><input :id="`${menu.location}-l-${i}`" v-model="it.label" class="input" maxlength="60" /><span v-if="err(`items.${i}.label`)" class="err-t" role="alert">{{ err(`items.${i}.label`) }}</span></div>
                <div class="field"><label :for="`${menu.location}-u-${i}`">Lien</label><input :id="`${menu.location}-u-${i}`" v-model="it.url" class="input" maxlength="500" /><span v-if="err(`items.${i}.url`)" class="err-t" role="alert">{{ err(`items.${i}.url`) }}</span></div>
                <div class="field"><label :for="`${menu.location}-p-${i}`">Page</label><select :id="`${menu.location}-p-${i}`" class="select" @change="usePage(it, $event)"><option value="">Choisir…</option><option v-for="p in pages" :key="p.url" :value="p.url">{{ p.title }}</option></select></div>
            </div>
            <ul class="mt-2 flex flex-col gap-2 border-l-2 border-gold-100 pl-3">
                <li v-for="(c, j) in it.children" :key="j" class="grid gap-2 sm:grid-cols-[1fr_1fr_auto]">
                    <input v-model="c.label" class="input" maxlength="60" :aria-label="`Libellé du sous-élément ${j + 1} de ${it.label}`" placeholder="Libellé" />
                    <input v-model="c.url" class="input" maxlength="500" :aria-label="`Lien du sous-élément ${j + 1} de ${it.label}`" placeholder="/chemin ou https://…" />
                    <div class="flex">
                        <button type="button" class="icon-btn" aria-label="Monter le sous-élément" @click="move(it.children, j, -1)"><ArrowUp class="size-4" aria-hidden="true" /></button>
                        <button type="button" class="icon-btn" aria-label="Descendre le sous-élément" @click="move(it.children, j, 1)"><ArrowDown class="size-4" aria-hidden="true" /></button>
                        <button type="button" class="icon-btn !text-err" aria-label="Supprimer le sous-élément" @click="it.children.splice(j, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
                    </div>
                </li>
            </ul>
            <div class="mt-2 flex flex-wrap gap-1">
                <button type="button" class="btn btn-ghost btn-sm" @click="addChild(it)"><Plus class="size-4" aria-hidden="true" /> Sous-élément</button>
                <button type="button" class="icon-btn" aria-label="Monter l’élément" @click="move(form.items, i, -1)"><ArrowUp class="size-4" aria-hidden="true" /></button>
                <button type="button" class="icon-btn" aria-label="Descendre l’élément" @click="move(form.items, i, 1)"><ArrowDown class="size-4" aria-hidden="true" /></button>
                <button type="button" class="icon-btn !text-err" aria-label="Supprimer l’élément" @click="form.items.splice(i, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
            </div>
        </div>
        <div class="flex gap-3">
            <button type="button" class="btn btn-ghost btn-sm" @click="addItem"><Plus class="size-4" aria-hidden="true" /> Élément</button>
            <button type="submit" class="btn btn-navy btn-sm" :disabled="form.processing">Enregistrer le menu</button>
        </div>
    </form>
</template>
