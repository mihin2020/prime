<script setup lang="ts">
import SectionsEditor from '@/components/metier/SectionsEditor.vue';
import { uid } from '@/components/metier/util';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Plus, Save, Trash2 } from 'lucide-vue-next';

/** Modèle de diagnostic 360° : dimensions pondérées, critères notés de 1 à 5, questions ouvertes. */
const props = defineProps<{ template: { ulid: string; name: string; sector: string | null; description: string | null; dimensions: any[]; open_questions: string[] } | null }>();
const t = props.template;
const form = useForm({
    name: t?.name ?? '', sector: t?.sector ?? '', description: t?.description ?? '',
    dimensions: t?.dimensions ?? [{ key: uid('d'), label: '', weight: 1, criteria: [{ key: uid('c'), label: '' }] }],
    open_questions: t?.open_questions ?? ['Quel est le point fort principal ?', 'Quelle amélioration apporterait le plus ?'],
});
const save = () => (t ? form.put(route('admin.metier.templates.update', t.ulid)) : form.post(route('admin.metier.templates.store')));
</script>

<template>
    <AppLayout space="admin" :title="t ? 'Modifier le modèle' : 'Nouveau modèle de diagnostic'" active="metier">
        <form class="flex max-w-4xl flex-col gap-5" @submit.prevent="save">
            <div class="card grid gap-3 p-5 md:grid-cols-2">
                <div class="field"><label for="n">Nom du modèle</label><input id="n" v-model="form.name" class="input" required /><p v-if="form.errors.name" class="err-t">{{ form.errors.name }}</p></div>
                <div class="field"><label for="s">Secteur</label><input id="s" v-model="form.sector" class="input" /></div>
                <div class="field md:col-span-2"><label for="d">Description</label><textarea id="d" v-model="form.description" class="textarea" rows="2" /></div>
            </div>
            <h2 class="h2">Dimensions et critères</h2>
            <SectionsEditor v-model="form.dimensions" mode="diagnostic" :errors="form.errors" />
            <section class="card flex flex-col gap-2 p-5" aria-labelledby="oq"><h2 id="oq" class="h2">Questions ouvertes</h2>
                <div v-for="(q, i) in form.open_questions" :key="i" class="flex gap-2"><label :for="`oq-${i}`" class="sr-only">Question ouverte {{ i + 1 }}</label><input :id="`oq-${i}`" v-model="form.open_questions[i]" class="input flex-1" required />
                    <button type="button" class="btn btn-ghost btn-sm" aria-label="Supprimer la question" @click="form.open_questions.splice(i, 1)"><Trash2 class="size-3.5" aria-hidden="true" /></button></div>
                <div><button type="button" class="btn btn-ghost btn-sm" @click="form.open_questions.push('')"><Plus class="size-3.5" aria-hidden="true" /> Ajouter</button></div>
            </section>
            <div class="flex gap-2"><button class="btn btn-gold" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer</button><Link :href="route('admin.metier.index', { onglet: 'diagnostic' })" class="btn btn-ghost">Annuler</Link></div>
        </form>
    </AppLayout>
</template>
