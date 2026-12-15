<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Plus, Save, Trash2 } from 'lucide-vue-next';

/** Charte de service : engagements en blocs ; toute modification des blocs crée une nouvelle version. */
const props = defineProps<{ charter: { ulid: string; title: string; sector: string | null; version: number; blocks: { title: string; body: string }[] } | null }>();
const c = props.charter;
const form = useForm({ title: c?.title ?? '', sector: c?.sector ?? '', blocks: c?.blocks ?? [{ title: '', body: '' }], note: '' });
const save = () => (c ? form.put(route('admin.metier.charters.update', c.ulid)) : form.post(route('admin.metier.charters.store')));
</script>

<template>
    <AppLayout space="admin" :title="c ? `Modifier la charte (v${c.version})` : 'Nouvelle charte'" active="metier">
        <form class="flex max-w-3xl flex-col gap-5" @submit.prevent="save">
            <div class="card grid gap-3 p-5 md:grid-cols-2">
                <div class="field"><label for="t">Titre</label><input id="t" v-model="form.title" class="input" required /><p v-if="form.errors.title" class="err-t">{{ form.errors.title }}</p></div>
                <div class="field"><label for="s">Secteur</label><input id="s" v-model="form.sector" class="input" /></div>
            </div>
            <div v-for="(b, i) in form.blocks" :key="i" class="card flex flex-col gap-2 p-4">
                <div class="flex items-end gap-2"><div class="field flex-1"><label :for="`bt-${i}`">Engagement {{ i + 1 }}</label><input :id="`bt-${i}`" v-model="b.title" class="input" required /></div>
                    <button type="button" class="btn btn-ghost btn-sm" aria-label="Supprimer l’engagement" :disabled="form.blocks.length <= 1" @click="form.blocks.splice(i, 1)"><Trash2 class="size-3.5" aria-hidden="true" /></button></div>
                <div class="field"><label :for="`bb-${i}`">Texte</label><textarea :id="`bb-${i}`" v-model="b.body" class="textarea" rows="3" required /></div>
            </div>
            <div><button type="button" class="btn btn-ghost btn-sm" @click="form.blocks.push({ title: '', body: '' })"><Plus class="size-3.5" aria-hidden="true" /> Ajouter un engagement</button></div>
            <div v-if="c" class="field"><label for="note">Note de version (si les engagements changent)</label><input id="note" v-model="form.note" class="input" /></div>
            <div class="flex gap-2"><button class="btn btn-gold" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer</button><Link :href="route('admin.metier.index', { onglet: 'chartes' })" class="btn btn-ghost">Annuler</Link></div>
        </form>
    </AppLayout>
</template>
