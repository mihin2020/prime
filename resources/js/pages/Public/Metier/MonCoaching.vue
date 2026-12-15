<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Lock, Plus } from 'lucide-vue-next';
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';

/** Espace de la coachée : séances, plan d'action et notes privées (invisibles du coach). */
interface Action { label: string; due: string | null; done: boolean }
interface Sess { ulid: string; held_on: string; duration_min: number; shared_summary: string | null; coachee_notes: string | null; action_plan: Action[] }
const props = defineProps<{ programs: { ulid: string; title: string; kind_label: string; coach: string | null; objectives: string | null; summary: string | null; milestones: Action[]; writable: boolean; sessions: Sess[] }[] }>();
const edits = ref<Record<string, Sess>>(Object.fromEntries(props.programs.flatMap((p) => p.sessions.map((s) => [s.ulid, JSON.parse(JSON.stringify(s))]))));
const save = (s: Sess) => router.put(route('metier.coachee.update', s.ulid), { coachee_notes: s.coachee_notes, action_plan: s.action_plan } as any, { preserveScroll: true });
</script>

<template>
    <AppLayout space="apprenant" title="Mon coaching" active="">
        <div class="flex flex-col gap-6">
            <p v-if="!programs.length" class="card p-5 muted">Aucun parcours de coaching ne vous est rattaché.</p>
            <section v-for="p in programs" :key="p.ulid" class="flex flex-col gap-4" :aria-label="p.title">
                <div class="card p-5"><h2 class="h2">{{ p.title }}</h2><p class="muted">{{ p.kind_label }} · Coach : {{ p.coach ?? '—' }}</p><p v-if="p.objectives" class="mt-2 whitespace-pre-line">{{ p.objectives }}</p>
                    <ul v-if="p.milestones.length" class="mt-2 pl-5"><li v-for="m in p.milestones" :key="m.label">{{ m.done ? '✔ ' : '' }}{{ m.label }} <span class="muted text-xs">{{ m.due }}</span></li></ul><p v-if="p.summary" class="mt-2"><b>Bilan :</b> {{ p.summary }}</p></div>
                <article v-for="s in p.sessions" :key="s.ulid" class="card flex flex-col gap-3 p-5"><h3 class="font-bold">{{ s.held_on }} · {{ s.duration_min }} min</h3><p v-if="s.shared_summary">{{ s.shared_summary }}</p>
                    <div><b class="text-sm">Plan d’action</b><div v-for="(a, i) in edits[s.ulid].action_plan" :key="i" class="mt-1 flex flex-wrap items-center gap-2"><span class="flex-1">{{ a.label }} <span class="muted text-xs">{{ a.due }}</span></span><label class="check text-xs"><input v-model="a.done" type="checkbox" :disabled="!p.writable" /> Fait</label></div></div>
                    <div v-if="p.writable" class="field"><label :for="`n-${s.ulid}`"><Lock class="inline size-3" aria-hidden="true" /> Mes notes privées (le coach ne les voit pas)</label><textarea :id="`n-${s.ulid}`" v-model="edits[s.ulid].coachee_notes" class="textarea" rows="3" /></div>
                    <div v-if="p.writable"><button class="btn btn-navy btn-sm" @click="save(edits[s.ulid])">Enregistrer</button></div></article>
            </section>
        </div>
    </AppLayout>
</template>
