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
        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li v-for="m in modules" :key="m.slug" class="card flex flex-col gap-3 p-5" :class="{ 'bg-soft': !m.core && !m.enabled }">
                <div class="flex items-start justify-between gap-3">
                    <h2 class="text-[16px] leading-snug font-semibold text-navy">{{ m.name }}</h2>
                    <span v-if="m.core" class="chip c-gold shrink-0">Socle</span>
                    <span v-else-if="m.enabled" class="chip c-ok shrink-0">Activé</span>
                    <span v-else class="chip c-mute shrink-0">Désactivé</span>
                </div>
                <p class="flex-1 text-[13px] muted">{{ m.description }}</p>
                <p v-if="m.requires.length" class="text-[12px] muted">Dépend de : {{ m.requires.map(nameOf).join(', ') }}</p>
                <div class="flex items-center justify-between gap-2 border-t border-line pt-3">
                    <span class="text-[12px] muted">Version {{ m.version }}</span>
                    <span v-if="m.core" class="inline-flex min-h-9 items-center gap-1 text-[12px] muted"><Lock class="size-4" aria-hidden="true" /> Toujours actif</span>
                    <button v-else type="button" class="btn btn-sm" :class="m.enabled ? 'btn-ghost' : 'btn-navy'" :aria-label="`${m.enabled ? 'Désactiver' : 'Activer'} ${m.name}`" @click="toggle(m)">{{ m.enabled ? 'Désactiver' : 'Activer' }}</button>
                </div>
            </li>
        </ul>
    </AppLayout>
</template>
