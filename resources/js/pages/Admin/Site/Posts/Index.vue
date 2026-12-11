<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import { pageLabel, statusChip } from '@/components/site/admin/status';
import { useCanManage } from '@/components/site/admin/useCanManage';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import type { Paginated } from '@/types';
import { Link, router } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { ref } from 'vue';

interface Row { id: string; title: string; slug: string; category: string | null; status: string; status_label: string; is_public: boolean; published_at: string | null; is_featured: boolean }
const props = defineProps<{ posts: Paginated<Row>; filters: { q: string; status: string | null } }>();
const canManage = useCanManage();
const q = ref(props.filters.q);
const status = ref(props.filters.status ?? '');
const filter = () => router.get(route('admin.pages.posts.index'), { q: q.value || undefined, status: status.value || undefined }, { preserveState: true });
</script>

<template>
    <AppLayout space="admin" title="Articles de blog" active="pages">
        <template #actions>
            <Link v-if="canManage" :href="route('admin.pages.posts.create')" class="btn btn-navy btn-sm"><Plus class="size-4" aria-hidden="true" /> Nouvel article</Link>
        </template>
        <ContentTabs current="posts" />
        <form class="mb-4 flex flex-wrap gap-3" role="search" @submit.prevent="filter">
            <label class="sr-only" for="pq">Rechercher</label>
            <input id="pq" v-model="q" type="search" class="input max-w-xs" placeholder="Rechercher un titre" />
            <label class="sr-only" for="ps">Statut</label>
            <select id="ps" v-model="status" class="select max-w-[200px]" @change="filter">
                <option value="">Tous les statuts</option><option value="draft">Brouillons</option><option value="published">Publiés</option>
            </select>
        </form>
        <div class="overflow-x-auto">
            <table class="tbl min-w-[720px]">
                <thead><tr><th scope="col">Titre</th><th scope="col">Catégorie</th><th scope="col">Statut</th><th scope="col">Publication</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    <tr v-for="p in posts.data" :key="p.id">
                        <td><b class="block">{{ p.title }}</b><span class="text-[12px] muted">/blog/{{ p.slug }}</span><span v-if="p.is_featured" class="chip c-gold ml-2">À la une</span></td>
                        <td>{{ p.category ?? '—' }}</td>
                        <td><span class="chip" :class="statusChip(p.status)">{{ p.status_label }}</span><span v-if="p.status === 'published' && !p.is_public" class="ml-1 text-xs muted">(programmé)</span></td>
                        <td>{{ formatDate(p.published_at, { dateStyle: 'medium' }) }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a :href="route('blog.show', p.slug)" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Voir</a>
                            <Link v-if="canManage" :href="route('admin.pages.posts.edit', p.id)" class="btn btn-navy btn-sm ml-2">Modifier</Link>
                        </td>
                    </tr>
                    <tr v-if="!posts.data.length"><td colspan="5" class="text-center muted">Aucun article.</td></tr>
                </tbody>
            </table>
        </div>
        <nav v-if="posts.last_page > 1" class="mt-4 flex flex-wrap gap-2" aria-label="Pagination">
            <template v-for="l in posts.links" :key="l.label"><Link v-if="l.url" :href="l.url" class="btn btn-sm" :class="l.active ? 'btn-navy' : 'btn-ghost'">{{ pageLabel(l.label) }}</Link></template>
        </nav>
    </AppLayout>
</template>
