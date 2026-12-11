<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import { pageLabel, statusChip } from '@/components/site/admin/status';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import type { Paginated } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Row { id: string; reference: string; organization: string; type: string; participants: number; contact: string; status: string; status_label: string; meeting_at: string | null; created_at: string | null }
const props = defineProps<{ quotes: Paginated<Row>; statuses: { value: string; label: string }[]; filters: { status: string | null } }>();
const status = ref(props.filters.status ?? '');
const filter = () => router.get(route('admin.pages.quotes.index'), { status: status.value || undefined }, { preserveState: true });
</script>

<template>
    <AppLayout space="admin" title="Demandes de devis" active="pages">
        <ContentTabs current="quotes" />
        <div class="mb-4"><label class="sr-only" for="qs">Statut</label><select id="qs" v-model="status" class="select max-w-[220px]" @change="filter"><option value="">Tous les statuts</option><option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option></select></div>
        <div class="overflow-x-auto">
            <table class="tbl min-w-[820px]">
                <thead><tr><th scope="col">Référence</th><th scope="col">Organisation</th><th scope="col">Personnes</th><th scope="col">Contact</th><th scope="col">Cadrage souhaité</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    <tr v-for="q in quotes.data" :key="q.id">
                        <td class="whitespace-nowrap"><b>{{ q.reference }}</b><span class="block text-[12px] muted">{{ formatDate(q.created_at, { dateStyle: 'medium' }) }}</span></td>
                        <td><b class="block">{{ q.organization }}</b><span class="text-[12px] muted">{{ q.type }}</span></td>
                        <td>{{ q.participants }}</td>
                        <td>{{ q.contact }}</td>
                        <td class="whitespace-nowrap">{{ formatDate(q.meeting_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</td>
                        <td><span class="chip" :class="statusChip(q.status)">{{ q.status_label }}</span></td>
                        <td class="text-right"><Link :href="route('admin.pages.quotes.show', q.id)" class="btn btn-ghost btn-sm">Ouvrir</Link></td>
                    </tr>
                    <tr v-if="!quotes.data.length"><td colspan="7" class="text-center muted">Aucune demande de devis.</td></tr>
                </tbody>
            </table>
        </div>
        <nav v-if="quotes.last_page > 1" class="mt-4 flex flex-wrap gap-2" aria-label="Pagination">
            <template v-for="l in quotes.links" :key="l.label"><Link v-if="l.url" :href="l.url" class="btn btn-sm" :class="l.active ? 'btn-navy' : 'btn-ghost'">{{ pageLabel(l.label) }}</Link></template>
        </nav>
    </AppLayout>
</template>
