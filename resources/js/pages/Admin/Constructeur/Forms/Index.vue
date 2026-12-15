<script setup lang="ts">
import ConstructeurTabs from '@/components/constructeur/ConstructeurTabs.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';

interface Row { id: string; name: string; fields: number; submissions: number; is_active: boolean; notify_email: string | null }
defineProps<{ forms: Row[] }>();
function remove(f: Row) {
    if (confirm(`Supprimer le formulaire « ${f.name} » et ses ${f.submissions} réponse(s) ?`)) router.delete(route('admin.builder.forms.destroy', f.id));
}
</script>

<template>
    <AppLayout space="admin" title="Formulaires" active="builder">
        <template #actions><Link :href="route('admin.builder.forms.create')" class="btn btn-navy btn-sm"><Plus class="size-4" aria-hidden="true" /> Nouveau formulaire</Link></template>
        <ConstructeurTabs current="forms" />
        <div class="overflow-x-auto">
            <table class="tbl min-w-[620px]">
                <thead><tr><th scope="col">Formulaire</th><th scope="col">Champs</th><th scope="col">Réponses</th><th scope="col">Notification</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    <tr v-for="f in forms" :key="f.id">
                        <td><b>{{ f.name }}</b> <span v-if="!f.is_active" class="chip c-mute ml-1">Inactif</span></td>
                        <td>{{ f.fields }}</td>
                        <td>{{ f.submissions }}</td>
                        <td>{{ f.notify_email ?? '—' }}</td>
                        <td class="whitespace-nowrap text-right">
                            <Link :href="route('admin.builder.forms.submissions', f.id)" class="btn btn-ghost btn-sm">Réponses</Link>
                            <Link :href="route('admin.builder.forms.edit', f.id)" class="btn btn-navy btn-sm ml-2">Modifier</Link>
                            <button type="button" class="btn btn-ghost btn-sm ml-2 !text-err" @click="remove(f)">Supprimer</button>
                        </td>
                    </tr>
                    <tr v-if="!forms.length"><td colspan="5" class="py-8 text-center muted">Aucun formulaire.</td></tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
