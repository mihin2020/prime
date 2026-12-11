<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { router } from '@inertiajs/vue3';
import { Lock } from 'lucide-vue-next';

interface ModuleRow {
    slug: string;
    name: string;
    description: string;
    version: string;
    requires: string[];
    core: boolean;
    enabled: boolean;
}

const props = defineProps<{ modules: ModuleRow[] }>();
const nameOf = (slug: string) => props.modules.find((m) => m.slug === slug)?.name ?? slug;

function toggle(m: ModuleRow) {
    if (m.enabled && !confirm(`Désactiver le module « ${m.name} » ? Ses écrans seront masqués, ses données conservées.`)) return;
    router.post(route(m.enabled ? 'admin.modules.disable' : 'admin.modules.enable', m.slug), {}, { preserveScroll: true });
}
</script>

<template>
    <AppLayout space="admin" title="Gestionnaire de modules" active="modules">
        <p class="mb-5 max-w-3xl muted">Chaque module est livré avec le code de la plateforme puis activé ici. La désactivation masque ses routes, menus et blocs sans supprimer ses données. Aucune licence n’est requise.</p>
        <div class="overflow-x-auto">
            <table class="tbl min-w-[760px]">
                <thead>
                    <tr><th scope="col">Module</th><th scope="col">Version</th><th scope="col">Dépend de</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Action</span></th></tr>
                </thead>
                <tbody>
                    <tr v-for="m in modules" :key="m.slug">
                        <td>
                            <b class="block">{{ m.name }}</b>
                            <span class="text-[13px] muted">{{ m.description }}</span>
                        </td>
                        <td>{{ m.version }}</td>
                        <td class="text-[13px]">{{ m.requires.length ? m.requires.map(nameOf).join(', ') : '—' }}</td>
                        <td>
                            <span v-if="m.core" class="chip c-gold">Socle</span>
                            <span v-else-if="m.enabled" class="chip c-ok">Activé</span>
                            <span v-else class="chip c-mute">Désactivé</span>
                        </td>
                        <td class="text-right">
                            <span v-if="m.core" class="inline-flex items-center gap-1 text-[13px] muted"><Lock class="size-4" aria-hidden="true" /> Toujours actif</span>
                            <button v-else type="button" class="btn btn-sm" :class="m.enabled ? 'btn-ghost' : 'btn-navy'" @click="toggle(m)">{{ m.enabled ? 'Désactiver' : 'Activer' }}</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
