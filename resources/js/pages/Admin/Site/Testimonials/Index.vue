<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import FieldError from '@/components/site/admin/FieldError.vue';
import { useCanManage } from '@/components/site/admin/useCanManage';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

/** Témoignages (carrousels des accueils). Publier uniquement avec l'accord écrit de la personne. */
interface Row { id: string; author_name: string; author_role: string | null; organization: string | null; location: string | null; quote: string; rating: number; position: number; is_published: boolean; is_example: boolean }
defineProps<{ testimonials: Row[] }>();
const canManage = useCanManage();
const editing = ref<string | null>(null);
const blank = { author_name: '', author_role: '', organization: '', location: '', quote: '', rating: 5, position: null as number | null, is_published: true, is_example: false };
const form = useForm({ ...blank });

function edit(r: Row | null) {
    editing.value = r?.id ?? null;
    form.clearErrors();
    Object.assign(form, r ? { author_name: r.author_name, author_role: r.author_role ?? '', organization: r.organization ?? '', location: r.location ?? '', quote: r.quote, rating: r.rating, position: r.position, is_published: r.is_published, is_example: r.is_example } : blank);
    document.getElementById('t-name')?.focus();
}
function submit() {
    const opts = { preserveScroll: true, onSuccess: () => edit(null) };
    if (editing.value) form.put(route('admin.pages.testimonials.update', editing.value), opts);
    else form.post(route('admin.pages.testimonials.store'), opts);
}
function destroy(r: Row) {
    if (confirm(`Supprimer le témoignage de ${r.author_name} ?`)) router.delete(route('admin.pages.testimonials.destroy', r.id), { preserveScroll: true });
}
</script>

<template>
    <AppLayout space="admin" title="Témoignages" active="pages">
        <ContentTabs current="testimonials" />
        <p v-if="testimonials.some((t) => t.is_example && t.is_published)" class="mb-4 rounded-card bg-warn-bg p-4 text-sm text-warn" role="note">
            Des témoignages d’exemple (fictifs) sont publiés. Remplacez-les par de vrais témoignages, recueillis avec l’accord écrit des personnes, avant la mise en ligne.
        </p>
        <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
            <ul class="flex flex-col gap-3">
                <li v-for="t in testimonials" :key="t.id" class="card flex flex-col gap-2 p-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <b>{{ t.author_name }}</b><span class="text-[12px] muted">{{ [t.author_role, t.organization, t.location].filter(Boolean).join(' · ') }}</span>
                        <span class="chip" :class="t.is_published ? 'c-ok' : 'c-mute'">{{ t.is_published ? 'Publié' : 'Masqué' }}</span>
                        <span v-if="t.is_example" class="chip c-warn">Exemple</span>
                        <span class="text-[12px] muted">{{ t.rating }}/5 · ordre {{ t.position }}</span>
                    </div>
                    <p class="text-sm muted">« {{ t.quote }} »</p>
                    <div v-if="canManage" class="flex gap-2"><button type="button" class="btn btn-ghost btn-sm" @click="edit(t)">Modifier</button><button type="button" class="btn btn-ghost btn-sm" @click="destroy(t)">Supprimer</button></div>
                </li>
                <li v-if="!testimonials.length" class="card p-6 text-center muted">Aucun témoignage.</li>
            </ul>
            <form v-if="canManage" class="card flex flex-col gap-4 self-start p-5" @submit.prevent="submit">
                <b>{{ editing ? 'Modifier le témoignage' : 'Nouveau témoignage' }}</b>
                <div class="field"><label for="t-name">Nom *</label><input id="t-name" v-model="form.author_name" class="input" required /><FieldError :message="form.errors.author_name" /></div>
                <div class="field"><label for="t-role">Fonction</label><input id="t-role" v-model="form.author_role" class="input" /></div>
                <div class="field"><label for="t-org">Organisation</label><input id="t-org" v-model="form.organization" class="input" /></div>
                <div class="field"><label for="t-loc">Ville, pays</label><input id="t-loc" v-model="form.location" class="input" /></div>
                <div class="field"><label for="t-quote">Témoignage *</label><textarea id="t-quote" v-model="form.quote" class="textarea" required /><FieldError :message="form.errors.quote" /></div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="field"><label for="t-rating">Note</label><select id="t-rating" v-model.number="form.rating" class="select"><option v-for="n in [5, 4, 3, 2, 1]" :key="n" :value="n">{{ n }}/5</option></select></div>
                    <div class="field"><label for="t-pos">Ordre</label><input id="t-pos" v-model.number="form.position" type="number" min="0" class="input" /></div>
                </div>
                <label class="check"><input v-model="form.is_published" type="checkbox" /> Publié</label>
                <label class="check"><input v-model="form.is_example" type="checkbox" /> Témoignage d’exemple (fictif)</label>
                <div class="flex gap-2"><button type="submit" class="btn btn-navy" :disabled="form.processing">Enregistrer</button><button v-if="editing" type="button" class="btn btn-ghost" @click="edit(null)">Annuler</button></div>
            </form>
        </div>
    </AppLayout>
</template>
