<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import FieldError from '@/components/site/admin/FieldError.vue';
import { useCanManage } from '@/components/site/admin/useCanManage';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

/** Questions fréquentes (CNT-01) : thème, ordre, publication, affichage sur l'accueil. */
interface Row { id: string; theme: string; question: string; answer: string; position: number; is_published: boolean; show_on_home: boolean }
defineProps<{ faqs: Row[]; themes: string[] }>();
const canManage = useCanManage();
const editing = ref<string | null>(null);
const form = useForm({ theme: '', question: '', answer: '', position: null as number | null, is_published: true, show_on_home: false });

function edit(r: Row | null) {
    editing.value = r?.id ?? null;
    form.clearErrors();
    Object.assign(form, { theme: r?.theme ?? '', question: r?.question ?? '', answer: r?.answer ?? '', position: r?.position ?? null, is_published: r?.is_published ?? true, show_on_home: r?.show_on_home ?? false });
    document.getElementById('faq-theme')?.focus();
}
function submit() {
    const opts = { preserveScroll: true, onSuccess: () => edit(null) };
    if (editing.value) form.put(route('admin.pages.faqs.update', editing.value), opts);
    else form.post(route('admin.pages.faqs.store'), opts);
}
function destroy(r: Row) {
    if (confirm('Supprimer cette question ?')) router.delete(route('admin.pages.faqs.destroy', r.id), { preserveScroll: true });
}
</script>

<template>
    <AppLayout space="admin" title="Questions fréquentes" active="pages">
        <ContentTabs current="faqs" />
        <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
            <div class="overflow-x-auto">
                <table class="tbl min-w-[620px]">
                    <thead><tr><th scope="col">Ordre</th><th scope="col">Thème</th><th scope="col">Question</th><th scope="col">État</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-for="f in faqs" :key="f.id">
                            <td>{{ f.position }}</td><td class="text-[13px]">{{ f.theme }}</td><td>{{ f.question }}</td>
                            <td class="whitespace-nowrap"><span class="chip" :class="f.is_published ? 'c-ok' : 'c-mute'">{{ f.is_published ? 'Publiée' : 'Masquée' }}</span><span v-if="f.show_on_home" class="chip c-gold ml-1">Accueil</span></td>
                            <td class="text-right whitespace-nowrap">
                                <template v-if="canManage"><button type="button" class="btn btn-ghost btn-sm" @click="edit(f)">Modifier</button><button type="button" class="btn btn-ghost btn-sm ml-2" @click="destroy(f)">Supprimer</button></template>
                            </td>
                        </tr>
                        <tr v-if="!faqs.length"><td colspan="5" class="text-center muted">Aucune question.</td></tr>
                    </tbody>
                </table>
            </div>
            <form v-if="canManage" class="card flex flex-col gap-4 self-start p-5" @submit.prevent="submit">
                <b>{{ editing ? 'Modifier la question' : 'Nouvelle question' }}</b>
                <div class="field">
                    <label for="faq-theme">Thème *</label><input id="faq-theme" v-model="form.theme" class="input" list="faq-themes" required />
                    <datalist id="faq-themes"><option v-for="t in themes" :key="t" :value="t" /></datalist><FieldError :message="form.errors.theme" />
                </div>
                <div class="field"><label for="faq-q">Question *</label><input id="faq-q" v-model="form.question" class="input" required /><FieldError :message="form.errors.question" /></div>
                <div class="field"><label for="faq-a">Réponse *</label><textarea id="faq-a" v-model="form.answer" class="textarea" required /><FieldError :message="form.errors.answer" /></div>
                <div class="field"><label for="faq-p">Ordre</label><input id="faq-p" v-model.number="form.position" type="number" min="0" class="input" placeholder="à la fin si vide" /></div>
                <label class="check"><input v-model="form.is_published" type="checkbox" /> Publiée</label>
                <label class="check"><input v-model="form.show_on_home" type="checkbox" /> Afficher sur l’accueil (modèle Digital)</label>
                <div class="flex gap-2"><button type="submit" class="btn btn-navy" :disabled="form.processing">Enregistrer</button><button v-if="editing" type="button" class="btn btn-ghost" @click="edit(null)">Annuler</button></div>
            </form>
        </div>
    </AppLayout>
</template>
