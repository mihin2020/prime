<script setup lang="ts">
import { formatDay } from '@/components/programmes/types';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Settings2 } from 'lucide-vue-next';
import { ref } from 'vue';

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
];
const newFor = ref(props.programmes[0]?.ulid ?? '');

function newCohort() {
    if (newFor.value) router.visit(route('admin.programmes.cohorts.create', newFor.value));
}
const period = (c: CohortRow) => `${formatDay(c.starts_on, { day: 'numeric', month: 'short' })} – ${formatDay(c.ends_on, { day: 'numeric', month: 'short', year: 'numeric' })}`;
</script>

<template>
    <AppLayout space="admin" title="Cohortes et sessions" active="programmes">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="tabs" aria-label="Statut">
                    <Link v-for="t in tabs" :key="t.key" :href="route('admin.programmes.index', { onglet: t.key })" :class="{ on: tab === t.key }" :aria-current="tab === t.key ? 'page' : undefined" preserve-scroll>{{ t.label }} ({{ counts[t.key] ?? 0 }})</Link>
                </nav>
                <form v-if="canManage && programmes.length" class="flex flex-wrap items-center gap-2" @submit.prevent="newCohort">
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
                        <tr v-for="c in cohorts" :key="c.ulid">
                            <td><b>{{ c.programme }}</b><br /><span class="text-xs muted">{{ c.name }}</span></td>
                            <td>{{ period(c) }}</td>
                            <td>{{ c.slots_short }}</td>
                            <td>{{ c.seats_taken }}<span v-if="c.capacity" class="muted"> / {{ c.capacity }}</span></td>
                            <td><span class="chip" :class="c.status_tone">{{ c.status_label }}</span></td>
                            <td class="text-right"><Link :href="route('admin.programmes.cohorts.show', c.ulid)" class="btn btn-ghost btn-sm"><Settings2 class="size-3.5" aria-hidden="true" /> Gérer</Link></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <section class="card flex flex-col gap-4 p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold">Programmes certifiants</h2>
                    <Link v-if="canManage" :href="route('admin.programmes.create')" class="btn btn-navy btn-sm"><Plus class="size-3.5" aria-hidden="true" /> Nouveau programme</Link>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[720px]">
                        <thead><tr><th scope="col">Programme</th><th scope="col">Tarif par défaut</th><th scope="col">Cohortes</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            <tr v-if="!programmes.length"><td colspan="5" class="text-center muted">Aucun programme. Créez le premier programme certifiant.</td></tr>
                            <tr v-for="p in programmes" :key="p.ulid">
                                <td><b>{{ p.title }}</b> <span v-if="p.is_featured" class="chip c-gold ml-1">Mis en avant</span><br /><a :href="route('programmes.show', p.slug)" class="text-xs" target="_blank" rel="noopener">/certificats/{{ p.slug }}</a></td>
                                <td>{{ p.price_label }}</td>
                                <td>{{ p.cohorts_count }}</td>
                                <td><span class="chip" :class="p.status === 'published' ? 'c-ok' : 'c-warn'">{{ p.status_label }}</span></td>
                                <td class="text-right"><Link v-if="canManage" :href="route('admin.programmes.edit', p.ulid)" class="btn btn-ghost btn-sm"><Pencil class="size-3.5" aria-hidden="true" /> Modifier</Link></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
