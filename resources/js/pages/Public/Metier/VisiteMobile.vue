<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { Camera, Save, Send, Trash2 } from 'lucide-vue-next';

/** Saisie mobile d'une visite mystère (maquette VisiteMobile) : note 0-5, commentaire, photos JPG/PNG 5 Mo, brouillon. */
interface Crit { key: string; label: string; proof?: boolean }
const props = defineProps<{
    visit: { ulid: string; site_name: string; visit_date: string; status: string; editable: boolean; sections: { key: string; label: string; criteria: Crit[] }[]; answers: Record<string, { note: number | null; comment: string | null }>; general_comment: string | null; photos: { ulid: string; criterion_key: string | null; url: string }[] };
}>();
useShared();
const answers: Record<string, { note: number | null; comment: string }> = {};
props.visit.sections.forEach((s) => s.criteria.forEach((c) => (answers[c.key] = { note: props.visit.answers[c.key]?.note ?? null, comment: props.visit.answers[c.key]?.comment ?? '' })));
const form = useForm({ answers, general_comment: props.visit.general_comment ?? '' });
const save = () => form.put(route('metier.visits.save', props.visit.ulid), { preserveScroll: true });
const submit = () => confirm('Soumettre définitivement la visite ?') && form.post(route('metier.visits.submit', props.visit.ulid));
const photoErrors = useForm({ photo: null as File | null, criterion_key: '' });
function upload(key: string, e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    photoErrors.photo = file;
    photoErrors.criterion_key = key;
    photoErrors.post(route('metier.visits.photos.store', props.visit.ulid), { forceFormData: true, preserveScroll: true, onFinish: () => ((e.target as HTMLInputElement).value = '') });
}
</script>

<template>
    <AppLayout space="admin" :title="`Visite — ${visit.site_name}`" active="metier">
        <div class="mx-auto flex max-w-xl flex-col gap-5">
            <p class="muted">{{ visit.site_name }} · {{ visit.visit_date }}. Notez chaque critère de 0 (très mauvais) à 5 (excellent).</p>
            <p v-if="!visit.editable" class="card p-4" role="status">Cette visite est soumise : elle n’est plus modifiable.</p>
            <p v-if="form.errors.answers" class="err-t" role="alert">{{ form.errors.answers }}</p>
            <p v-if="photoErrors.errors.photo" class="err-t" role="alert">{{ photoErrors.errors.photo }}</p>
            <fieldset v-for="s in visit.sections" :key="s.key" class="card flex flex-col gap-4 p-4" :disabled="!visit.editable"><legend class="font-bold">{{ s.label }}</legend>
                <div v-for="c in s.criteria" :key="c.key" class="flex flex-col gap-2 border-b border-line pb-3">
                    <p :id="`c-${c.key}`" class="text-sm">{{ c.label }}</p>
                    <div class="flex flex-wrap gap-1.5" role="radiogroup" :aria-labelledby="`c-${c.key}`"><label v-for="n in 6" :key="n" class="btn btn-sm min-w-11 cursor-pointer justify-center" :class="form.answers[c.key].note === n - 1 ? 'btn-navy' : 'btn-ghost'"><input v-model="form.answers[c.key].note" type="radio" class="sr-only" :name="c.key" :value="n - 1" />{{ n - 1 }}</label></div>
                    <label :for="`m-${c.key}`" class="sr-only">Commentaire</label><textarea :id="`m-${c.key}`" v-model="form.answers[c.key].comment" class="textarea" rows="2" placeholder="Commentaire" />
                    <div class="flex flex-wrap items-center gap-2"><a v-for="p in visit.photos.filter((x) => x.criterion_key === c.key)" :key="p.ulid" :href="p.url" target="_blank" rel="noopener" class="text-xs underline">Photo</a>
                        <button v-for="p in visit.photos.filter((x) => x.criterion_key === c.key)" v-show="visit.editable" :key="'d' + p.ulid" type="button" class="btn btn-ghost btn-sm" aria-label="Supprimer la photo" @click="router.delete(route('metier.photos.destroy', p.ulid), { preserveScroll: true })"><Trash2 class="size-3.5" aria-hidden="true" /></button>
                        <label v-if="visit.editable" class="btn btn-ghost btn-sm cursor-pointer"><Camera class="size-3.5" aria-hidden="true" /> {{ c.proof ? 'Preuve photo' : 'Photo' }}<input type="file" accept="image/jpeg,image/png" class="sr-only" @change="upload(c.key, $event)" /></label></div>
                </div>
            </fieldset>
            <div class="field"><label for="g">Commentaire général</label><textarea id="g" v-model="form.general_comment" class="textarea" rows="3" :disabled="!visit.editable" /></div>
            <div v-if="visit.editable" class="sticky bottom-0 flex gap-2 bg-soft py-3"><button class="btn btn-ghost flex-1" :disabled="form.processing" @click="save"><Save class="size-4" aria-hidden="true" /> Brouillon</button><button class="btn btn-gold flex-1" :disabled="form.processing" @click="submit"><Send class="size-4" aria-hidden="true" /> Soumettre</button></div>
        </div>
    </AppLayout>
</template>
