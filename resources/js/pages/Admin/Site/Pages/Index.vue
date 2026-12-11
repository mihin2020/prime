<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import { useCanManage } from '@/components/site/admin/useCanManage';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';

interface Row { id: string; title: string; slug: string; needs_legal_review: boolean; updated_at: string | null; public_url: string | null; locked: boolean }
defineProps<{ pages: Row[] }>();
const canManage = useCanManage();
</script>

<template>
    <AppLayout space="admin" title="Pages légales" active="pages">
        <template #actions><Link v-if="canManage" :href="route('admin.pages.legal.create')" class="btn btn-navy btn-sm"><Plus class="size-4" aria-hidden="true" /> Nouvelle page</Link></template>
        <ContentTabs current="legal" />
        <div class="overflow-x-auto">
            <table class="tbl min-w-[620px]">
                <thead><tr><th scope="col">Page</th><th scope="col">Validation juridique</th><th scope="col">Mise à jour</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    <tr v-for="p in pages" :key="p.id">
                        <td><b class="block">{{ p.title }}</b><span class="text-[13px] muted">/{{ p.slug }}</span></td>
                        <td><span class="chip" :class="p.needs_legal_review ? 'c-warn' : 'c-ok'">{{ p.needs_legal_review ? 'À faire valider' : 'Validée' }}</span></td>
                        <td>{{ formatDate(p.updated_at, { dateStyle: 'medium' }) }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a v-if="p.public_url" :href="p.public_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Voir</a>
                            <Link v-if="canManage" :href="route('admin.pages.legal.edit', p.id)" class="btn btn-navy btn-sm ml-2">Modifier</Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
