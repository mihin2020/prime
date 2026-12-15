<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed } from 'vue';

/** Services métier : diagnostic 360°, visite mystère, coaching, présentiel, chartes, enquêtes et impact (CDC §16.3 à §16.8). */
interface Row { ulid: string; [k: string]: any }
const props = defineProps<{
    tab: string; tabs: string[]; staff: { id: number; name: string }[];
    templates?: (Row & { id: number })[]; diagnostics?: Row[];
    grids?: (Row & { id: number })[]; visits?: Row[];
    programs?: Row[]; sessions?: Row[]; charters?: Row[]; surveys?: Row[]; indicators?: Row[];
}>();
const { can, hasRole } = useShared();
const ok = (p: string) => hasRole('super-admin') || can(p);
const labels: Record<string, string> = { diagnostic: 'Diagnostic 360°', mystere: 'Visite mystère', coaching: 'Coaching et leadership', presentiel: 'Présentiel', chartes: 'Chartes', enquetes: 'Enquêtes et impact' };
const today = new Date().toISOString().slice(0, 10);
const nowLocal = new Date(Date.now() + 7 * 864e5).toISOString().slice(0, 16);

const diag = useForm({ template_id: props.templates?.[0]?.id ?? '', title: '', client_name: '', organization_id: '' as number | '' });
const visit = useForm({ grid_id: props.grids?.[0]?.id ?? '', site_name: '', site_address: '', visit_date: today, evaluator_id: props.staff[0]?.id ?? '', organization_id: '' as number | '' });
const coach = useForm({ kind: 'individual', title: '', coachee_name: '', objectives: '', planned_sessions: 6, coach_user_id: props.staff[0]?.id ?? '' });
const onsite = useForm({ title: '', kind: 'training', location: '', starts_at: nowLocal, capacity: 20, facilitator: '', agenda: '' });
const indicator = useForm({ name: '', unit: '', baseline: '' as number | '', target: '' as number | '' });
const clean = <T extends Record<string, any>>(f: T) => f.transform((d: any) => Object.fromEntries(Object.entries(d).map(([k, v]) => [k, v === '' ? null : v])) as any);
const submit = (f: any, name: string) => clean(f).post(route(name));
const manageDiag = computed(() => ok('metier.diagnostic.manage'));
</script>

<template>
    <AppLayout space="admin" title="Services métier" active="metier">
        <div class="flex flex-col gap-6">
            <nav class="tabs" aria-label="Services">
                <Link v-for="t in tabs" :key="t" :href="route('admin.metier.index', { onglet: t })" :class="{ on: tab === t }" :aria-current="tab === t ? 'page' : undefined">{{ labels[t] }}</Link>
            </nav>

            <!-- Diagnostic 360° -->
            <template v-if="tab === 'diagnostic'">
                <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-tpl">
                    <div class="flex items-center justify-between"><h2 id="h-tpl" class="h2">Modèles par secteur</h2>
                        <Link v-if="manageDiag" :href="route('admin.metier.templates.create')" class="btn btn-gold btn-sm"><Plus class="size-3.5" aria-hidden="true" /> Nouveau modèle</Link></div>
                    <p v-if="!templates?.length" class="muted">Aucun modèle.</p>
                    <ul class="m-0 flex list-none flex-col gap-2 p-0"><li v-for="t in templates" :key="t.ulid" class="flex items-center justify-between gap-3 border-b border-line pb-2"><span><b>{{ t.name }}</b> <span class="muted text-xs">{{ t.sector }} · {{ t.dimensions }} dimensions</span></span>
                        <Link v-if="manageDiag" :href="route('admin.metier.templates.edit', t.ulid)" class="btn btn-ghost btn-sm">Modifier</Link></li></ul>
                </section>
                <section v-if="manageDiag && templates?.length" class="card p-5" aria-labelledby="h-nd">
                    <h2 id="h-nd" class="h2 mb-3">Nouveau diagnostic</h2>
                    <form class="grid gap-3 md:grid-cols-4" @submit.prevent="submit(diag, 'admin.metier.diagnostics.store')">
                        <div class="field"><label for="d-t">Modèle</label><select id="d-t" v-model="diag.template_id" class="select"><option v-for="t in templates" :key="t.id" :value="t.id">{{ t.name }}</option></select></div>
                        <div class="field"><label for="d-n">Intitulé</label><input id="d-n" v-model="diag.title" class="input" required /><p v-if="diag.errors.title" class="err-t">{{ diag.errors.title }}</p></div>
                        <div class="field"><label for="d-c">Client</label><input id="d-c" v-model="diag.client_name" class="input" /></div>
                        <div class="field"><label for="d-o">N° organisation (facultatif)</label><input id="d-o" v-model.number="diag.organization_id" type="number" min="1" class="input" /></div>
                        <div><button class="btn btn-navy btn-sm" :disabled="diag.processing">Créer</button></div>
                    </form>
                </section>
                <table class="tbl bg-white"><thead><tr><th scope="col">Diagnostic</th><th scope="col">Client</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Ouvrir</span></th></tr></thead><tbody>
                    <tr v-if="!diagnostics?.length"><td colspan="4" class="muted text-center">Aucun diagnostic.</td></tr>
                    <tr v-for="d in diagnostics" :key="d.ulid"><td><b>{{ d.title }}</b></td><td>{{ d.client_name }}</td><td><span class="chip" :class="d.status_tone">{{ d.status_label }}</span></td><td class="text-right"><Link :href="route('admin.metier.diagnostics.show', d.ulid)" class="btn btn-ghost btn-sm">Ouvrir</Link></td></tr></tbody></table>
            </template>

            <!-- Visite mystère -->
            <template v-else-if="tab === 'mystere'">
                <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-g">
                    <div class="flex items-center justify-between"><h2 id="h-g" class="h2">Grilles d’évaluation</h2>
                        <Link v-if="ok('metier.mystery.manage')" :href="route('admin.metier.grids.create')" class="btn btn-gold btn-sm"><Plus class="size-3.5" aria-hidden="true" /> Nouvelle grille</Link></div>
                    <ul class="m-0 flex list-none flex-col gap-2 p-0"><li v-for="g in grids" :key="g.ulid" class="flex items-center justify-between gap-3 border-b border-line pb-2"><span><b>{{ g.name }}</b> <span class="muted text-xs">{{ g.sections }} sections</span></span>
                        <Link v-if="ok('metier.mystery.manage')" :href="route('admin.metier.grids.edit', g.ulid)" class="btn btn-ghost btn-sm">Modifier</Link></li></ul>
                </section>
                <section v-if="ok('metier.mystery.manage') && grids?.length" class="card p-5" aria-labelledby="h-v">
                    <h2 id="h-v" class="h2 mb-3">Planifier une visite</h2>
                    <form class="grid gap-3 md:grid-cols-3" @submit.prevent="submit(visit, 'admin.metier.visits.store')">
                        <div class="field"><label for="v-g">Grille</label><select id="v-g" v-model="visit.grid_id" class="select"><option v-for="g in grids" :key="g.id" :value="g.id">{{ g.name }}</option></select></div>
                        <div class="field"><label for="v-s">Site visité</label><input id="v-s" v-model="visit.site_name" class="input" required /></div>
                        <div class="field"><label for="v-a">Adresse</label><input id="v-a" v-model="visit.site_address" class="input" /></div>
                        <div class="field"><label for="v-d">Date</label><input id="v-d" v-model="visit.visit_date" type="date" class="input" required /></div>
                        <div class="field"><label for="v-e">Évaluateur</label><select id="v-e" v-model="visit.evaluator_id" class="select"><option v-for="u in staff" :key="u.id" :value="u.id">{{ u.name }}</option></select></div>
                        <div class="field"><label for="v-o">N° organisation (facultatif)</label><input id="v-o" v-model.number="visit.organization_id" type="number" min="1" class="input" /></div>
                        <div><button class="btn btn-navy btn-sm" :disabled="visit.processing">Planifier</button></div>
                    </form>
                </section>
                <table class="tbl bg-white"><thead><tr><th scope="col">Site</th><th scope="col">Date</th><th scope="col">Évaluateur</th><th scope="col">Score</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Ouvrir</span></th></tr></thead><tbody>
                    <tr v-if="!visits?.length"><td colspan="6" class="muted text-center">Aucune visite.</td></tr>
                    <tr v-for="v in visits" :key="v.ulid"><td><b>{{ v.site_name }}</b></td><td>{{ v.visit_date }}</td><td>{{ v.evaluator }}</td><td>{{ v.score !== null ? v.score + ' %' : '—' }}</td><td><span class="chip" :class="v.status_tone">{{ v.status_label }}</span></td><td class="text-right"><Link :href="route('admin.metier.visits.show', v.ulid)" class="btn btn-ghost btn-sm">Ouvrir</Link></td></tr></tbody></table>
            </template>

            <!-- Coaching -->
            <template v-else-if="tab === 'coaching'">
                <section v-if="ok('metier.coaching.manage')" class="card p-5" aria-labelledby="h-c">
                    <h2 id="h-c" class="h2 mb-3">Nouveau parcours</h2>
                    <form class="grid gap-3 md:grid-cols-3" @submit.prevent="submit(coach, 'admin.metier.coaching.store')">
                        <div class="field"><label for="c-k">Type</label><select id="c-k" v-model="coach.kind" class="select"><option value="individual">Coaching individuel</option><option value="leadership">Programme Leadership</option></select></div>
                        <div class="field"><label for="c-t">Intitulé</label><input id="c-t" v-model="coach.title" class="input" required /></div>
                        <div class="field"><label for="c-n">Coachée</label><input id="c-n" v-model="coach.coachee_name" class="input" /></div>
                        <div class="field"><label for="c-u">Coach</label><select id="c-u" v-model="coach.coach_user_id" class="select"><option v-for="u in staff" :key="u.id" :value="u.id">{{ u.name }}</option></select></div>
                        <div class="field"><label for="c-s">Séances prévues</label><input id="c-s" v-model.number="coach.planned_sessions" type="number" min="1" max="60" class="input" required /></div>
                        <div class="field md:col-span-3"><label for="c-o">Objectifs</label><textarea id="c-o" v-model="coach.objectives" class="textarea" rows="2" /></div>
                        <div><button class="btn btn-navy btn-sm" :disabled="coach.processing">Créer</button></div>
                    </form>
                </section>
                <table class="tbl bg-white"><thead><tr><th scope="col">Parcours</th><th scope="col">Type</th><th scope="col">Séances</th><th scope="col"><span class="sr-only">Ouvrir</span></th></tr></thead><tbody>
                    <tr v-if="!programs?.length"><td colspan="4" class="muted text-center">Aucun parcours.</td></tr>
                    <tr v-for="p in programs" :key="p.ulid"><td><b>{{ p.title }}</b><br /><span class="muted text-xs">{{ p.coachee_name }}</span></td><td>{{ p.kind_label }}</td><td>{{ p.done }} / {{ p.planned }}</td><td class="text-right"><Link :href="route('admin.metier.coaching.show', p.ulid)" class="btn btn-ghost btn-sm">Ouvrir</Link></td></tr></tbody></table>
            </template>

            <!-- Présentiel -->
            <template v-else-if="tab === 'presentiel'">
                <section v-if="ok('metier.session.manage')" class="card p-5" aria-labelledby="h-o">
                    <h2 id="h-o" class="h2 mb-3">Nouvelle session</h2>
                    <form class="grid gap-3 md:grid-cols-3" @submit.prevent="submit(onsite, 'admin.metier.onsite.store')">
                        <div class="field"><label for="o-t">Intitulé</label><input id="o-t" v-model="onsite.title" class="input" required /></div>
                        <div class="field"><label for="o-k">Type</label><select id="o-k" v-model="onsite.kind" class="select"><option value="training">Formation</option><option value="team_building">Team building</option></select></div>
                        <div class="field"><label for="o-l">Lieu</label><input id="o-l" v-model="onsite.location" class="input" required /></div>
                        <div class="field"><label for="o-d">Début</label><input id="o-d" v-model="onsite.starts_at" type="datetime-local" class="input" required /></div>
                        <div class="field"><label for="o-c">Capacité</label><input id="o-c" v-model.number="onsite.capacity" type="number" min="1" class="input" required /></div>
                        <div class="field"><label for="o-f">Animateur</label><input id="o-f" v-model="onsite.facilitator" class="input" /></div>
                        <div class="field md:col-span-3"><label for="o-a">Ordre du jour</label><textarea id="o-a" v-model="onsite.agenda" class="textarea" rows="3" /></div>
                        <div><button class="btn btn-navy btn-sm" :disabled="onsite.processing">Créer</button></div>
                    </form>
                </section>
                <table class="tbl bg-white"><thead><tr><th scope="col">Session</th><th scope="col">Date</th><th scope="col">Lieu</th><th scope="col">Inscrits</th><th scope="col"><span class="sr-only">Ouvrir</span></th></tr></thead><tbody>
                    <tr v-if="!sessions?.length"><td colspan="5" class="muted text-center">Aucune session.</td></tr>
                    <tr v-for="s in sessions" :key="s.ulid"><td><b>{{ s.title }}</b></td><td>{{ s.starts_at }}</td><td>{{ s.location }}</td><td>{{ s.count }} / {{ s.capacity }}</td><td class="text-right"><Link :href="route('admin.metier.onsite.show', s.ulid)" class="btn btn-ghost btn-sm">Ouvrir</Link></td></tr></tbody></table>
            </template>

            <!-- Chartes -->
            <template v-else-if="tab === 'chartes'">
                <div class="flex justify-end"><Link v-if="ok('metier.charter.manage')" :href="route('admin.metier.charters.create')" class="btn btn-gold btn-sm"><Plus class="size-3.5" aria-hidden="true" /> Nouvelle charte</Link></div>
                <table class="tbl bg-white"><thead><tr><th scope="col">Charte</th><th scope="col">Secteur</th><th scope="col">Version</th><th scope="col">Diffusions</th><th scope="col"><span class="sr-only">Ouvrir</span></th></tr></thead><tbody>
                    <tr v-if="!charters?.length"><td colspan="5" class="muted text-center">Aucune charte.</td></tr>
                    <tr v-for="c in charters" :key="c.ulid"><td><b>{{ c.title }}</b></td><td>{{ c.sector }}</td><td>v{{ c.version }}</td><td>{{ c.distributions }}</td><td class="text-right"><Link :href="route('admin.metier.charters.show', c.ulid)" class="btn btn-ghost btn-sm">Ouvrir</Link></td></tr></tbody></table>
            </template>

            <!-- Enquêtes et impact -->
            <template v-else>
                <div class="flex justify-end"><Link v-if="ok('metier.survey.manage')" :href="route('admin.metier.surveys.create')" class="btn btn-gold btn-sm"><Plus class="size-3.5" aria-hidden="true" /> Nouvelle enquête</Link></div>
                <table class="tbl bg-white"><thead><tr><th scope="col">Enquête</th><th scope="col">Mode</th><th scope="col">Réponses</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Ouvrir</span></th></tr></thead><tbody>
                    <tr v-if="!surveys?.length"><td colspan="5" class="muted text-center">Aucune enquête.</td></tr>
                    <tr v-for="s in surveys" :key="s.ulid"><td><b>{{ s.title }}</b></td><td>{{ s.anonymous ? 'Anonyme' : 'Nominative' }}</td><td>{{ s.responses }}</td><td><span class="chip" :class="s.status_tone">{{ s.status_label }}</span></td><td class="text-right"><Link :href="route('admin.metier.surveys.show', s.ulid)" class="btn btn-ghost btn-sm">Ouvrir</Link></td></tr></tbody></table>
                <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-i">
                    <h2 id="h-i" class="h2">Indicateurs d’impact</h2>
                    <ul class="m-0 flex list-none flex-col gap-2 p-0"><li v-for="i in indicators" :key="i.ulid" class="flex items-center justify-between gap-3 border-b border-line pb-2"><span><b>{{ i.name }}</b> <span class="muted text-xs">départ {{ i.baseline }} {{ i.unit }} → cible {{ i.target }} {{ i.unit }}</span></span><Link :href="route('admin.metier.indicators.show', i.ulid)" class="btn btn-ghost btn-sm">Ouvrir</Link></li></ul>
                    <form v-if="ok('metier.survey.manage')" class="grid items-end gap-3 md:grid-cols-5" @submit.prevent="submit(indicator, 'admin.metier.indicators.store')">
                        <div class="field md:col-span-2"><label for="i-n">Nouvel indicateur</label><input id="i-n" v-model="indicator.name" class="input" required /></div>
                        <div class="field"><label for="i-u">Unité</label><input id="i-u" v-model="indicator.unit" class="input" /></div>
                        <div class="field"><label for="i-b">Départ</label><input id="i-b" v-model.number="indicator.baseline" type="number" step="any" class="input" required /></div>
                        <div class="field"><label for="i-c">Cible</label><input id="i-c" v-model.number="indicator.target" type="number" step="any" class="input" required /></div>
                        <div><button class="btn btn-navy btn-sm" :disabled="indicator.processing">Ajouter</button></div>
                    </form>
                </section>
            </template>
        </div>
    </AppLayout>
</template>
