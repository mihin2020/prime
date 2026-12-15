<script setup lang="ts">
import AttendanceSheet from '@/components/programmes/AttendanceSheet.vue';
import CohortSessionsTable from '@/components/programmes/CohortSessionsTable.vue';
import type { CohortDashboardData, EnrollmentRow, ManagedSession, Option } from '@/components/programmes/types';
import { formatDay, formatSessionDay } from '@/components/programmes/types';
import Pager from '@/components/ui/Pager.vue';
import { usePager } from '@/composables/usePager';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatTimeGmt } from '@/lib/format';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Award, CalendarPlus, Download, Plus, Save, Trash2, UserPlus, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/**
 * Création et gestion d'une cohorte (maquette AdminCohortes) : paramètres, créneaux,
 * séances, inscrits, feuille de présence, QR code d'inscription.
 */
const props = defineProps<{
    programme: { ulid: string; title: string; price: number | null };
    dashboard: CohortDashboardData | null;
    statuses: Option[];
    validations: Option[];
    plans: Option[];
    canManage: boolean;
}>();

const c = computed(() => props.dashboard?.cohort ?? null);

// Délivrance des certificats (module Certificats, si actif et autorisé).
const { can, modules } = useShared();
const canIssueCertificates = computed(
    () => modules.value?.certificats !== false && route().has('admin.certificates.evaluate-cohort') && can('certificates.certificate.manage'),
);
function issueCertificates() {
    if (!c.value) return;
    if (!confirm('Évaluer la présence et délivrer les certificats aux inscrits éligibles ?')) return;
    router.post(route('admin.certificates.evaluate-cohort', c.value.ulid), {}, { preserveScroll: true });
}
const initial = props.dashboard?.cohort;
const startTab = typeof window !== 'undefined' && new URLSearchParams(window.location.search).get('seance') ? 'attendance' : props.dashboard ? 'sessions' : 'settings';
const tab = ref<'settings' | 'sessions' | 'enrollments' | 'attendance'>(startTab);

const DAYS = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];

const form = useForm({
    name: initial?.name ?? '',
    starts_on: initial?.starts_on ?? '',
    ends_on: initial?.ends_on ?? '',
    status: initial?.status ?? 'draft',
    capacity: initial?.capacity ?? (null as number | null),
    price: initial?.own_price ?? (null as number | null),
    installment_plans: initial?.installment_plans?.length ? [...initial.installment_plans] : ['full'],
    enrollment_deadline: initial?.enrollment_deadline ?? '',
    meeting_url: initial?.meeting_url ?? '',
    allow_late_enrollment: initial?.allow_late_enrollment ?? false,
    recording_access_months: initial ? initial.recording_access_months : (12 as number | null),
    min_attendance_percent: initial?.min_attendance_percent ?? 80,
    final_validation: initial?.final_validation ?? 'none',
    final_min_score: initial?.final_min_score ?? (null as number | null),
    short_code: initial?.short_code ?? '',
    slots: (initial?.slots ?? [
        { weekday: 1, starts_at: '19:00', ends_at: '20:00' },
        { weekday: 3, starts_at: '19:00', ends_at: '20:00' },
    ]).map((s) => ({ weekday: s.weekday, starts_at: s.starts_at, ends_at: s.ends_at })),
    excluded_dates: (initial?.excluded_dates ?? []).map((d) => ({ date: d.date, reason: d.reason ?? '' })),
});
const err = (k: string) => (form.errors as Record<string, string>)[k];

function saveCohort() {
    const opts = { preserveScroll: true };
    if (c.value) form.put(route('admin.programmes.cohorts.update', c.value.ulid), opts);
    else form.post(route('admin.programmes.cohorts.store', props.programme.ulid), opts);
}

// ---- Inscrits ---------------------------------------------------------------
const enrollmentPager = usePager(() => props.dashboard?.enrollments ?? []);
function deleteCohort() {
    if (!c.value) return;
    const people = activeCount.value ? ` Ses ${activeCount.value} inscrit(s) n’y auront plus accès.` : '';
    if (confirm(`Mettre la cohorte « ${c.value.name} » à la corbeille ?${people} Vous pourrez la restaurer.`)) router.delete(route('admin.programmes.cohorts.destroy', c.value.ulid));
}
const enrollForm = useForm({ email: '' });
function addEnrollment() {
    if (c.value) enrollForm.post(route('admin.programmes.enrollments.store', c.value.ulid), { preserveScroll: true, onSuccess: () => enrollForm.reset() });
}
function cancelEnrollment(e: EnrollmentRow) {
    if (confirm(`Annuler l’inscription de ${e.user.name} ? Sa place sera libérée.`)) {
        router.delete(route('admin.programmes.enrollments.destroy', e.ulid), { preserveScroll: true });
    }
}
const results = ref<Record<string, { final_score: number | null; final_passed: boolean }>>(
    Object.fromEntries((props.dashboard?.enrollments ?? []).map((e) => [e.ulid, { final_score: e.final_score, final_passed: e.final_passed ?? false }])),
);
function saveResult(e: EnrollmentRow) {
    router.put(route('admin.programmes.enrollments.update', e.ulid), results.value[e.ulid], { preserveScroll: true });
}

// ---- Présence ---------------------------------------------------------------
function selectSession(ev: Event) {
    if (!c.value) return;
    router.get(route('admin.programmes.cohorts.show', c.value.ulid), { seance: (ev.target as HTMLSelectElement).value }, { preserveScroll: true, preserveState: true, only: ['dashboard'] });
}
const selected = computed(() => props.dashboard?.sessions.find((s) => s.ulid === props.dashboard?.selected_session) ?? null);

const activeCount = computed(() => props.dashboard?.enrollments.filter((e) => e.status === 'active').length ?? 0);
const title = computed(() => (c.value ? `Cohorte · ${c.value.name}` : 'Nouvelle cohorte'));
const sessionLabel = (s: ManagedSession) => `Séance ${s.number || '—'} · ${formatSessionDay(s.starts_at)} · ${formatTimeGmt(s.starts_at)}`;
const firstSessions = computed(() => (props.dashboard?.sessions ?? []).filter((x) => x.status !== 'cancelled').slice(0, 3));
</script>

<template>
    <AppLayout space="admin" :title="title" active="programmes">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <Link :href="route('admin.programmes.index')" class="inline-flex items-center gap-1.5 text-sm"><ArrowLeft class="size-4" aria-hidden="true" /> Cohortes et sessions</Link>
                <span class="text-sm muted">Programme : <b class="text-ink">{{ programme.title }}</b></span>
                <button
                    v-if="c && canIssueCertificates"
                    type="button"
                    class="btn btn-ghost btn-sm"
                    @click="issueCertificates"
                >
                    <Award class="size-4" aria-hidden="true" /> Évaluer et délivrer les certificats
                </button>
                <button v-if="c && canManage" type="button" class="btn btn-ghost btn-sm" @click="deleteCohort"><Trash2 class="size-4" aria-hidden="true" /> Supprimer</button>
            </div>

            <nav v-if="dashboard" class="tabs self-start" aria-label="Sections de la cohorte">
                <button type="button" :class="{ on: tab === 'sessions' }" :aria-pressed="tab === 'sessions'" @click="tab = 'sessions'">Séances ({{ dashboard.counted_sessions }})</button>
                <button type="button" :class="{ on: tab === 'enrollments' }" :aria-pressed="tab === 'enrollments'" @click="tab = 'enrollments'">Inscrits ({{ activeCount }})</button>
                <button type="button" :class="{ on: tab === 'attendance' }" :aria-pressed="tab === 'attendance'" @click="tab = 'attendance'">Présence</button>
                <button type="button" :class="{ on: tab === 'settings' }" :aria-pressed="tab === 'settings'" @click="tab = 'settings'">Paramètres</button>
            </nav>

            <div class="flex flex-wrap items-start gap-6">
                <div class="flex min-w-0 flex-[2_1_620px] flex-col gap-6">
                    <!-- Paramètres -->
                    <form v-if="tab === 'settings'" class="card flex flex-col gap-[18px] p-6" novalidate @submit.prevent="saveCohort">
                        <div class="flex flex-wrap items-center justify-between gap-2.5">
                            <h2 class="text-xl font-semibold">{{ c ? `Modifier la cohorte · ${c.name}` : 'Nouvelle cohorte' }}</h2>
                            <span v-if="form.isDirty" class="chip c-info">Modifications non enregistrées</span>
                        </div>
                        <fieldset :disabled="!canManage" class="contents">
                            <b class="text-sm text-navy">1. Dates et statut</b>
                            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                                <div class="field">
                                    <label for="c-name">Nom de la cohorte *</label>
                                    <input id="c-name" v-model="form.name" class="input" :class="{ 'is-err': err('name') }" placeholder="Cohorte janvier 2027" />
                                    <span v-if="err('name')" class="err-t">{{ err('name') }}</span>
                                </div>
                                <div class="field">
                                    <label for="c-status">Statut</label>
                                    <select id="c-status" v-model="form.status" class="select"><option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option></select>
                                </div>
                                <div class="field">
                                    <label for="c-start">Date de démarrage *</label>
                                    <input id="c-start" v-model="form.starts_on" type="date" class="input" :class="{ 'is-err': err('starts_on') }" />
                                    <span v-if="err('starts_on')" class="err-t">{{ err('starts_on') }}</span>
                                </div>
                                <div class="field">
                                    <label for="c-end">Date de fin *</label>
                                    <input id="c-end" v-model="form.ends_on" type="date" class="input" :class="{ 'is-err': err('ends_on') }" />
                                    <span v-if="dashboard" class="help">{{ dashboard.counted_sessions }} séances au calendrier</span>
                                    <span v-if="err('ends_on')" class="err-t">{{ err('ends_on') }}</span>
                                </div>
                                <div class="field">
                                    <label for="c-deadline">Date limite d’inscription</label>
                                    <input id="c-deadline" v-model="form.enrollment_deadline" type="date" class="input" />
                                </div>
                                <div class="field">
                                    <label for="c-code">Code court (lien /i/…)</label>
                                    <input id="c-code" v-model="form.short_code" class="input" placeholder="généré automatiquement" />
                                    <span v-if="err('short_code')" class="err-t">{{ err('short_code') }}</span>
                                </div>
                            </div>

                            <b class="text-sm text-navy">2. Créneaux hebdomadaires (GMT)</b>
                            <div class="flex flex-col gap-2.5">
                                <div v-for="(s, i) in form.slots" :key="i" class="soft flex flex-wrap items-center gap-3 px-3.5 py-3">
                                    <select v-model.number="s.weekday" class="select w-40" :aria-label="`Jour du créneau ${i + 1}`">
                                        <option v-for="(d, k) in DAYS" :key="d" :value="k + 1">{{ d }}</option>
                                    </select>
                                    <input v-model="s.starts_at" type="time" class="input w-28" :aria-label="`Début du créneau ${i + 1}`" />
                                    <span class="muted">à</span>
                                    <input v-model="s.ends_at" type="time" class="input w-28" :aria-label="`Fin du créneau ${i + 1}`" />
                                    <span class="text-sm muted">GMT (Ouagadougou)</span>
                                    <button type="button" class="icon-btn size-9" :aria-label="`Supprimer le créneau ${i + 1}`" @click="form.slots.splice(i, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
                                    <span v-if="err(`slots.${i}.ends_at`) || err(`slots.${i}.starts_at`)" class="err-t w-full">{{ err(`slots.${i}.starts_at`) || err(`slots.${i}.ends_at`) }}</span>
                                </div>
                                <button type="button" class="btn btn-ghost btn-sm self-start" @click="form.slots.push({ weekday: 1, starts_at: '19:00', ends_at: '20:00' })"><Plus class="size-3.5" aria-hidden="true" /> Ajouter un créneau</button>
                            </div>
                            <div class="flex flex-col gap-2.5">
                                <span class="lbl">Dates sans séance (jours fériés, congés)</span>
                                <div v-for="(d, i) in form.excluded_dates" :key="i" class="flex flex-wrap items-center gap-2.5">
                                    <input v-model="d.date" type="date" class="input w-44" :aria-label="`Date exclue ${i + 1}`" />
                                    <input v-model="d.reason" class="input min-w-[200px] flex-1" placeholder="Motif (ex. lundi de Pâques)" :aria-label="`Motif de la date exclue ${i + 1}`" />
                                    <button type="button" class="icon-btn size-9" :aria-label="`Retirer la date exclue ${i + 1}`" @click="form.excluded_dates.splice(i, 1)"><X class="size-4" aria-hidden="true" /></button>
                                </div>
                                <button type="button" class="btn btn-ghost btn-sm self-start" @click="form.excluded_dates.push({ date: '', reason: '' })"><Plus class="size-3.5" aria-hidden="true" /> Exclure une date</button>
                            </div>

                            <b class="text-sm text-navy">3. Séances en direct et enregistrements</b>
                            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                                <div class="field md:col-span-2">
                                    <label for="c-meet">Lien de visioconférence par défaut (Zoom)</label>
                                    <input id="c-meet" v-model="form.meeting_url" type="url" class="input" placeholder="https://zoom.us/j/…" />
                                    <span class="help">Visible des seuls inscrits, 15 minutes avant chaque séance. Un lien propre à une séance le remplace.</span>
                                    <span v-if="err('meeting_url')" class="err-t">{{ err('meeting_url') }}</span>
                                </div>
                                <div class="field">
                                    <label for="c-rec">Durée d’accès aux enregistrements</label>
                                    <select id="c-rec" v-model="form.recording_access_months" class="select">
                                        <option :value="6">6 mois après la fin de la cohorte</option>
                                        <option :value="12">12 mois après la fin de la cohorte</option>
                                        <option :value="24">24 mois après la fin de la cohorte</option>
                                        <option :value="null">Illimitée</option>
                                    </select>
                                </div>
                                <label class="check self-end pb-3"><input v-model="form.allow_late_enrollment" type="checkbox" /> Inscription possible après le démarrage (rattrapage en différé)</label>
                            </div>

                            <b class="text-sm text-navy">4. Règles du certificat</b>
                            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-3">
                                <div class="field">
                                    <label for="c-att">Présence minimale (%)</label>
                                    <input id="c-att" v-model.number="form.min_attendance_percent" type="number" min="0" max="100" class="input" />
                                    <span v-if="err('min_attendance_percent')" class="err-t">{{ err('min_attendance_percent') }}</span>
                                </div>
                                <div class="field">
                                    <label for="c-val">Validation finale</label>
                                    <select id="c-val" v-model="form.final_validation" class="select"><option v-for="v in validations" :key="v.value" :value="v.value">{{ v.label }}</option></select>
                                </div>
                                <div v-if="form.final_validation === 'assessment'" class="field">
                                    <label for="c-min">Note minimale (%)</label>
                                    <input id="c-min" v-model.number="form.final_min_score" type="number" min="0" max="100" class="input" />
                                    <span v-if="err('final_min_score')" class="err-t">{{ err('final_min_score') }}</span>
                                </div>
                            </div>

                            <b class="text-sm text-navy">5. Tarif et capacité</b>
                            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-3">
                                <div class="field">
                                    <label for="c-price">Tarif propre (FCFA)</label>
                                    <input id="c-price" v-model.number="form.price" type="number" min="0" step="500" class="input" :placeholder="programme.price ? `Programme : ${programme.price}` : 'Tarif du programme'" />
                                    <span v-if="err('price')" class="err-t">{{ err('price') }}</span>
                                </div>
                                <fieldset class="field">
                                    <legend class="lbl mb-1.5">Échéancier</legend>
                                    <label v-for="p in plans" :key="p.value" class="check"><input v-model="form.installment_plans" type="checkbox" :value="p.value" /> {{ p.label }}</label>
                                    <span v-if="err('installment_plans')" class="err-t">{{ err('installment_plans') }}</span>
                                </fieldset>
                                <div class="field">
                                    <label for="c-cap">Places</label>
                                    <input id="c-cap" v-model.number="form.capacity" type="number" min="1" class="input" placeholder="Illimité" />
                                </div>
                            </div>
                        </fieldset>
                        <div v-if="canManage" class="flex justify-end gap-2.5 border-t border-line pt-4">
                            <button v-if="form.isDirty" type="button" class="btn btn-ghost" @click="form.reset()">Annuler</button>
                            <button type="submit" class="btn btn-navy" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer la cohorte</button>
                        </div>
                    </form>

                    <!-- Séances -->
                    <CohortSessionsTable v-if="dashboard && tab === 'sessions'" :cohort="dashboard.cohort.ulid" :sessions="dashboard.sessions" :counted="dashboard.counted_sessions" :can-manage="canManage" />

                    <!-- Inscrits -->
                    <section v-if="dashboard && tab === 'enrollments'" class="card flex flex-col gap-4 p-6">
                        <h2 class="text-xl font-semibold">Inscrits</h2>
                        <form v-if="canManage" class="flex flex-wrap items-end gap-2.5" novalidate @submit.prevent="addEnrollment">
                            <div class="field min-w-[240px] flex-1">
                                <label for="e-mail">Inscrire un compte existant (e-mail)</label>
                                <input id="e-mail" v-model="enrollForm.email" type="email" class="input" :class="{ 'is-err': enrollForm.errors.email }" placeholder="prenom.nom@exemple.com" />
                            </div>
                            <button type="submit" class="btn btn-navy" :disabled="enrollForm.processing"><UserPlus class="size-4" aria-hidden="true" /> Inscrire</button>
                            <span v-if="enrollForm.errors.email" class="err-t w-full">{{ enrollForm.errors.email }}</span>
                        </form>
                        <div class="overflow-x-auto">
                            <table class="tbl min-w-[820px]">
                                <thead>
                                    <tr><th scope="col">Inscrit</th><th scope="col">Source</th><th scope="col">Statut</th><th scope="col">Présence</th><th scope="col">Validation finale</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                                </thead>
                                <tbody>
                                    <tr v-if="!dashboard.enrollments.length"><td colspan="6" class="text-center muted">Aucun inscrit pour le moment.</td></tr>
                                    <tr v-for="e in enrollmentPager.rows.value" :key="e.ulid">
                                        <td>
                                            <span class="flex items-center gap-2.5"><span class="av size-8 text-xs">{{ e.user.initials }}</span><span><b class="block font-medium">{{ e.user.name }}</b><span class="text-xs muted">{{ e.user.email }} · {{ formatDate(e.enrolled_at, { dateStyle: 'medium' }) }}</span></span></span>
                                        </td>
                                        <td>{{ e.source_label }}</td>
                                        <td><span class="chip" :class="e.status_tone">{{ e.status_label }}</span></td>
                                        <td>
                                            {{ e.attended }}/{{ dashboard.counted_sessions }} · {{ String(e.rate).replace('.', ',') }} %
                                            <span v-if="e.eligible" class="chip c-ok mt-1">Éligible au certificat</span>
                                        </td>
                                        <td>
                                            <template v-if="c && c.final_validation === 'assessment' && results[e.ulid]">
                                                <input v-model.number="results[e.ulid].final_score" type="number" min="0" max="100" class="input min-h-9 w-20" :aria-label="`Note finale de ${e.user.name}`" :disabled="!canManage" /> %
                                            </template>
                                            <label v-else-if="c && c.final_validation === 'project' && results[e.ulid]" class="check"><input v-model="results[e.ulid].final_passed" type="checkbox" :disabled="!canManage" /> Projet validé</label>
                                            <span v-else class="muted">Non requise</span>
                                            <button v-if="canManage && c && c.final_validation !== 'none'" type="button" class="btn btn-ghost btn-sm ml-1" :aria-label="`Enregistrer le résultat de ${e.user.name}`" @click="saveResult(e)"><Save class="size-3.5" aria-hidden="true" /></button>
                                        </td>
                                        <td class="text-right"><button v-if="canManage && e.status !== 'cancelled'" type="button" class="btn btn-ghost btn-sm" @click="cancelEnrollment(e)">Annuler</button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <Pager :page="enrollmentPager.page.value" :pages="enrollmentPager.pages.value" :total="enrollmentPager.total.value" label="inscrits" @go="enrollmentPager.go" />
                    </section>

                    <!-- Présence -->
                    <section v-if="dashboard && tab === 'attendance'" class="card flex flex-col gap-4 p-6">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <h2 class="text-xl font-semibold">Feuille de présence</h2>
                            <select v-if="dashboard.sessions.length" class="select w-full sm:w-80" aria-label="Séance" :value="dashboard.selected_session ?? ''" @change="selectSession">
                                <option v-for="s in dashboard.sessions" :key="s.ulid" :value="s.ulid">{{ sessionLabel(s) }}</option>
                            </select>
                        </div>
                        <AttendanceSheet v-if="selected" :key="selected.ulid" :rows="dashboard.attendance" :action="route('admin.programmes.sessions.attendance', selected.ulid)" :readonly="!canManage" />
                        <p v-else class="soft p-4 text-sm">Aucune séance générée.</p>
                    </section>
                </div>

                <aside v-if="c" class="flex flex-[1_1_320px] flex-col gap-[18px]">
                    <div class="card flex flex-col items-center gap-3.5 p-[22px] text-center">
                        <b class="self-start">QR code d’inscription</b>
                        <img :src="c.qr_svg" alt="QR code d’inscription à la cohorte" width="168" height="168" class="size-[168px] rounded-[14px] border-2 border-navy" />
                        <span class="text-xs break-all muted">{{ c.short_url.replace(/^https?:\/\//, '') }}</span>
                        <div class="flex flex-wrap justify-center gap-2">
                            <a :href="`${c.qr_png}?download=1`" class="btn btn-ghost btn-sm"><Download class="size-3.5" aria-hidden="true" /> PNG</a>
                            <a :href="`${c.qr_svg}?download=1`" class="btn btn-ghost btn-sm"><Download class="size-3.5" aria-hidden="true" /> SVG pour l’affiche</a>
                        </div>
                        <span class="text-xs muted">Le lien court mémorise la source de l’inscription (QR, lien, WhatsApp).</span>
                    </div>
                    <div class="card flex flex-col gap-2 p-[22px] text-sm">
                        <b>Résumé</b>
                        <span>{{ formatDay(c.starts_on, { day: 'numeric', month: 'long' }) }} – {{ formatDay(c.ends_on, { day: 'numeric', month: 'long', year: 'numeric' }) }}</span>
                        <span>{{ c.slots_label }}</span>
                        <span>Tarif : <b>{{ c.price_label }}</b></span>
                        <span>Places : {{ c.capacity === null ? 'illimitées' : `${c.seats_taken} / ${c.capacity}` }}</span>
                        <a :href="c.ics_url" class="inline-flex items-center gap-1.5"><CalendarPlus class="size-4" aria-hidden="true" /> Calendrier de la cohorte (.ics)</a>
                    </div>
                    <div v-if="dashboard" class="soft flex flex-col gap-2 p-[18px] text-[12px]">
                        <b class="text-sm">Séances générées</b>
                        <span v-for="s in firstSessions" :key="s.ulid">{{ formatSessionDay(s.starts_at) }} · {{ formatTimeGmt(s.starts_at) }}</span>
                        <span v-if="dashboard.counted_sessions > 3" class="muted">… {{ dashboard.counted_sessions - 3 }} autres</span>
                    </div>
                </aside>
            </div>
        </div>
    </AppLayout>
</template>
