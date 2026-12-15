<script setup lang="ts">
import ConstructeurTabs from '@/components/constructeur/ConstructeurTabs.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link, router } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';

interface Row { id: number; created_at: string | null; data: { key: string; label: string; value: string }[] }
interface Paginated { data: Row[]; links: { url: string | null; label: string; active: boolean }[]; total: number }
const props = defineProps<{ form: { id: string; name: string }; submissions: Paginated }>();
function remove(r: Row) {
    if (confirm('Supprimer cette réponse définitivement ?')) router.delete(route('admin.builder.forms.submissions.destroy', [props.form.id, r.id]), { preserveScroll: true });
}
</script>

<template>
    <AppLayout space="admin" :title="`Réponses : ${form.name}`" active="builder">
        <template #actions><a :href="route('admin.builder.forms.export', form.id)" class="btn btn-navy btn-sm"><Download class="size-4" aria-hidden="true" /> Exporter en CSV</a></template>
        <ConstructeurTabs current="forms" />
        <p class="mb-3 text-sm muted">{{ submissions.total }} réponse(s). <Link :href="route('admin.builder.forms.index')" class="underline">Retour aux formulaires</Link></p>
        <ul class="flex flex-col gap-3">
            <li v-for="r in submissions.data" :key="r.id" class="card p-4">
                <div class="mb-2 flex items-center justify-between text-[13px] muted">
                    <span>{{ formatDate(r.created_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</span>
                    <button type="button" class="btn btn-ghost btn-sm !text-err" @click="remove(r)">Supprimer</button>
                </div>
                <dl class="grid gap-x-4 gap-y-1 text-sm sm:grid-cols-[14rem_1fr]">
                    <template v-for="d in r.data" :key="d.key"><dt class="font-medium text-navy">{{ d.label }}</dt><dd class="whitespace-pre-line break-words">{{ d.value || '—' }}</dd></template>
                </dl>
            </li>
        </ul>
        <p v-if="!submissions.data.length" class="py-10 text-center muted">Aucune réponse pour le moment.</p>
        <nav v-if="submissions.links.length > 3" class="mt-4 flex flex-wrap gap-1" aria-label="Pagination">
            <template v-for="l in submissions.links" :key="l.label"><Link v-if="l.url" :href="l.url" class="btn btn-sm" :class="l.active ? 'btn-navy' : 'btn-ghost'">{{ l.label.replace('&laquo;', '«').replace('&raquo;', '»') }}</Link></template>
        </nav>
    </AppLayout>
</template>
