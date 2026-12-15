<script setup lang="ts">
import { fmt } from '@/components/metier/util';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { FileDown, Smartphone, Trash2 } from 'lucide-vue-next';

/** Visite mystère : planification, scores, photos, comparaison entre visites (évolution), rapport PDF confidentiel. */
const props = defineProps<{
    visit: {
        ulid: string; site_name: string; site_address: string | null; visit_date: string; status: string; status_label: string; status_tone: string; evaluator: string | null;
        score_global: number | null; section_scores: { key: string; label: string; score: number | null }[]; general_comment: string | null;
        sections: { key: string; label: string; criteria: { key: string; label: string }[] }[]; answers: Record<string, { note: number | null; comment: string | null }>;
        photos: { ulid: string; criterion_key: string | null; url: string }[];
    };
    history: { ulid: string; date: string; score: number | null }[];
}>();
const { can, hasRole } = useShared();
const manage = hasRole('super-admin') || can('metier.mystery.manage');
const remove = () => window.confirm('Supprimer cette visite ?') && router.delete(route('admin.metier.visits.destroy', props.visit.ulid));
const evolution = (i: number) => (i > 0 && props.history[i].score !== null && props.history[i - 1].score !== null ? Math.round(((props.history[i].score as number) - (props.history[i - 1].score as number)) * 100) / 100 : null);
</script>

<template>
    <AppLayout space="admin" :title="`Visite — ${visit.site_name}`" active="metier">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center gap-3">
                <span class="chip" :class="visit.status_tone">{{ visit.status_label }}</span>
                <span class="muted">{{ visit.visit_date }} · {{ visit.site_address }} · Évaluateur : {{ visit.evaluator ?? '—' }} (confidentiel)</span>
                <div class="ml-auto flex gap-2">
                    <Link :href="route('metier.visits.field', visit.ulid)" class="btn btn-ghost btn-sm"><Smartphone class="size-3.5" aria-hidden="true" /> Saisie mobile</Link>
                    <a v-if="visit.status === 'submitted'" :href="route('admin.metier.visits.pdf', visit.ulid)" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><FileDown class="size-3.5" aria-hidden="true" /> Rapport PDF</a>
                    <button v-if="manage" class="btn btn-ghost btn-sm" aria-label="Supprimer la visite" @click="remove"><Trash2 class="size-3.5" aria-hidden="true" /></button>
                </div>
            </div>

            <section v-if="visit.status === 'submitted'" class="card p-5" aria-labelledby="h-s">
                <h2 id="h-s" class="h2 mb-2">Score global : {{ fmt(visit.score_global, 1) }} %</h2>
                <div v-for="s in visit.section_scores" :key="s.key" class="mb-3">
                    <div class="flex justify-between text-sm"><span>{{ s.label }}</span><b>{{ fmt(s.score, 1) }} %</b></div>
                    <div class="bar" role="img" :aria-label="`${s.label} ${fmt(s.score, 1)} %`"><i :style="{ width: (s.score ?? 0) + '%' }" /></div>
                </div>
            </section>
            <p v-else class="muted">La visite n’a pas encore été soumise par l’évaluateur.</p>

            <section v-if="visit.status === 'submitted'" class="card p-5" aria-labelledby="h-d"><h2 id="h-d" class="h2 mb-3">Détail par critère</h2>
                <div v-for="s in visit.sections" :key="s.key" class="mb-4"><h3 class="font-bold">{{ s.label }}</h3>
                    <ul class="m-0 list-none p-0"><li v-for="c in s.criteria" :key="c.key" class="flex flex-wrap items-baseline gap-2 border-b border-line py-1.5 text-sm"><span class="flex-1">{{ c.label }}</span><b>{{ visit.answers[c.key]?.note ?? '—' }} / 5</b><span v-if="visit.answers[c.key]?.comment" class="muted w-full">{{ visit.answers[c.key]?.comment }}</span>
                        <a v-for="p in visit.photos.filter((x) => x.criterion_key === c.key)" :key="p.ulid" :href="p.url" target="_blank" rel="noopener" class="text-navy underline">Photo</a></li></ul></div>
                <p v-if="visit.general_comment"><b>Commentaire général :</b> {{ visit.general_comment }}</p>
            </section>

            <section v-if="history.length > 1" class="card p-5" aria-labelledby="h-h"><h2 id="h-h" class="h2 mb-3">Évolution entre visites du même site</h2>
                <table class="tbl bg-white"><thead><tr><th scope="col">Date</th><th scope="col">Score</th><th scope="col">Évolution</th></tr></thead><tbody>
                    <tr v-for="(h, i) in history" :key="h.ulid" :class="h.ulid === visit.ulid ? 'font-bold' : ''"><td><Link :href="route('admin.metier.visits.show', h.ulid)" class="underline">{{ h.date }}</Link></td><td>{{ fmt(h.score, 1) }} %</td><td>{{ evolution(i) === null ? '—' : (evolution(i)! > 0 ? '+' : '') + fmt(evolution(i), 1) + ' pts' }}</td></tr></tbody></table>
            </section>
        </div>
    </AppLayout>
</template>
