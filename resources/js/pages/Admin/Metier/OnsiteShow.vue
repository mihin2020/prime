<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { FileDown, Trash2 } from 'lucide-vue-next';

/** Session en présentiel : inscription, feuille d'émargement (case + horodatage), attestation de présence PDF. */
const props = defineProps<{
    session: { ulid: string; title: string; kind: string; location: string; starts_at: string; ends_at: string | null; capacity: number; facilitator: string | null; agenda: string | null };
    participants: { ulid: string; name: string; email: string | null; signed_at: string | null }[];
}>();
const { can, hasRole } = useShared();
const manage = hasRole('super-admin') || can('metier.session.manage');
const form = useForm({ name: '', email: '' });
const add = () => form.post(route('admin.metier.onsite.participants.store', props.session.ulid), { preserveScroll: true, onSuccess: () => form.reset() });
</script>

<template>
    <AppLayout space="admin" :title="session.title" active="metier">
        <div class="flex flex-col gap-6">
            <section class="card p-5"><p><b>{{ session.starts_at.replace('T', ' ') }}</b> · {{ session.location }} · {{ session.kind === 'team_building' ? 'Team building' : 'Formation' }} · Animateur : {{ session.facilitator ?? '—' }}</p>
                <pre v-if="session.agenda" class="mt-3 whitespace-pre-wrap font-sans text-sm">{{ session.agenda }}</pre></section>

            <section class="card p-5" aria-labelledby="h-e">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><h2 id="h-e" class="h2">Émargement ({{ participants.filter((p) => p.signed_at).length }} / {{ participants.length }} présents, capacité {{ session.capacity }})</h2>
                    <a :href="route('admin.metier.onsite.sheet', session.ulid)" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><FileDown class="size-3.5" aria-hidden="true" /> Feuille PDF</a></div>
                <table class="tbl bg-white"><thead><tr><th scope="col">Participant</th><th scope="col">Présence</th><th scope="col">Horodatage</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody>
                    <tr v-if="!participants.length"><td colspan="4" class="muted text-center">Aucun inscrit.</td></tr>
                    <tr v-for="p in participants" :key="p.ulid"><td><b>{{ p.name }}</b><br /><span class="muted text-xs">{{ p.email }}</span></td>
                        <td><label class="check"><input type="checkbox" :checked="!!p.signed_at" :disabled="!manage" :aria-label="`Présence de ${p.name}`" @change="router.post(route('admin.metier.onsite.sign', p.ulid), {}, { preserveScroll: true })" /> Signé</label></td>
                        <td>{{ p.signed_at ?? '—' }}</td>
                        <td class="text-right"><a v-if="p.signed_at" :href="route('admin.metier.onsite.certificate', p.ulid)" class="btn btn-ghost btn-sm" target="_blank" rel="noopener">Attestation</a>
                            <button v-if="manage" class="btn btn-ghost btn-sm" :aria-label="`Retirer ${p.name}`" @click="router.delete(route('admin.metier.onsite.participants.destroy', p.ulid), { preserveScroll: true })"><Trash2 class="size-3.5" aria-hidden="true" /></button></td></tr></tbody></table>
                <form v-if="manage" class="mt-4 grid items-end gap-3 md:grid-cols-3" @submit.prevent="add">
                    <div class="field"><label for="p-n">Nom</label><input id="p-n" v-model="form.name" class="input" required /><p v-if="form.errors.name" class="err-t">{{ form.errors.name }}</p></div>
                    <div class="field"><label for="p-e">E-mail</label><input id="p-e" v-model="form.email" type="email" class="input" /><p v-if="form.errors.email" class="err-t">{{ form.errors.email }}</p></div>
                    <div><button class="btn btn-navy btn-sm" :disabled="form.processing">Inscrire</button></div>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
