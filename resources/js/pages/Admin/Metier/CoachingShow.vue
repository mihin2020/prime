<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { Lock, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

/** Parcours de coaching : séances, notes privées (coach uniquement), plan d'action, bilan, cohorte et jalons Leadership. */
interface Action { label: string; due: string | null; done: boolean }
interface Sess { ulid: string; held_on: string; duration_min: number; shared_summary: string | null; coach_notes: string | null; coachee_notes: string | null; action_plan: Action[] }
const props = defineProps<{
    program: { ulid: string; kind: string; kind_label: string; title: string; coach: string | null; coachee_name: string | null; objectives: string | null; planned_sessions: number; status: string; summary: string | null; starts_on: string | null; milestones: Action[] };
    is_coach: boolean; participants: { id: number; name: string; email: string | null }[]; sessions: Sess[];
}>();
const { can, hasRole } = useShared();
const manage = hasRole('super-admin') || can('metier.coaching.manage');
const today = new Date().toISOString().slice(0, 10);

const bilan = useForm({ objectives: props.program.objectives ?? '', status: props.program.status, summary: props.program.summary ?? '', milestones: props.program.milestones.map((m) => ({ ...m })) });
const sess = useForm({ held_on: today, duration_min: 60, shared_summary: '', coach_notes: '', action_plan: [] as Action[] });
const part = useForm({ name: '', email: '' });
const edits = ref<Record<string, Sess>>(Object.fromEntries(props.sessions.map((s) => [s.ulid, JSON.parse(JSON.stringify(s))])));
const saveSession = (s: Sess) => router.put(route('admin.metier.coaching.sessions.update', s.ulid), { shared_summary: s.shared_summary, coach_notes: props.is_coach ? s.coach_notes : undefined, action_plan: s.action_plan } as any, { preserveScroll: true });
</script>

<template>
    <AppLayout space="admin" :title="program.title" active="metier">
        <div class="flex flex-col gap-6">
            <p class="muted">{{ program.kind_label }} · Coach : {{ program.coach ?? '—' }} · Coachée : {{ program.coachee_name ?? '—' }} · {{ sessions.length }} / {{ program.planned_sessions }} séances</p>
            <p class="help flex items-center gap-1"><Lock class="size-3.5" aria-hidden="true" /> Confidentialité : les notes du coach ne sont visibles que de leur auteur ; celles de la coachée que d’elle-même.</p>

            <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-b">
                <h2 id="h-b" class="h2">Objectifs et bilan</h2>
                <form class="grid gap-3" @submit.prevent="manage && bilan.put(route('admin.metier.coaching.update', program.ulid), { preserveScroll: true })">
                    <div class="field"><label for="b-o">Objectifs</label><textarea id="b-o" v-model="bilan.objectives" class="textarea" rows="2" :readonly="!manage" /></div>
                    <div class="field"><label for="b-s">Bilan</label><textarea id="b-s" v-model="bilan.summary" class="textarea" rows="3" :readonly="!manage" /></div>
                    <div class="field w-48"><label for="b-t">Statut</label><select id="b-t" v-model="bilan.status" class="select" :disabled="!manage"><option value="active">En cours</option><option value="completed">Terminé</option></select></div>
                    <template v-if="program.kind === 'leadership'">
                        <h3 class="font-bold">Jalons du programme</h3>
                        <div v-for="(m, i) in bilan.milestones" :key="i" class="flex flex-wrap items-center gap-2">
                            <label :for="`m-${i}`" class="sr-only">Jalon {{ i + 1 }}</label><input :id="`m-${i}`" v-model="m.label" class="input min-w-56 flex-1" required :readonly="!manage" />
                            <input v-model="m.due" type="date" class="input w-40" aria-label="Échéance" :readonly="!manage" /><label class="check text-xs"><input v-model="m.done" type="checkbox" :disabled="!manage" /> Atteint</label>
                            <button v-if="manage" type="button" class="btn btn-ghost btn-sm" aria-label="Supprimer le jalon" @click="bilan.milestones.splice(i, 1)"><Trash2 class="size-3.5" aria-hidden="true" /></button></div>
                        <div v-if="manage"><button type="button" class="btn btn-ghost btn-sm" @click="bilan.milestones.push({ label: '', due: null, done: false })"><Plus class="size-3.5" aria-hidden="true" /> Ajouter un jalon</button></div>
                    </template>
                    <div v-if="manage"><button class="btn btn-navy btn-sm" :disabled="bilan.processing">Enregistrer</button></div>
                </form>
            </section>

            <section v-if="program.kind === 'leadership'" class="card p-5" aria-labelledby="h-p"><h2 id="h-p" class="h2 mb-3">Cohorte de participantes ({{ participants.length }})</h2>
                <ul class="m-0 list-none p-0"><li v-for="p in participants" :key="p.id" class="flex items-center justify-between border-b border-line py-1.5"><span>{{ p.name }} <span class="muted text-xs">{{ p.email }}</span></span>
                    <button v-if="manage" class="btn btn-ghost btn-sm" :aria-label="`Retirer ${p.name}`" @click="router.delete(route('admin.metier.coaching.participants.destroy', [program.ulid, p.id]), { preserveScroll: true })"><Trash2 class="size-3.5" aria-hidden="true" /></button></li></ul>
                <form v-if="manage" class="mt-3 grid items-end gap-3 md:grid-cols-3" @submit.prevent="part.post(route('admin.metier.coaching.participants.store', program.ulid), { preserveScroll: true, onSuccess: () => part.reset() })">
                    <div class="field"><label for="p-n">Nom</label><input id="p-n" v-model="part.name" class="input" required /></div><div class="field"><label for="p-e">E-mail</label><input id="p-e" v-model="part.email" type="email" class="input" /></div><div><button class="btn btn-navy btn-sm">Ajouter</button></div>
                </form>
            </section>

            <section class="flex flex-col gap-4" aria-labelledby="h-se"><h2 id="h-se" class="h2">Séances</h2>
                <article v-for="s in sessions" :key="s.ulid" class="card flex flex-col gap-3 p-5">
                    <h3 class="font-bold">{{ s.held_on }} · {{ s.duration_min }} min</h3>
                    <div class="field"><label :for="`ss-${s.ulid}`">Résumé partagé</label><textarea :id="`ss-${s.ulid}`" v-model="edits[s.ulid].shared_summary" class="textarea" rows="2" :readonly="!manage" /></div>
                    <div v-if="is_coach" class="field"><label :for="`cn-${s.ulid}`"><Lock class="inline size-3" aria-hidden="true" /> Mes notes privées de coach</label><textarea :id="`cn-${s.ulid}`" v-model="edits[s.ulid].coach_notes" class="textarea" rows="3" /></div>
                    <p v-else class="help"><Lock class="inline size-3" aria-hidden="true" /> Notes privées du coach non visibles pour vous.</p>
                    <div><b class="text-sm">Plan d’action</b>
                        <div v-for="(a, i) in edits[s.ulid].action_plan" :key="i" class="mt-1 flex flex-wrap items-center gap-2"><input v-model="a.label" class="input min-w-56 flex-1" :aria-label="`Action ${i + 1}`" :readonly="!manage" /><input v-model="a.due" type="date" class="input w-40" aria-label="Échéance" :readonly="!manage" /><label class="check text-xs"><input v-model="a.done" type="checkbox" :disabled="!manage" /> Fait</label>
                            <button v-if="manage" type="button" class="btn btn-ghost btn-sm" aria-label="Supprimer l’action" @click="edits[s.ulid].action_plan.splice(i, 1)"><Trash2 class="size-3.5" aria-hidden="true" /></button></div>
                        <button v-if="manage" type="button" class="btn btn-ghost btn-sm mt-2" @click="edits[s.ulid].action_plan.push({ label: '', due: null, done: false })"><Plus class="size-3.5" aria-hidden="true" /> Action</button></div>
                    <div v-if="manage"><button class="btn btn-navy btn-sm" @click="saveSession(edits[s.ulid])">Enregistrer la séance</button></div>
                </article>
                <form v-if="manage" class="card grid gap-3 p-5 md:grid-cols-3" @submit.prevent="sess.post(route('admin.metier.coaching.sessions.store', program.ulid), { preserveScroll: true, onSuccess: () => sess.reset() })">
                    <h3 class="font-bold md:col-span-3">Nouvelle séance</h3>
                    <div class="field"><label for="n-d">Date</label><input id="n-d" v-model="sess.held_on" type="date" class="input" required /></div>
                    <div class="field"><label for="n-m">Durée (min)</label><input id="n-m" v-model.number="sess.duration_min" type="number" min="15" class="input" required /></div>
                    <div class="field md:col-span-3"><label for="n-r">Résumé partagé</label><textarea id="n-r" v-model="sess.shared_summary" class="textarea" rows="2" /></div>
                    <div v-if="is_coach" class="field md:col-span-3"><label for="n-c">Notes privées du coach</label><textarea id="n-c" v-model="sess.coach_notes" class="textarea" rows="3" /></div>
                    <div><button class="btn btn-gold btn-sm" :disabled="sess.processing">Ajouter la séance</button></div>
                </form>
            </section>
        </div>
    </AppLayout>
</template>
