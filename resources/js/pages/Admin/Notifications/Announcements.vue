<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Pin, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

/** Annonces du tableau d'affichage (CDC §12.3). */
interface Ann {
    ulid: string;
    title: string;
    content: string;
    audience: string;
    cohort_id: number | null;
    is_published: boolean;
    pinned: boolean;
    publish_at: string | null;
    expires_at: string | null;
}
defineProps<{ announcements: Ann[]; audiences: Record<string, string>; cohorts: { id: number; name: string }[] }>();

const editing = ref<string | null>(null);
const form = useForm({ title: '', content: '', audience: 'all', cohort_id: null as number | null, is_published: true, pinned: false, publish_at: '' as string | null, expires_at: '' as string | null });

function edit(a: Ann) {
    editing.value = a.ulid;
    form.defaults({ title: a.title, content: a.content, audience: a.audience, cohort_id: a.cohort_id, is_published: a.is_published, pinned: a.pinned, publish_at: a.publish_at ?? '', expires_at: a.expires_at ?? '' }).reset();
}
function reset() {
    editing.value = null;
    form.defaults({ title: '', content: '', audience: 'all', cohort_id: null, is_published: true, pinned: false, publish_at: '', expires_at: '' }).reset();
}
function submit() {
    form.transform((d) => ({ ...d, publish_at: d.publish_at || null, expires_at: d.expires_at || null }));
    const opts = { preserveScroll: true, onSuccess: reset };
    if (editing.value) form.put(route('admin.announcements.update', editing.value), opts);
    else form.post(route('admin.announcements.store'), opts);
}
const remove = (a: Ann) => confirm(`Supprimer l’annonce « ${a.title} » ?`) && router.delete(route('admin.announcements.destroy', a.ulid), { preserveScroll: true });
</script>

<template>
    <AppLayout space="admin" title="Annonces" active="announcements">
        <div class="grid gap-6 lg:grid-cols-[1fr_420px]">
            <section class="flex flex-col gap-3" aria-label="Annonces">
                <p v-if="!announcements.length" class="card p-5 text-sm muted">Aucune annonce.</p>
                <article v-for="a in announcements" :key="a.ulid" class="card flex items-start gap-3 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2 text-sm font-semibold"><Pin v-if="a.pinned" class="size-4 text-gold-700" aria-label="Épinglée" />{{ a.title }}
                            <span class="chip c-info">{{ audiences[a.audience] }}</span><span v-if="!a.is_published" class="chip c-mute">Brouillon</span></p>
                        <p class="text-[12px] muted">{{ a.publish_at ? 'Publication : ' + a.publish_at.replace('T', ' ') : 'Publication immédiate' }}{{ a.expires_at ? ' · expire le ' + a.expires_at.replace('T', ' ') : '' }}</p>
                    </div>
                    <button type="button" class="icon-btn" :aria-label="`Modifier ${a.title}`" @click="edit(a)"><Pencil class="size-4" aria-hidden="true" /></button>
                    <button type="button" class="icon-btn" :aria-label="`Supprimer ${a.title}`" @click="remove(a)"><Trash2 class="size-4" aria-hidden="true" /></button>
                </article>
            </section>
            <form class="card flex flex-col gap-4 p-5" @submit.prevent="submit">
                <h2 class="text-[16px] font-semibold">{{ editing ? 'Modifier l’annonce' : 'Nouvelle annonce' }}</h2>
                <div class="field"><label for="a-title">Titre</label><input id="a-title" v-model="form.title" class="input" required maxlength="200" /><p v-if="form.errors.title" class="err-t">{{ form.errors.title }}</p></div>
                <div class="field"><label for="a-content">Contenu</label><textarea id="a-content" v-model="form.content" class="textarea" rows="6" required /><p class="help">HTML simple accepté (paragraphes, liens, listes) ; le contenu est nettoyé à l’enregistrement.</p></div>
                <div class="field"><label for="a-aud">Audience</label><select id="a-aud" v-model="form.audience" class="select"><option v-for="(l, k) in audiences" :key="k" :value="k">{{ l }}</option></select></div>
                <div v-if="form.audience === 'cohort'" class="field"><label for="a-coh">Cohorte</label><select id="a-coh" v-model="form.cohort_id" class="select" required><option :value="null" disabled>Choisir…</option><option v-for="c in cohorts" :key="c.id" :value="c.id">{{ c.name }}</option></select><p v-if="form.errors.cohort_id" class="err-t">{{ form.errors.cohort_id }}</p></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="field"><label for="a-pub">Publication programmée</label><input id="a-pub" v-model="form.publish_at" type="datetime-local" class="input" /></div>
                    <div class="field"><label for="a-exp">Expiration</label><input id="a-exp" v-model="form.expires_at" type="datetime-local" class="input" /><p v-if="form.errors.expires_at" class="err-t">{{ form.errors.expires_at }}</p></div>
                </div>
                <label class="check"><input v-model="form.is_published" type="checkbox" /> Publiée</label>
                <label class="check"><input v-model="form.pinned" type="checkbox" /> Épinglée en haut</label>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-navy" :disabled="form.processing"><Plus class="size-4" aria-hidden="true" /> Enregistrer</button>
                    <button v-if="editing" type="button" class="btn btn-ghost" @click="reset">Annuler</button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
