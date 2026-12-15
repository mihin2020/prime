<script setup lang="ts">
import ConstructeurTabs from '@/components/constructeur/ConstructeurTabs.vue';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Copy, ExternalLink, Pencil, Plus } from 'lucide-vue-next';
import { computed } from 'vue';

interface Row { id: string; title: string; slug: string; status: string; status_label: string; publish_at: string | null; updated_at: string | null; has_draft: boolean; public_url: string | null }
interface SystemRow { key: string; label: string; group: string; url: string | null; id: string | null; live: boolean; has_draft: boolean; updated_at: string | null }
const props = defineProps<{ pages: Row[]; system: SystemRow[] }>();
const groups = computed(() => props.system.reduce<Record<string, SystemRow[]>>((out, row) => ((out[row.group] ??= []).push(row), out), {}));
const openSystem = (row: SystemRow) => router.post(route('admin.builder.pages.system', row.key));
const duplicate = (p: Row) => router.post(route('admin.builder.pages.duplicate', p.id));
const { can, hasRole } = useShared();
const canManage = () => hasRole('super-admin') || can('builder.page.manage');
const canPublish = () => hasRole('super-admin') || can('builder.page.publish');
const form = useForm({ title: '' });
const chip: Record<string, string> = { draft: 'c-mute', published: 'c-ok', scheduled: 'c-info' };

function remove(p: Row) {
    if (confirm(`Supprimer définitivement la page « ${p.title} » et son historique ?`)) router.delete(route('admin.builder.pages.destroy', p.id));
}
</script>

<template>
    <AppLayout space="admin" title="Constructeur de pages" active="builder">
        <ConstructeurTabs current="pages" />

        <h2 class="mb-1 text-lg font-semibold text-navy">Pages du site</h2>
        <p class="mb-4 text-sm muted">Toutes les pages existantes se modifient dans l’éditeur. Rien ne change pour les visiteurs avant « Publier ».</p>
        <div class="mb-8 flex flex-col gap-4">
            <section v-for="(rows, name) in groups" :key="name">
                <h3 class="mb-2 text-[12px] font-bold tracking-[.14em] text-muted uppercase">{{ name }}</h3>
                <ul class="m-0 grid list-none grid-cols-1 gap-3 p-0 sm:grid-cols-2 xl:grid-cols-3">
                    <li v-for="row in rows" :key="row.key" class="card flex flex-col gap-3 p-4">
                        <div class="flex items-start justify-between gap-2">
                            <b class="text-navy">{{ row.label }}</b>
                            <span class="chip" :class="row.live ? 'c-ok' : 'c-mute'">{{ row.live ? 'Personnalisée' : 'D’origine' }}</span>
                        </div>
                        <span v-if="row.has_draft" class="chip c-warn self-start">Modifications non publiées</span>
                        <p v-if="!row.url" class="text-[12px] muted">Publiez d’abord une fiche de ce type : elle servira d’aperçu.</p>
                        <div class="mt-auto flex gap-2">
                            <button type="button" class="btn btn-navy btn-sm" :disabled="!row.url || !canManage()" @click="openSystem(row)"><Pencil class="size-3.5" aria-hidden="true" /> Modifier</button>
                            <a v-if="row.url" :href="row.url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><ExternalLink class="size-3.5" aria-hidden="true" /> Voir</a>
                        </div>
                    </li>
                </ul>
            </section>
        </div>

        <h2 class="mb-3 text-lg font-semibold text-navy">Mes pages</h2>
        <form v-if="canManage()" class="card mb-6 flex flex-wrap items-end gap-3 p-4" @submit.prevent="form.post(route('admin.builder.pages.store'))">
            <div class="field min-w-[240px] flex-1">
                <label for="new-title">Nouvelle page</label>
                <input id="new-title" v-model="form.title" class="input" maxlength="160" placeholder="Titre de la page" required />
                <span v-if="form.errors.title" class="err-t" role="alert">{{ form.errors.title }}</span>
            </div>
            <button type="submit" class="btn btn-navy" :disabled="form.processing"><Plus class="size-4" aria-hidden="true" /> Créer et ouvrir l’éditeur</button>
        </form>
        <div class="overflow-x-auto">
            <table class="tbl min-w-[680px]">
                <thead><tr><th scope="col">Page</th><th scope="col">Statut</th><th scope="col">Mise à jour</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    <tr v-for="p in pages" :key="p.id">
                        <td><b class="block">{{ p.title }}</b><span class="text-[12px] muted">/p/{{ p.slug }}</span></td>
                        <td>
                            <span class="chip" :class="chip[p.status]">{{ p.status_label }}</span>
                            <span v-if="p.status === 'scheduled' && p.publish_at" class="ml-2 text-[12px] muted">{{ formatDate(p.publish_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</span>
                            <span v-if="p.has_draft" class="chip c-warn ml-2">Modifications non publiées</span>
                        </td>
                        <td>{{ formatDate(p.updated_at, { dateStyle: 'medium' }) }}</td>
                        <td class="whitespace-nowrap text-right">
                            <a v-if="p.public_url" :href="p.public_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Voir</a>
                            <Link :href="route('admin.builder.pages.edit', p.id)" class="btn btn-navy btn-sm ml-2">{{ canManage() ? 'Modifier' : 'Consulter' }}</Link>
                            <button v-if="canManage()" type="button" class="btn btn-ghost btn-sm ml-2" @click="duplicate(p)"><Copy class="size-3.5" aria-hidden="true" /> Dupliquer</button>
                            <button v-if="canPublish()" type="button" class="btn btn-ghost btn-sm ml-2 !text-err" @click="remove(p)">Supprimer</button>
                        </td>
                    </tr>
                    <tr v-if="!pages.length"><td colspan="4" class="py-8 text-center muted">Aucune page pour le moment.</td></tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
