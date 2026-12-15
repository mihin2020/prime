<script setup lang="ts">
import SectionsEditor from '@/components/metier/SectionsEditor.vue';
import { uid } from '@/components/metier/util';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Save } from 'lucide-vue-next';

/** Grille de visite mystère : sections et critères pondérés, preuve photo facultative par critère. */
const props = defineProps<{ grid: { ulid: string; name: string; sector: string | null; sections: any[] } | null }>();
const g = props.grid;
const form = useForm({
    name: g?.name ?? '', sector: g?.sector ?? '',
    sections: g?.sections ?? [{ key: uid('s'), label: '', weight: 1, criteria: [{ key: uid('c'), label: '', weight: 1, proof: false }] }],
});
const save = () => (g ? form.put(route('admin.metier.grids.update', g.ulid)) : form.post(route('admin.metier.grids.store')));
</script>

<template>
    <AppLayout space="admin" :title="g ? 'Modifier la grille' : 'Nouvelle grille de visite mystère'" active="metier">
        <form class="flex max-w-4xl flex-col gap-5" @submit.prevent="save">
            <div class="card grid gap-3 p-5 md:grid-cols-2">
                <div class="field"><label for="n">Nom de la grille</label><input id="n" v-model="form.name" class="input" required /><p v-if="form.errors.name" class="err-t">{{ form.errors.name }}</p></div>
                <div class="field"><label for="s">Secteur</label><input id="s" v-model="form.sector" class="input" /></div>
            </div>
            <p class="help">Chaque critère est noté de 0 à 5 par l’évaluateur ; le score est la moyenne pondérée, par section puis globale.</p>
            <SectionsEditor v-model="form.sections" mode="grid" :errors="form.errors" />
            <div class="flex gap-2"><button class="btn btn-gold" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer</button><Link :href="route('admin.metier.index', { onglet: 'mystere' })" class="btn btn-ghost">Annuler</Link></div>
        </form>
    </AppLayout>
</template>
