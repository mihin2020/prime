<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { EN } from '@/lib/en';
import { EN_CONTENT } from '@/lib/en-content';
import { MISSING_KEY } from '@/lib/translate';
import { useForm } from '@inertiajs/vue3';
import { Plus, Search, Trash2 } from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

const DICTIONARY: Record<string, string> = { ...EN, ...EN_CONTENT };
const props = defineProps<{ rows: { fr: string; en: string }[] }>();
const form = useForm({ rows: props.rows.map((r) => ({ ...r })) });
const query = ref('');
const missing = ref<string[]>([]);
const matches = (r: { fr: string; en: string }) => `${r.fr} ${r.en}`.toLowerCase().includes(query.value.trim().toLowerCase());
/** Textes du dictionnaire de base correspondant à la recherche, pour les corriger. */
const base = computed(() => {
    const q = query.value.trim();
    if (q.length < 2) return [];
    return Object.entries(DICTIONARY).map(([fr, en]) => ({ fr, en })).filter((r) => matches(r) && !form.rows.some((x) => x.fr === r.fr)).slice(0, 25);
});
const add = (fr = '', en = '') => form.rows.unshift({ fr, en });
function take(fr: string) {
    add(fr);
    missing.value = missing.value.filter((m) => m !== fr);
}
onMounted(() => {
    const found: string[] = JSON.parse(localStorage.getItem(MISSING_KEY) ?? '[]');
    missing.value = found.filter((m) => !(m in DICTIONARY) && !props.rows.some((r) => r.fr === m));
});
function clearMissing() {
    localStorage.removeItem(MISSING_KEY);
    missing.value = [];
}
const save = () => form.put(route('admin.translations.update'), { preserveScroll: true });
</script>

<template>
    <AppLayout space="admin" title="Traductions (anglais)" active="translations">
        <div data-no-translate>
            <p class="mb-4 text-sm muted">L’interface est déjà traduite. Ajoutez ici les textes que vous avez écrits (formations, articles, pages) ou corrigez une traduction. Les e-mails et les documents restent en français.</p>
            <div class="mb-4 flex flex-wrap gap-3">
                <div class="relative min-w-[240px] flex-1">
                    <Search class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted" aria-hidden="true" />
                    <input v-model="query" type="search" class="input pl-9" placeholder="Rechercher un texte, en français ou en anglais" aria-label="Rechercher" />
                </div>
                <button type="button" class="btn btn-ghost" @click="add()"><Plus class="size-4" aria-hidden="true" /> Ajouter</button>
                <button type="button" class="btn btn-navy" :disabled="form.processing" @click="save">Enregistrer</button>
            </div>

            <ul class="m-0 mb-6 flex list-none flex-col gap-2 p-0">
                <template v-for="(r, i) in form.rows" :key="i">
                    <li v-if="!query || matches(r)" class="card grid gap-2 p-3 md:grid-cols-[1fr_1fr_auto]">
                        <textarea v-model="r.fr" class="textarea min-h-10" rows="2" placeholder="Texte français tel qu’affiché" aria-label="Français" />
                        <textarea v-model="r.en" class="textarea min-h-10" rows="2" placeholder="Traduction anglaise" aria-label="Anglais" />
                        <button type="button" class="icon-btn self-center" aria-label="Retirer" @click="form.rows.splice(i, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
                    </li>
                </template>
            </ul>

            <section v-if="base.length" class="card mb-6 p-4">
                <h2 class="mb-2 font-semibold text-navy">Dans le dictionnaire de base</h2>
                <ul class="m-0 flex list-none flex-col gap-1.5 p-0 text-sm">
                    <li v-for="r in base" :key="r.fr" class="flex items-start gap-3"><span class="flex-1">{{ r.fr }}</span><span class="muted flex-1">{{ r.en }}</span><button type="button" class="btn btn-ghost btn-sm" @click="add(r.fr, r.en)">Corriger</button></li>
                </ul>
            </section>

            <section class="card p-4">
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 class="font-semibold text-navy">Textes repérés sans traduction ({{ missing.length }})</h2>
                    <button v-if="missing.length" type="button" class="btn btn-ghost btn-sm" @click="clearMissing">Vider la liste</button>
                </div>
                <p v-if="!missing.length" class="text-sm muted">Passez le site en anglais (bouton EN) et parcourez les pages : les textes restés en français apparaîtront ici.</p>
                <ul v-else class="m-0 flex max-h-96 list-none flex-col gap-1.5 overflow-y-auto p-0 text-sm">
                    <li v-for="m in missing" :key="m" class="flex items-start gap-3"><span class="flex-1">{{ m }}</span><button type="button" class="btn btn-ghost btn-sm" @click="take(m)">Traduire</button></li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>
