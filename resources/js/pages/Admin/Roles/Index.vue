<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { Lock, Plus, Save, Trash2 } from 'lucide-vue-next';
import { reactive } from 'vue';

/** Matrice rôles × permissions (maquette AdminRoles). */
interface RoleRow {
    id: number;
    name: string;
    label: string;
    base: boolean;
    locked: boolean;
    users_count: number;
    permissions: string[];
}
const props = defineProps<{ roles: RoleRow[]; groups: { module: string; permissions: { name: string; label: string }[] }[] }>();
const state = reactive<Record<number, string[]>>(Object.fromEntries(props.roles.map((r) => [r.id, [...r.permissions]])));
const create = useForm({ name: '' });

const has = (r: RoleRow, p: string) => r.locked || state[r.id].includes(p);
function toggle(r: RoleRow, p: string) {
    if (r.locked) return;
    const list = state[r.id];
    const i = list.indexOf(p);
    if (i >= 0) list.splice(i, 1);
    else list.push(p);
}
const save = (r: RoleRow) => router.put(route('admin.roles.update', r.id), { permissions: state[r.id] }, { preserveScroll: true });
const remove = (r: RoleRow) => confirm(`Supprimer le rôle « ${r.name} » ?`) && router.delete(route('admin.roles.destroy', r.id), { preserveScroll: true });
const dirty = (r: RoleRow) => JSON.stringify([...state[r.id]].sort()) !== JSON.stringify([...r.permissions].sort());
</script>

<template>
    <AppLayout space="admin" title="Rôles et permissions" active="roles">
        <div class="flex flex-col gap-5">
            <form class="flex flex-wrap items-end gap-3" @submit.prevent="create.post(route('admin.roles.store'), { preserveScroll: true, onSuccess: () => create.reset() })">
                <div class="field"><label for="r-name">Nouveau rôle personnalisé</label><input id="r-name" v-model="create.name" class="input" placeholder="ex. comptable" required maxlength="40" /><p v-if="create.errors.name" class="err-t">{{ create.errors.name }}</p></div>
                <button type="submit" class="btn btn-navy" :disabled="create.processing"><Plus class="size-4" aria-hidden="true" /> Créer</button>
            </form>
            <div class="card overflow-x-auto">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th scope="col">Permission</th>
                            <th v-for="r in roles" :key="r.id" scope="col" class="text-center">
                                {{ r.label }}<br /><span class="text-[11px] muted">{{ r.users_count }} utilisateur(s)</span>
                                <Lock v-if="r.locked" class="mx-auto size-3.5" aria-label="Non modifiable" />
                            </th>
                        </tr>
                    </thead>
                    <tbody v-for="g in groups" :key="g.module">
                        <tr><th :colspan="roles.length + 1" scope="colgroup" class="soft text-left uppercase tracking-wide">{{ g.module }}</th></tr>
                        <tr v-for="p in g.permissions" :key="p.name">
                            <td>{{ p.label }}<br /><code class="text-[11px] muted">{{ p.name }}</code></td>
                            <td v-for="r in roles" :key="r.id" class="text-center">
                                <input type="checkbox" :checked="has(r, p.name)" :disabled="r.locked" :aria-label="`${r.label} : ${p.label}`" @change="toggle(r, p.name)" />
                            </td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td />
                            <td v-for="r in roles" :key="r.id" class="text-center">
                                <button v-if="!r.locked" type="button" class="btn btn-ghost btn-sm" :disabled="!dirty(r)" @click="save(r)"><Save class="size-3.5" aria-hidden="true" /> Enregistrer</button>
                                <button v-if="!r.base" type="button" class="icon-btn" :aria-label="`Supprimer le rôle ${r.name}`" @click="remove(r)"><Trash2 class="size-4" aria-hidden="true" /></button>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
