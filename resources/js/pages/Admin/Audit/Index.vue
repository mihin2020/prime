<script setup lang="ts">
import Pagination from '@/components/admin/Pagination.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { router } from '@inertiajs/vue3';
import { ChevronDown, Download, Search } from 'lucide-vue-next';
import { reactive, ref } from 'vue';

/** Journal d'audit en consultation seule (maquette AdminAudit). */
interface Log {
    id: number;
    module: string | null;
    event: string | null;
    description: string;
    user: { name: string; ulid: string } | null;
    subject: string | null;
    properties: Record<string, unknown>;
    created_at: string;
}
const props = defineProps<{
    logs: { data: Log[]; links: { url: string | null; label: string; active: boolean }[] };
    filters: Record<string, string | undefined>;
    modules: string[];
    events: string[];
}>();
const f = reactive({ q: props.filters.q ?? '', module: props.filters.module ?? '', event: props.filters.event ?? '', user: props.filters.user ?? '', from: props.filters.from ?? '', to: props.filters.to ?? '' });
const open = ref<number | null>(null);
const query = () => Object.fromEntries(Object.entries(f).filter(([, v]) => v));
const search = () => router.get(route('admin.audit.index'), query(), { preserveState: true, preserveScroll: true });
</script>

<template>
    <AppLayout space="admin" title="Journal d’audit" active="audit">
        <div class="flex flex-col gap-5">
            <form class="flex flex-wrap items-end gap-3" role="search" @submit.prevent="search">
                <div class="field"><label for="a-q">Recherche</label><input id="a-q" v-model="f.q" class="input" /></div>
                <div class="field"><label for="a-u">Utilisateur</label><input id="a-u" v-model="f.user" class="input" placeholder="Nom ou e-mail" /></div>
                <div class="field"><label for="a-m">Module</label><select id="a-m" v-model="f.module" class="select"><option value="">Tous</option><option v-for="m in modules" :key="m" :value="m">{{ m }}</option></select></div>
                <div class="field"><label for="a-e">Événement</label><select id="a-e" v-model="f.event" class="select"><option value="">Tous</option><option v-for="e in events" :key="e" :value="e">{{ e }}</option></select></div>
                <div class="field"><label for="a-f">Du</label><input id="a-f" v-model="f.from" type="date" class="input" /></div>
                <div class="field"><label for="a-t">Au</label><input id="a-t" v-model="f.to" type="date" class="input" /></div>
                <button type="submit" class="btn btn-navy"><Search class="size-4" aria-hidden="true" /> Filtrer</button>
                <a :href="route('admin.audit.export', query())" class="btn btn-ghost"><Download class="size-4" aria-hidden="true" /> Export CSV</a>
            </form>
            <div class="card overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Date</th><th>Module</th><th>Événement</th><th>Utilisateur</th><th>Description</th><th><span class="sr-only">Détails</span></th></tr></thead>
                    <tbody v-for="l in logs.data" :key="l.id">
                        <tr>
                            <td>{{ formatDate(l.created_at, { dateStyle: 'short', timeStyle: 'medium' }) }}</td>
                            <td><span class="chip c-info">{{ l.module }}</span></td><td>{{ l.event }}</td><td>{{ l.user?.name ?? 'Système / anonyme' }}</td><td>{{ l.description }}</td>
                            <td><button type="button" class="icon-btn" :aria-expanded="open === l.id" aria-label="Afficher les détails" @click="open = open === l.id ? null : l.id"><ChevronDown class="size-4" aria-hidden="true" /></button></td>
                        </tr>
                        <tr v-if="open === l.id"><td colspan="6" class="soft"><p v-if="l.subject" class="text-[12px]">Objet : {{ l.subject }}</p><pre class="overflow-x-auto text-[12px]">{{ JSON.stringify(l.properties, null, 2) }}</pre></td></tr>
                    </tbody>
                    <tbody v-if="!logs.data.length"><tr><td colspan="6" class="muted">Aucune entrée.</td></tr></tbody>
                </table>
            </div>
            <Pagination :links="logs.links" />
        </div>
    </AppLayout>
</template>
