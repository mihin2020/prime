<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import { pageLabel, statusChip } from '@/components/site/admin/status';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import type { Paginated } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Row { id: string; name: string; email: string; subject: string; status: string; status_label: string; created_at: string | null }
const props = defineProps<{ messages: Paginated<Row>; statuses: { value: string; label: string }[]; filters: { status: string | null } }>();
const status = ref(props.filters.status ?? '');
const filter = () => router.get(route('admin.pages.messages.index'), { status: status.value || undefined }, { preserveState: true });
</script>

<template>
    <AppLayout space="admin" title="Messages de contact" active="pages">
        <ContentTabs current="messages" />
        <div class="mb-4"><label class="sr-only" for="ms">Statut</label><select id="ms" v-model="status" class="select max-w-[220px]" @change="filter"><option value="">Tous les statuts</option><option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option></select></div>
        <div class="overflow-x-auto">
            <table class="tbl min-w-[680px]">
                <thead><tr><th scope="col">Reçu le</th><th scope="col">Expéditeur</th><th scope="col">Objet</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    <tr v-for="m in messages.data" :key="m.id">
                        <td class="whitespace-nowrap">{{ formatDate(m.created_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</td>
                        <td><b class="block">{{ m.name }}</b><span class="text-[12px] muted">{{ m.email }}</span></td>
                        <td>{{ m.subject }}</td>
                        <td><span class="chip" :class="statusChip(m.status)">{{ m.status_label }}</span></td>
                        <td class="text-right"><Link :href="route('admin.pages.messages.show', m.id)" class="btn btn-ghost btn-sm">Ouvrir</Link></td>
                    </tr>
                    <tr v-if="!messages.data.length"><td colspan="5" class="text-center muted">Aucun message.</td></tr>
                </tbody>
            </table>
        </div>
        <nav v-if="messages.last_page > 1" class="mt-4 flex flex-wrap gap-2" aria-label="Pagination">
            <template v-for="l in messages.links" :key="l.label"><Link v-if="l.url" :href="l.url" class="btn btn-sm" :class="l.active ? 'btn-navy' : 'btn-ghost'">{{ pageLabel(l.label) }}</Link></template>
        </nav>
    </AppLayout>
</template>
