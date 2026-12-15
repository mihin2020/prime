<script setup lang="ts">
import Pager from '@/components/ui/Pager.vue';
import { usePager } from '@/composables/usePager';
import { formatTimeGmt } from '@/lib/format';
import { router, useForm } from '@inertiajs/vue3';
import { CalendarClock, Pencil, RefreshCw, Save } from 'lucide-vue-next';
import { ref } from 'vue';
import type { ManagedSession } from './types';
import { formatSessionDay } from './types';

/**
 * Séances d'une cohorte (administration) : lien de réunion, enregistrement, statut,
 * report à une autre date (COH-03, COH-05, COH-06).
 */
const props = defineProps<{ cohort: string; sessions: ManagedSession[]; counted: number; canManage: boolean }>();

const pager = usePager(() => props.sessions);
const editing = ref<string | null>(null);
const sessionForm = useForm({ title: '', meeting_url: '', recording_url: '', status: 'scheduled' });
const rescheduleForm = useForm({ date: '', time: '' });

function edit(s: ManagedSession) {
    editing.value = s.ulid;
    sessionForm.defaults({ title: s.title ?? '', meeting_url: s.meeting_url ?? '', recording_url: s.recording_url ?? '', status: s.status });
    sessionForm.reset();
    sessionForm.clearErrors();
    rescheduleForm.date = s.starts_at.slice(0, 10);
    rescheduleForm.time = s.starts_at.slice(11, 16);
    rescheduleForm.clearErrors();
}
function toggle(s: ManagedSession) {
    if (editing.value === s.ulid) editing.value = null;
    else edit(s);
}
function save(s: ManagedSession) {
    sessionForm.put(route('admin.programmes.sessions.update', s.ulid), { preserveScroll: true, onSuccess: () => (editing.value = null) });
}
function reschedule(s: ManagedSession) {
    rescheduleForm.post(route('admin.programmes.sessions.reschedule', s.ulid), { preserveScroll: true, onSuccess: () => (editing.value = null) });
}
function regenerate() {
    router.post(route('admin.programmes.cohorts.generate', props.cohort), {}, { preserveScroll: true });
}
</script>

<template>
    <section class="card flex flex-col gap-4 p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold">Séances ({{ counted }})</h2>
            <button v-if="canManage" type="button" class="btn btn-ghost btn-sm" @click="regenerate"><RefreshCw class="size-3.5" aria-hidden="true" /> Régénérer depuis les créneaux</button>
        </div>
        <p class="help">Heures en GMT. La régénération conserve les séances tenues, reportées ou annulées et celles qui ont des présences.</p>
        <p v-if="!sessions.length" class="soft p-4 text-sm">Aucune séance : ajoutez des créneaux dans les paramètres.</p>
        <div v-else class="overflow-x-auto">
            <table class="tbl min-w-[760px]">
                <thead>
                    <tr><th scope="col" class="w-16">N°</th><th scope="col">Date (GMT)</th><th scope="col">Statut</th><th scope="col">Lien · enregistrement</th><th scope="col">Présents</th><th scope="col"><span class="sr-only">Actions</span></th></tr>
                </thead>
                <tbody>
                    <template v-for="s in pager.rows.value" :key="s.ulid">
                        <tr>
                            <td>{{ s.number || '—' }}</td>
                            <td>
                                {{ formatSessionDay(s.starts_at, { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) }} · {{ formatTimeGmt(s.starts_at) }}
                                <span v-if="s.title" class="block text-xs muted">{{ s.title }}</span>
                                <span v-if="s.original_starts_at" class="block text-xs muted">prévue le {{ formatSessionDay(s.original_starts_at) }}</span>
                            </td>
                            <td><span class="chip" :class="s.status_tone">{{ s.status_label }}</span></td>
                            <td class="text-xs">
                                <span class="block">{{ s.meeting_url ? 'Lien propre' : 'Lien de la cohorte' }}</span>
                                <a v-if="s.recording_url" :href="s.recording_url" target="_blank" rel="noopener">Enregistrement</a>
                                <span v-else class="muted">Pas d’enregistrement</span>
                            </td>
                            <td>{{ s.present_count }}</td>
                            <td class="text-right">
                                <button v-if="canManage" type="button" class="btn btn-ghost btn-sm" :aria-expanded="editing === s.ulid" @click="toggle(s)"><Pencil class="size-3.5" aria-hidden="true" /> Modifier</button>
                            </td>
                        </tr>
                        <tr v-if="editing === s.ulid">
                            <td colspan="6" class="bg-navy-50">
                                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                                    <div class="field"><label :for="`t-${s.ulid}`">Thème</label><input :id="`t-${s.ulid}`" v-model="sessionForm.title" class="input" /></div>
                                    <div class="field">
                                        <label :for="`st-${s.ulid}`">Statut</label>
                                        <select :id="`st-${s.ulid}`" v-model="sessionForm.status" class="select">
                                            <option value="scheduled">Planifiée</option><option value="completed">Terminée</option><option value="cancelled">Annulée</option><option value="postponed">Reportée</option>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label :for="`m-${s.ulid}`">Lien de réunion propre à la séance</label>
                                        <input :id="`m-${s.ulid}`" v-model="sessionForm.meeting_url" type="url" class="input" placeholder="Vide = lien de la cohorte" />
                                        <span v-if="sessionForm.errors.meeting_url" class="err-t">{{ sessionForm.errors.meeting_url }}</span>
                                    </div>
                                    <div class="field">
                                        <label :for="`r-${s.ulid}`">Lien de l’enregistrement</label>
                                        <input :id="`r-${s.ulid}`" v-model="sessionForm.recording_url" type="url" class="input" placeholder="https://…" />
                                        <span v-if="sessionForm.errors.recording_url" class="err-t">{{ sessionForm.errors.recording_url }}</span>
                                    </div>
                                </div>
                                <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
                                    <div class="flex flex-wrap items-end gap-2">
                                        <div class="field"><label :for="`d-${s.ulid}`">Reporter au</label><input :id="`d-${s.ulid}`" v-model="rescheduleForm.date" type="date" class="input w-44" /></div>
                                        <div class="field"><label :for="`h-${s.ulid}`">Heure (GMT)</label><input :id="`h-${s.ulid}`" v-model="rescheduleForm.time" type="time" class="input w-28" /></div>
                                        <button type="button" class="btn btn-ghost btn-sm" :disabled="rescheduleForm.processing" @click="reschedule(s)"><CalendarClock class="size-3.5" aria-hidden="true" /> Reporter</button>
                                    </div>
                                    <button type="button" class="btn btn-navy btn-sm" :disabled="sessionForm.processing" @click="save(s)"><Save class="size-3.5" aria-hidden="true" /> Enregistrer la séance</button>
                                </div>
                                <span v-if="rescheduleForm.errors.date || rescheduleForm.errors.time" class="err-t">{{ rescheduleForm.errors.date || rescheduleForm.errors.time }}</span>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            <Pager :page="pager.page.value" :pages="pager.pages.value" :total="pager.total.value" label="séances" @go="pager.go" />
        </div>
    </section>
</template>
