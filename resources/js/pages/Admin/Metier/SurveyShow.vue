<script setup lang="ts">
import CopyLink from '@/components/metier/CopyLink.vue';
import { fmt } from '@/components/metier/util';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { FileDown, Pencil } from 'lucide-vue-next';

/** Enquête : statut, liens à usage unique, résultats agrégés, comparaison avant/après, export CSV. */
interface Q { key: string; label: string; type: string; answered: number; average?: number | null; distribution?: Record<string, number>; texts?: string[] }
const props = defineProps<{
    survey: { ulid: string; title: string; anonymous: boolean; status: string; status_label: string; status_tone: string };
    results: { count: number; questions: Q[] };
    comparison: { label: string; before: number | null; after: number | null; delta: number | null }[];
    invitations: { ulid: string; label: string | null; used: boolean; link: string | null }[];
}>();
const { can, hasRole } = useShared();
const manage = hasRole('super-admin') || can('metier.survey.manage');
const form = useForm({ count: 5, label: '' });
const setStatus = (status: string) => router.put(route('admin.metier.surveys.status', props.survey.ulid), { status }, { preserveScroll: true });
const max = (q: Q) => Math.max(1, ...Object.values(q.distribution ?? {}));
</script>

<template>
    <AppLayout space="admin" :title="survey.title" active="metier">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center gap-3"><span class="chip" :class="survey.status_tone">{{ survey.status_label }}</span><span class="muted">{{ survey.anonymous ? 'Anonyme' : 'Nominative' }} · {{ results.count }} réponse(s)</span>
                <div class="ml-auto flex flex-wrap gap-2">
                    <template v-if="manage"><button v-if="survey.status !== 'open'" class="btn btn-navy btn-sm" @click="setStatus('open')">Ouvrir la collecte</button><button v-if="survey.status === 'open'" class="btn btn-ghost btn-sm" @click="setStatus('closed')">Clôturer</button>
                        <Link :href="route('admin.metier.surveys.edit', survey.ulid)" class="btn btn-ghost btn-sm"><Pencil class="size-3.5" aria-hidden="true" /> Modifier</Link></template>
                    <a :href="route('admin.metier.surveys.export', survey.ulid)" class="btn btn-ghost btn-sm"><FileDown class="size-3.5" aria-hidden="true" /> Export CSV</a></div></div>

            <section class="card flex flex-col gap-4 p-5" aria-labelledby="h-r"><h2 id="h-r" class="h2">Résultats</h2>
                <article v-for="q in results.questions" :key="q.key"><h3 class="font-bold">{{ q.label }} <span class="muted text-xs">({{ q.answered }} réponses)</span></h3>
                    <template v-if="q.type === 'text'"><ul class="m-0 pl-5 text-sm"><li v-for="(t, i) in q.texts" :key="i">{{ t }}</li><li v-if="!q.texts?.length" class="muted">Aucun texte.</li></ul></template>
                    <template v-else><p v-if="q.type === 'rating'" class="text-sm">Moyenne : <b>{{ fmt(q.average) }}</b> / 5</p>
                        <div v-for="(n, label) in q.distribution" :key="label" class="flex items-center gap-2 text-sm"><span class="w-28 shrink-0">{{ label }}</span><div class="bar flex-1"><i :style="{ width: (n / max(q)) * 100 + '%' }" /></div><span class="w-6 text-right">{{ n }}</span></div></template></article>
            </section>

            <section v-if="comparison.length" class="card p-5" aria-labelledby="h-c"><h2 id="h-c" class="h2 mb-3">Comparaison avant / après</h2>
                <table class="tbl bg-white"><thead><tr><th scope="col">Question</th><th scope="col">Avant</th><th scope="col">Après</th><th scope="col">Évolution</th></tr></thead><tbody>
                    <tr v-for="c in comparison" :key="c.label"><td>{{ c.label }}</td><td>{{ fmt(c.before) }}</td><td>{{ fmt(c.after) }}</td><td :class="(c.delta ?? 0) > 0 ? 'font-bold text-ok' : (c.delta ?? 0) < 0 ? 'font-bold text-err' : ''">{{ c.delta === null ? '—' : (c.delta > 0 ? '+' : '') + fmt(c.delta) }}</td></tr></tbody></table></section>

            <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-l"><h2 id="h-l" class="h2">Liens de collecte (un envoi par lien)</h2>
                <form v-if="manage" class="grid items-end gap-3 md:grid-cols-3" @submit.prevent="form.post(route('admin.metier.surveys.invite', survey.ulid), { preserveScroll: true })">
                    <div class="field"><label for="l-c">Nombre de liens</label><input id="l-c" v-model.number="form.count" type="number" min="1" max="200" class="input" required /></div>
                    <div class="field"><label for="l-l">Libellé (facultatif)</label><input id="l-l" v-model="form.label" class="input" /></div><div><button class="btn btn-navy btn-sm" :disabled="form.processing">Générer</button></div></form>
                <ul class="m-0 flex list-none flex-col gap-2 p-0"><li v-for="i in invitations" :key="i.ulid" class="flex flex-wrap items-center gap-2"><span class="w-32 shrink-0 text-sm">{{ i.label ?? 'Lien' }}</span><span v-if="i.used" class="chip c-ok">Utilisé</span><div v-else class="min-w-0 flex-1"><CopyLink :href="i.link!" :label="i.label ?? 'le lien'" /></div></li></ul>
            </section>
        </div>
    </AppLayout>
</template>
