<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import FieldError from '@/components/site/admin/FieldError.vue';
import { useCanManage } from '@/components/site/admin/useCanManage';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

/** Chiffres clés : un chiffre sans valeur reste masqué sur le site (4 chiffres affichés au plus). */
interface Row { id: string; value: string | null; suffix: string | null; label: string; position: number; is_published: boolean }
defineProps<{ figures: Row[] }>();
const canManage = useCanManage();
const editing = ref<string | null>(null);
const form = useForm({ value: '', suffix: '', label: '', position: null as number | null, is_published: true });

function edit(r: Row | null) {
    editing.value = r?.id ?? null;
    form.clearErrors();
    Object.assign(form, { value: r?.value ?? '', suffix: r?.suffix ?? '', label: r?.label ?? '', position: r?.position ?? null, is_published: r?.is_published ?? true });
}
function submit() {
    const opts = { preserveScroll: true, onSuccess: () => edit(null) };
    if (editing.value) form.put(route('admin.pages.figures.update', editing.value), opts);
    else form.post(route('admin.pages.figures.store'), opts);
}
function destroy(r: Row) {
    if (confirm('Supprimer ce chiffre clé ?')) router.delete(route('admin.pages.figures.destroy', r.id), { preserveScroll: true });
}
</script>

<template>
    <AppLayout space="admin" title="Chiffres clés" active="pages">
        <ContentTabs current="figures" />
        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="overflow-x-auto">
                <table class="tbl min-w-[520px]">
                    <thead><tr><th scope="col">Ordre</th><th scope="col">Valeur</th><th scope="col">Libellé</th><th scope="col">Affichage</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-for="f in figures" :key="f.id">
                            <td>{{ f.position }}</td>
                            <td><b v-if="f.value">{{ f.value }} {{ f.suffix }}</b><span v-else class="chip c-warn">À compléter</span></td>
                            <td>{{ f.label }}</td>
                            <td><span class="chip" :class="f.is_published && f.value ? 'c-ok' : 'c-mute'">{{ f.is_published && f.value ? 'Affiché' : 'Masqué' }}</span></td>
                            <td class="text-right whitespace-nowrap"><template v-if="canManage"><button type="button" class="btn btn-ghost btn-sm" @click="edit(f)">Modifier</button><button type="button" class="btn btn-ghost btn-sm ml-2" @click="destroy(f)">Supprimer</button></template></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <form v-if="canManage" class="card flex flex-col gap-4 self-start p-5" @submit.prevent="submit">
                <b>{{ editing ? 'Modifier le chiffre' : 'Nouveau chiffre' }}</b>
                <div class="grid grid-cols-2 gap-3">
                    <div class="field"><label for="k-v">Valeur</label><input id="k-v" v-model="form.value" class="input" placeholder="17, 2013, 250+" /><FieldError :message="form.errors.value" /></div>
                    <div class="field"><label for="k-s">Unité</label><input id="k-s" v-model="form.suffix" class="input" placeholder="ans" /></div>
                </div>
                <div class="field"><label for="k-l">Libellé *</label><input id="k-l" v-model="form.label" class="input" required /><FieldError :message="form.errors.label" /></div>
                <div class="field"><label for="k-p">Ordre</label><input id="k-p" v-model.number="form.position" type="number" min="0" class="input" /></div>
                <label class="check"><input v-model="form.is_published" type="checkbox" /> Afficher (si une valeur est saisie)</label>
                <div class="flex gap-2"><button type="submit" class="btn btn-navy" :disabled="form.processing">Enregistrer</button><button v-if="editing" type="button" class="btn btn-ghost" @click="edit(null)">Annuler</button></div>
            </form>
        </div>
    </AppLayout>
</template>
