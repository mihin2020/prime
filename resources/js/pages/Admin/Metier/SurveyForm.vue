<script setup lang="ts">
import QuestionsEditor from '@/components/metier/QuestionsEditor.vue';
import { uid } from '@/components/metier/util';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Save } from 'lucide-vue-next';

/** Constructeur d'enquête (anonyme ou nominative), avec lien éventuel vers l'enquête « avant ». */
const props = defineProps<{ survey: { ulid: string; title: string; description: string | null; anonymous: boolean; questions: any[]; before_survey_id: number | null } | null; others: { id: number; title: string }[] }>();
const s = props.survey;
const form = useForm({
    title: s?.title ?? '', description: s?.description ?? '', anonymous: s?.anonymous ?? true, before_survey_id: (s?.before_survey_id ?? '') as number | '',
    questions: s?.questions ?? [{ key: uid('q'), type: 'rating', label: '', required: true, options: [] }],
});
const save = () => {
    const f = form.transform((d) => ({ ...d, before_survey_id: d.before_survey_id === '' ? null : d.before_survey_id }));
    return s ? f.put(route('admin.metier.surveys.update', s.ulid)) : f.post(route('admin.metier.surveys.store'));
};
</script>

<template>
    <AppLayout space="admin" :title="s ? 'Modifier l’enquête' : 'Nouvelle enquête'" active="metier">
        <form class="flex max-w-3xl flex-col gap-5" @submit.prevent="save">
            <div class="card grid gap-3 p-5 md:grid-cols-2">
                <div class="field md:col-span-2"><label for="t">Titre</label><input id="t" v-model="form.title" class="input" required /><p v-if="form.errors.title" class="err-t">{{ form.errors.title }}</p></div>
                <div class="field md:col-span-2"><label for="d">Présentation</label><textarea id="d" v-model="form.description" class="textarea" rows="2" /></div>
                <label class="check"><input v-model="form.anonymous" type="checkbox" /> Enquête anonyme (aucun lien entre répondant et réponse)</label>
                <div class="field"><label for="b">Enquête « avant » à comparer (si celle-ci est l’« après »)</label><select id="b" v-model="form.before_survey_id" class="select"><option value="">Aucune</option><option v-for="o in others" :key="o.id" :value="o.id">{{ o.title }}</option></select></div>
            </div>
            <QuestionsEditor v-model="form.questions" />
            <div class="flex gap-2"><button class="btn btn-gold" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer</button><Link :href="route('admin.metier.index', { onglet: 'enquetes' })" class="btn btn-ghost">Annuler</Link></div>
        </form>
    </AppLayout>
</template>
