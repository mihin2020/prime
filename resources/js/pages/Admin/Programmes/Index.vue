<script setup lang="ts">
import { formatDay } from '@/components/programmes/types';
import Pager from '@/components/ui/Pager.vue';
import { usePager } from '@/composables/usePager';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, RotateCcw, Settings2, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Programmes certifiants et cohortes (maquette AdminCohortes, liste). */
interface CohortRow {
    ulid: string;
    name: string;
    programme: string;
    starts_on: string;
    ends_on: string;
    slots_short: string;
    seats_taken: number;
    capacity: number | null;
    status_label: string;
    status_tone: string;
}
interface ProgrammeRow {
    ulid: string;
    title: string;
    slug: string;
    status: string;
    status_label: string;
    is_featured: boolean;
    price_label: string;
    cohorts_count: number;
}

const props = defineProps<{ tab: string; counts: Record<string, number>; cohorts: CohortRow[]; programmes: ProgrammeRow[] }>();
const { can, hasRole } = useShared();
const canManage = hasRole('super-admin') || can('programmes.programme.manage');

const tabs = [
    { key: 'a-venir', label: 'À venir' },
    { key: 'en-cours', label: 'En cours' },
    { key: 'terminees', label: 'Terminées' },
    { key: 'corbeille', label: 'Corbeille' },
];
const newFor = ref(props.programmes[0]?.ulid ?? '');

function newCohort() {
    if (newFor.value) router.visit(route('admin.programmes.cohorts.create', newFor.value));
}
const trash = computed(() => props.tab === 'corbeille');
const cohortPager = usePager(() => props.cohorts);
const programmePager = usePager(() => props.programmes);

function deleteCohort(c: CohortRow) {
    const people = c.seats_taken ? ` Ses ${c.seats_taken} inscrit(s) n’y auront plus accès.` : '';
    if (confirm(`Mettre la cohorte « ${c.name} » à la corbeille ?${people} Vous pourrez la restaurer.`)) router.delete(route('admin.programmes.cohorts.destroy', c.ulid), { preserveScroll: true });
}
function deleteProgramme(p: ProgrammeRow) {
    const cohorts = p.cohorts_count ? ` Ses ${p.cohorts_count} cohorte(s) iront aussi à la corbeille et leurs inscrits n’y auront plus accès.` : '';
    if (confirm(`Mettre le programme « ${p.title} » à la corbeille ?${cohorts} Vous pourrez le restaurer.`)) router.delete(route('admin.programmes.destroy', p.ulid), { preserveScroll: true });
}
const restoreCohort = (c: CohortRow) => router.post(route('admin.programmes.cohorts.restore', c.ulid), {}, { preserveScroll: true });
const restoreProgramme = (p: ProgrammeRow) => router.post(route('admin.programmes.restore', p.ulid), {}, { preserveScroll: true });
const period = (c: CohortRow) => `${formatDay(c.starts_on, { day: 'numeric', month: 'short' })} – ${formatDay(c.ends_on, { day: 'numeric', month: 'short', year: 'numeric' })}`;
</script>

<template>
    <AppLayout space="admin" title="Cohortes et sessions" active="programmes">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="tabs" aria-label="Statut">
                    <Link v-for="t in tabs" :key="t.key" :href="route('admin.programmes.index', { onglet: t.key })" :class="{ on: tab === t.key }" :aria-current="tab === t.key ? 'page' : undefined" preserve-scroll>{{ t.label }} ({{ counts[t.key] ?? 0 }})</Link>
                </nav>
                <form v-if="canManage && programmes.length && !trash" class="flex flex-wrap items-center gap-2" @submit.prevent="newCohort">
                    <label for="new-for" class="sr-only">Programme de la nouvelle cohorte</label>
                    <select id="new-for" v-model="newFor" class="select min-h-9 w-64 text-[12px]">
                        <option v-for="p in programmes" :key="p.ulid" :value="p.ulid">{{ p.title }}</option>
                    </select>
                    <button type="submit" class="btn btn-gold btn-sm"><Plus class="size-3.5" aria-hidden="true" /> Nouvelle cohorte</button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="tbl min-w-[900px] bg-white">
                    <thead>
                        <tr><th scope="col" class="w-[30%]">Programme</th><th scope="col">Période</th><th scope="col">Rythme (GMT)</th><th scope="col">Inscrits</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                    </thead>
                    <tbody>
                        <tr v-if="!cohorts.length"><td colspan="6" class="text-center muted">Aucune cohorte dans cet onglet.</td></tr>
                        <tr v-for="c in cohortPager.rows.value" :key="c.ulid">
                            <td><b>{{ c.programme }}</b><br /><span class="text-xs muted">{{ c.name }}</span></td>
                            <td>{{ period(c) }}</td>
                            <td>{{ c.slots_short }}</td>
                            <td>{{ c.seats_taken }}<span v-if="c.capacity" class="muted"> / {{ c.capacity }}</span></td>
                            <td><span class="chip" :class="c.status_tone">{{ c.status_label }}</span></td>
                            <td>
                                <span class="flex justify-end gap-1.5">
                                    <button v-if="trash" type="button" class="btn btn-ghost btn-sm" :disabled="!canManage" @click="restoreCohort(c)"><RotateCcw class="size-3.5" aria-hidden="true" /> Restaurer</button>
                                    <template v-else>
                                        <Link :href="route('admin.programmes.cohorts.show', c.ulid)" class="btn btn-ghost btn-sm"><Settings2 class="size-3.5" aria-hidden="true" /> Gérer</Link>
                                        <button v-if="canManage" type="button" class="icon-btn" title="Supprimer" :aria-label="`Supprimer la cohorte ${c.name}`" @click="deleteCohort(c)"><Trash2 class="size-4" aria-hidden="true" /></button>
                                    </template>
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <Pager :page="cohortPager.page.value" :pages="cohortPager.pages.value" :total="cohortPager.total.value" label="cohortes" @go="cohortPager.go" />
            </div>

            <section class="card flex flex-col gap-4 p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold">{{ trash ? 'Programmes supprimés' : 'Programmes certifiants' }}</h2>
                    <Link v-if="canManage && !trash" :href="route('admin.programmes.create')" class="btn btn-navy btn-sm"><Plus class="size-3.5" aria-hidden="true" /> Nouveau programme</Link>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[720px]">
                        <thead><tr><th scope="col">Programme</th><th scope="col">Tarif par défaut</th><th scope="col">Cohortes</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            <tr v-if="!programmes.length"><td colspan="5" class="text-center muted">{{ trash ? 'Aucun programme dans la corbeille.' : 'Aucun programme. Créez le premier programme certifiant.' }}</td></tr>
                            <tr v-for="p in programmePager.rows.value" :key="p.ulid">
                                <td>
                                    <a v-if="!trash" :href="route('programmes.show', p.slug)" class="font-bold" target="_blank" rel="noopener">{{ p.title }}</a>
                                    <b v-else>{{ p.title }}</b>
                                    <span v-if="p.is_featured" class="chip c-gold ml-1">Mis en avant</span>
                                </td>
                                <td>{{ p.price_label }}</td>
                                <td>{{ p.cohorts_count }}</td>
                                <td><span class="chip" :class="p.status === 'published' ? 'c-ok' : 'c-warn'">{{ p.status_label }}</span></td>
                                <td>
                                    <span v-if="canManage" class="flex justify-end gap-1.5">
                                        <button v-if="trash" type="button" class="btn btn-ghost btn-sm" @click="restoreProgramme(p)"><RotateCcw class="size-3.5" aria-hidden="true" /> Restaurer</button>
                                        <template v-else>
                                            <Link :href="route('admin.programmes.edit', p.ulid)" class="btn btn-ghost btn-sm"><Pencil class="size-3.5" aria-hidden="true" /> Modifier</Link>
                                            <button type="button" class="icon-btn" title="Supprimer" :aria-label="`Supprimer le programme ${p.title}`" @click="deleteProgramme(p)"><Trash2 class="size-4" aria-hidden="true" /></button>
                                        </template>
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <Pager :page="programmePager.page.value" :pages="programmePager.pages.value" :total="programmePager.total.value" label="programmes" @go="programmePager.go" />
                </div>
            </section>
        </div>
    </AppLayout>
</template>
