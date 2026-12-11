<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import FieldError from '@/components/site/admin/FieldError.vue';
import { useCanManage } from '@/components/site/admin/useCanManage';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

interface Row { id: string; name: string; slug: string; position: number; posts_count: number }
defineProps<{ categories: Row[] }>();
const canManage = useCanManage();
const editing = ref<string | null>(null);
const form = useForm({ name: '', slug: '', position: 0 as number | null });

function edit(r: Row | null) {
    editing.value = r?.id ?? null;
    form.clearErrors();
    form.name = r?.name ?? '';
    form.slug = r?.slug ?? '';
    form.position = r?.position ?? 0;
}
function submit() {
    const opts = { preserveScroll: true, onSuccess: () => edit(null) };
    if (editing.value) form.put(route('admin.pages.categories.update', editing.value), opts);
    else form.post(route('admin.pages.categories.store'), opts);
}
function destroy(r: Row) {
    if (confirm(`Supprimer la catégorie « ${r.name} » ? Ses articles resteront publiés, sans catégorie.`)) router.delete(route('admin.pages.categories.destroy', r.id), { preserveScroll: true });
}
</script>

<template>
    <AppLayout space="admin" title="Catégories du blog" active="pages">
        <ContentTabs current="categories" />
        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="overflow-x-auto">
                <table class="tbl min-w-[520px]">
                    <thead><tr><th scope="col">Nom</th><th scope="col">Adresse</th><th scope="col">Articles</th><th scope="col">Ordre</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-for="c in categories" :key="c.id">
                            <td><b>{{ c.name }}</b></td><td class="text-[13px] muted">{{ c.slug }}</td><td>{{ c.posts_count }}</td><td>{{ c.position }}</td>
                            <td class="text-right whitespace-nowrap">
                                <template v-if="canManage">
                                    <button type="button" class="btn btn-ghost btn-sm" @click="edit(c)">Modifier</button>
                                    <button type="button" class="btn btn-ghost btn-sm ml-2" @click="destroy(c)">Supprimer</button>
                                </template>
                            </td>
                        </tr>
                        <tr v-if="!categories.length"><td colspan="5" class="text-center muted">Aucune catégorie.</td></tr>
                    </tbody>
                </table>
            </div>
            <form v-if="canManage" class="card flex flex-col gap-4 self-start p-5" @submit.prevent="submit">
                <b>{{ editing ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}</b>
                <div class="field"><label for="cat-name">Nom *</label><input id="cat-name" v-model="form.name" class="input" required /><FieldError :message="form.errors.name" /></div>
                <div class="field"><label for="cat-slug">Adresse (slug)</label><input id="cat-slug" v-model="form.slug" class="input" placeholder="générée depuis le nom" /><FieldError :message="form.errors.slug" /></div>
                <div class="field"><label for="cat-pos">Ordre</label><input id="cat-pos" v-model.number="form.position" type="number" min="0" class="input" /></div>
                <div class="flex gap-2"><button type="submit" class="btn btn-navy" :disabled="form.processing">Enregistrer</button><button v-if="editing" type="button" class="btn btn-ghost" @click="edit(null)">Annuler</button></div>
            </form>
        </div>
    </AppLayout>
</template>
