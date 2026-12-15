<script setup lang="ts">
import CopyLink from '@/components/metier/CopyLink.vue';
import RadarChart from '@/components/metier/RadarChart.vue';
import { fmt } from '@/components/metier/util';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { FileDown, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

/** Diagnostic 360° : évaluateurs et liens signés anonymes, scores, radar, écarts, recommandations, rapport PDF. */
interface Dim { key: string; label: string; weight: number; all: number | null; internal: number | null; external: number | null; gap: number | null }
const props = defineProps<{
    diagnostic: { ulid: string; title: string; client_name: string | null; status: string; status_label: string; status_tone: string; completed_at: string | null };
    evaluators: { ulid: string; name: string; email: string | null; kind: string; responded: boolean; link: string | null }[];
    result: { dimensions: Dim[]; global: number | null; counts: { internal: number; external: number } };
    open_answers: { question: string; answers: string[] }[];
    recommendations: string[];
}>();
const { can, hasRole } = useShared();
const manage = hasRole('super-admin') || can('metier.diagnostic.manage');
const ev = useForm({ name: '', email: '', kind: 'external' });
const recs = ref(props.recommendations.join('\n'));
const done = props.diagnostic.status === 'completed';
const addEv = () => ev.post(route('admin.metier.diagnostics.evaluators.store', props.diagnostic.ulid), { onSuccess: () => ev.reset('name', 'email') });
const complete = () => router.post(route('admin.metier.diagnostics.complete', props.diagnostic.ulid), { recommendations: recs.value.split('\n').map((l) => l.trim()).filter(Boolean) });
</script>

<template>
    <AppLayout space="admin" :title="diagnostic.title" active="metier">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center gap-3">
                <span class="chip" :class="diagnostic.status_tone">{{ diagnostic.status_label }}</span>
                <span class="muted">{{ diagnostic.client_name }} · {{ result.counts.internal }} évaluation(s) interne(s), {{ result.counts.external }} externe(s)</span>
                <a :href="route('admin.metier.diagnostics.pdf', diagnostic.ulid)" class="btn btn-ghost btn-sm ml-auto" target="_blank" rel="noopener"><FileDown class="size-3.5" aria-hidden="true" /> Rapport PDF</a>
            </div>

            <section class="card p-5" aria-labelledby="h-ev">
                <h2 id="h-ev" class="h2 mb-3">Évaluateurs</h2>
                <p class="help mb-3">Chaque lien est signé, à usage unique et anonyme : la réponse n’est reliée à aucun nom.</p>
                <ul class="m-0 flex list-none flex-col gap-3 p-0">
                    <li v-for="e in evaluators" :key="e.ulid" class="flex flex-col gap-1 border-b border-line pb-3">
                        <div class="flex items-center justify-between gap-2"><span><b>{{ e.name }}</b> <span class="chip" :class="e.kind === 'internal' ? 'c-info' : 'c-gold'">{{ e.kind === 'internal' ? 'Interne' : 'Externe' }}</span> <span v-if="e.responded" class="chip c-ok">A répondu</span></span>
                            <button v-if="manage && !e.responded" class="btn btn-ghost btn-sm" :aria-label="`Retirer ${e.name}`" @click="router.delete(route('admin.metier.diagnostics.evaluators.destroy', e.ulid))"><Trash2 class="size-3.5" aria-hidden="true" /></button></div>
                        <CopyLink v-if="e.link" :href="e.link" :label="`le lien de ${e.name}`" />
                    </li>
                </ul>
                <form v-if="manage && !done" class="mt-4 grid items-end gap-3 md:grid-cols-4" @submit.prevent="addEv">
                    <div class="field"><label for="e-n">Nom</label><input id="e-n" v-model="ev.name" class="input" required /></div>
                    <div class="field"><label for="e-m">E-mail (facultatif)</label><input id="e-m" v-model="ev.email" type="email" class="input" /></div>
                    <div class="field"><label for="e-k">Point de vue</label><select id="e-k" v-model="ev.kind" class="select"><option value="internal">Interne</option><option value="external">Externe</option></select></div>
                    <div><button class="btn btn-navy btn-sm" :disabled="ev.processing">Ajouter</button></div>
                </form>
            </section>

            <section class="card grid gap-6 p-5 lg:grid-cols-2" aria-labelledby="h-r">
                <div><h2 id="h-r" class="h2 mb-2">Restitution</h2>
                    <p>Score global pondéré : <b class="text-2xl">{{ fmt(result.global) }}</b> / 5</p>
                    <div class="overflow-x-auto"><table class="tbl mt-3 min-w-[420px] bg-white"><thead><tr><th scope="col">Dimension</th><th scope="col">Global</th><th scope="col">Interne</th><th scope="col">Externe</th><th scope="col">Écart</th></tr></thead><tbody>
                        <tr v-for="d in result.dimensions" :key="d.key"><td>{{ d.label }} <span class="muted text-xs">(poids {{ d.weight }})</span></td><td>{{ fmt(d.all) }}</td><td>{{ fmt(d.internal) }}</td><td>{{ fmt(d.external) }}</td><td :class="d.gap !== null && Math.abs(d.gap) >= 1 ? 'font-bold text-err' : ''">{{ fmt(d.gap) }}</td></tr></tbody></table></div>
                </div>
                <RadarChart v-if="result.dimensions.length >= 3" :dimensions="result.dimensions" />
            </section>

            <section v-if="open_answers.length" class="card p-5" aria-labelledby="h-oq"><h2 id="h-oq" class="h2 mb-3">Réponses ouvertes (anonymes)</h2>
                <div v-for="o in open_answers" :key="o.question" class="mb-3"><b>{{ o.question }}</b><ul class="mt-1"><li v-for="(a, i) in o.answers" :key="i">{{ a }}</li><li v-if="!o.answers.length" class="muted">Aucune réponse.</li></ul></div>
            </section>

            <section class="card p-5" aria-labelledby="h-rec"><h2 id="h-rec" class="h2 mb-2">Recommandations</h2>
                <label for="rec" class="sr-only">Recommandations (une par ligne)</label>
                <textarea id="rec" v-model="recs" class="textarea" rows="6" :readonly="!manage || done" />
                <p class="help mt-1">Générées automatiquement (dimensions sous 3/5, écarts d’au moins 1 point) ; modifiables avant de finaliser.</p>
                <button v-if="manage && !done" class="btn btn-gold mt-3" @click="complete">Finaliser le diagnostic</button>
            </section>
        </div>
    </AppLayout>
</template>
