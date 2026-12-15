<script setup lang="ts">
import Pager from '@/components/ui/Pager.vue';
import { usePager } from '@/composables/usePager';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, PlugZap, RefreshCw, Video } from 'lucide-vue-next';
import { reactive } from 'vue';

/** Classes en direct : état par cohorte, rapprochement des présences, configuration, journal (LIVE-01 à LIVE-07). */
interface CohortRow { ulid: string; name: string; programme: string; sessions: number; meetings: number; attendances: number; recordings: number }
interface PendingRow { id: number; name: string | null; email: string | null; minutes: number; cohort: string; cohort_name: string; session: string }
interface Candidate { ulid: string; name: string; email: string }
interface EventRow { id: number; provider: string; type: string; meeting_id: string | null; status: string; error: string | null; at: string | null }
interface Settings {
    driver: string; zoom_account_id: string | null; zoom_client_id: string | null; zoom_client_secret_mask: string | null;
    zoom_webhook_secret_mask: string | null; google_client_id: string | null; google_client_secret_mask: string | null; google_refresh_token_mask: string | null; presence_threshold: number; auto_create: boolean; webhook_url: string;
}

const props = defineProps<{
    tab: string;
    activeProvider: { key: string; label: string };
    cohorts: CohortRow[];
    pending: PendingRow[];
    candidates: Record<string, Candidate[]>;
    events: EventRow[];
    settings: Settings;
}>();

const tabs = [
    { key: 'cohortes', label: 'Cohortes' },
    { key: 'rapprochement', label: `Non rapprochés (${props.pending.length})` },
    { key: 'configuration', label: 'Configuration' },
    { key: 'journal', label: 'Journal' },
];

const form = useForm({
    driver: props.settings.driver,
    zoom_account_id: props.settings.zoom_account_id ?? '',
    zoom_client_id: props.settings.zoom_client_id ?? '',
    zoom_client_secret: '',
    zoom_webhook_secret: '',
    google_client_id: props.settings.google_client_id ?? '',
    google_client_secret: '',
    google_refresh_token: '',
    presence_threshold: props.settings.presence_threshold,
    auto_create: props.settings.auto_create,
});
const choice = reactive<Record<number, string>>({});

const post = (name: string, arg: string) => router.post(route(name, arg), {}, { preserveScroll: true });
const resolve = (id: number, user: string | null) => router.put(route('admin.live.resolve', id), { user }, { preserveScroll: true });
const when = (iso: string | null) => (iso ? new Date(iso).toLocaleString('fr-FR', { dateStyle: 'short', timeStyle: 'short' }) : '');
const tone = (s: string) => ({ processed: 'c-ok', failed: 'c-err', ignored: 'c-mute', received: 'c-warn' })[s] ?? 'c-mute';
const pager = usePager(() => props.cohorts);
</script>

<template>
    <AppLayout space="admin" title="Classes en direct" active="live">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="tabs" aria-label="Sections">
                    <Link v-for="t in tabs" :key="t.key" :href="route('admin.live.index', { onglet: t.key })" :class="{ on: tab === t.key }" :aria-current="tab === t.key ? 'page' : undefined" preserve-scroll>{{ t.label }}</Link>
                </nav>
                <span class="chip c-info"><Video class="size-3.5" aria-hidden="true" /> Pilote actif : {{ activeProvider.label }}</span>
            </div>

            <div v-if="tab === 'cohortes'" class="overflow-x-auto">
                <table class="tbl min-w-[820px] bg-white">
                    <thead><tr><th scope="col">Cohorte</th><th scope="col">Réunions créées</th><th scope="col">Présences relevées</th><th scope="col">Enregistrements</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-if="!cohorts.length"><td colspan="5" class="text-center muted">Aucune cohorte.</td></tr>
                        <tr v-for="c in pager.rows.value" :key="c.ulid">
                            <td><b>{{ c.programme }}</b><br /><span class="text-xs muted">{{ c.name }}</span></td>
                            <td>{{ c.meetings }} / {{ c.sessions }}</td>
                            <td>{{ c.attendances }}</td>
                            <td>{{ c.recordings }} / {{ c.sessions }}</td>
                            <td class="flex flex-wrap justify-end gap-2">
                                <button type="button" class="btn btn-navy btn-sm" @click="post('admin.live.meetings', c.ulid)"><Video class="size-3.5" aria-hidden="true" /> Créer les réunions</button>
                                <button type="button" class="btn btn-ghost btn-sm" @click="post('admin.live.recordings', c.ulid)"><RefreshCw class="size-3.5" aria-hidden="true" /> Enregistrements</button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <Pager :page="pager.page.value" :pages="pager.pages.value" :total="pager.total.value" label="cohortes" @go="pager.go" />
            </div>

            <div v-else-if="tab === 'rapprochement'" class="card flex flex-col gap-3 p-5">
                <p class="help">Participants de la visioconférence qu’aucun inscrit actif ne correspond (adresse e-mail ou nom). Rapprochez-les à la main ou ignorez-les (invités, formateur).</p>
                <p v-if="!pending.length" class="muted">Aucun participant en attente.</p>
                <div v-for="p in pending" :key="p.id" class="flex flex-wrap items-center gap-3 border-t border-line pt-3">
                    <div class="min-w-48 flex-1"><b>{{ p.name || 'Sans nom' }}</b><br /><span class="text-xs muted">{{ p.email || 'sans e-mail' }} · {{ p.minutes }} min · {{ p.cohort_name }} · {{ p.session }}</span></div>
                    <label :for="`u-${p.id}`" class="sr-only">Inscrit correspondant</label>
                    <select :id="`u-${p.id}`" v-model="choice[p.id]" class="select min-h-9 w-64 text-[12px]">
                        <option value="">Choisir un inscrit…</option>
                        <option v-for="u in candidates[p.cohort] ?? []" :key="u.ulid" :value="u.ulid">{{ u.name }} ({{ u.email }})</option>
                    </select>
                    <button type="button" class="btn btn-navy btn-sm" :disabled="!choice[p.id]" @click="resolve(p.id, choice[p.id])"><CheckCircle2 class="size-3.5" aria-hidden="true" /> Rapprocher</button>
                    <button type="button" class="btn btn-ghost btn-sm" @click="resolve(p.id, null)">Ignorer</button>
                </div>
            </div>

            <form v-else-if="tab === 'configuration'" class="card grid gap-4 p-5 md:grid-cols-2" @submit.prevent="form.put(route('admin.live.settings'), { preserveScroll: true, onSuccess: () => form.reset('zoom_client_secret', 'zoom_webhook_secret', 'google_client_secret', 'google_refresh_token') })">
                <div class="field">
                    <label for="driver">Pilote de visioconférence</label>
                    <select id="driver" v-model="form.driver" class="select"><option value="simulated">Simulateur (démonstration)</option><option value="zoom">Zoom</option><option value="google_meet">Google Meet</option></select>
                    <p class="help">Tant que le pilote choisi n’est pas configuré, le simulateur reste utilisé.</p>
                </div>
                <div class="field">
                    <label for="thr">Seuil de présence (% de la durée)</label>
                    <input id="thr" v-model.number="form.presence_threshold" type="number" min="1" max="100" class="input" />
                    <p v-if="form.errors.presence_threshold" class="err-t">{{ form.errors.presence_threshold }}</p>
                </div>
                <div class="field"><label for="acc">Zoom : identifiant de compte</label><input id="acc" v-model="form.zoom_account_id" class="input" autocomplete="off" /></div>
                <div class="field"><label for="cid">Zoom : identifiant client</label><input id="cid" v-model="form.zoom_client_id" class="input" autocomplete="off" /></div>
                <div class="field">
                    <label for="sec">Zoom : secret client</label>
                    <input id="sec" v-model="form.zoom_client_secret" type="password" class="input" autocomplete="new-password" :placeholder="settings.zoom_client_secret_mask ?? ''" />
                    <p class="help">Laissez vide pour conserver la valeur actuelle.</p>
                </div>
                <div class="field">
                    <label for="whs">Zoom : jeton secret du webhook</label>
                    <input id="whs" v-model="form.zoom_webhook_secret" type="password" class="input" autocomplete="new-password" :placeholder="settings.zoom_webhook_secret_mask ?? ''" />
                    <p class="help">URL à déclarer chez Zoom : <code>{{ settings.webhook_url }}</code></p>
                </div>
                <p class="help md:col-span-2"><b>Google Meet</b> : la réunion est créée dans l’agenda Google du compte organisateur. La présence et les enregistrements demandent un compte Google Workspace, les portées « calendar.events » et « meetings.space.readonly » et un jeton d’actualisation OAuth. Google ne donne pas l’e-mail des participants : le rapprochement se fait par nom, puis à la main.</p>
                <div class="field"><label for="gcid">Google : identifiant client OAuth</label><input id="gcid" v-model="form.google_client_id" class="input" autocomplete="off" /></div>
                <div class="field">
                    <label for="gsec">Google : secret client OAuth</label>
                    <input id="gsec" v-model="form.google_client_secret" type="password" class="input" autocomplete="new-password" :placeholder="settings.google_client_secret_mask ?? ''" />
                    <p class="help">Laissez vide pour conserver la valeur actuelle.</p>
                </div>
                <div class="field md:col-span-2">
                    <label for="grt">Google : jeton d’actualisation</label>
                    <input id="grt" v-model="form.google_refresh_token" type="password" class="input" autocomplete="new-password" :placeholder="settings.google_refresh_token_mask ?? ''" />
                    <p class="help">Laissez vide pour conserver la valeur actuelle.</p>
                </div>
                <label class="check md:col-span-2"><input v-model="form.auto_create" type="checkbox" /> Créer automatiquement la réunion à la génération des séances</label>
                <p v-if="($page.props.errors as Record<string, string>).test" class="err-t md:col-span-2" role="alert">{{ ($page.props.errors as Record<string, string>).test }}</p>
                <div class="flex flex-wrap gap-2 md:col-span-2">
                    <button type="submit" class="btn btn-gold btn-sm" :disabled="form.processing">Enregistrer</button>
                    <button type="button" class="btn btn-ghost btn-sm" @click="router.post(route('admin.live.test'), {}, { preserveScroll: true })"><PlugZap class="size-3.5" aria-hidden="true" /> Tester la connexion</button>
                </div>
            </form>

            <div v-else class="overflow-x-auto">
                <table class="tbl min-w-[720px] bg-white">
                    <thead><tr><th scope="col">Date</th><th scope="col">Événement</th><th scope="col">Réunion</th><th scope="col">Statut</th><th scope="col">Erreur</th></tr></thead>
                    <tbody>
                        <tr v-if="!events.length"><td colspan="5" class="text-center muted">Aucun événement reçu.</td></tr>
                        <tr v-for="e in events" :key="e.id">
                            <td>{{ when(e.at) }}</td><td>{{ e.type }}</td><td>{{ e.meeting_id }}</td>
                            <td><span class="chip" :class="tone(e.status)">{{ e.status }}</span></td><td class="text-xs">{{ e.error }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
