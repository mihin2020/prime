<script setup lang="ts">
import SessionTime from '@/components/programmes/SessionTime.vue';
import type { SessionData } from '@/components/programmes/types';
import { formatSessionDay } from '@/components/programmes/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { CalendarPlus, Check, PlayCircle, Video } from 'lucide-vue-next';
import { onBeforeUnmount, onMounted, ref } from 'vue';

/**
 * Séances en direct (espace apprenant) : prochaines séances, bouton « Rejoindre »
 * actif 15 minutes avant le début (le serveur revérifie), enregistrements des séances passées.
 */
type Row = SessionData & {
    programme: string;
    cohort: string;
    is_past: boolean;
    can_join: boolean;
    join_opens_at: string;
    join_url: string | null;
    recording_url: string | null;
    present: boolean;
};
defineProps<{ upcoming: Row[]; past: Row[]; hasPending: boolean }>();

// Horloge locale pour activer le bouton à l'ouverture de la fenêtre, sans recharger la page.
const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 30_000)));
onBeforeUnmount(() => clearInterval(timer));

const joinable = (s: Row) => !!s.join_url && (s.can_join || (now.value >= Date.parse(s.join_opens_at) && now.value <= Date.parse(s.ends_at)));
</script>

<template>
    <AppLayout space="apprenant" title="Séances en direct" active="live">
        <div class="flex flex-col gap-6">
            <p v-if="hasPending" class="goldsoft p-4 text-sm">Une inscription est en attente de confirmation de paiement : le lien des séances s’affichera dès qu’elle sera active.</p>

            <section class="card flex flex-col gap-3 p-6">
                <h2 class="text-lg font-semibold">À venir</h2>
                <p class="help">Heure de référence GMT, suivie de votre heure locale. Le lien de connexion s’active 15 minutes avant le début.</p>
                <p v-if="!upcoming.length" class="soft p-4 text-sm">Aucune séance à venir.</p>
                <div v-for="(s, i) in upcoming" :key="s.ulid" class="flex flex-wrap items-center gap-3 p-3.5" :class="i === 0 ? 'goldsoft' : 'soft'">
                    <Video class="size-[22px] flex-none" :class="i === 0 ? 'text-gold-700' : 'text-navy'" aria-hidden="true" />
                    <span class="min-w-[220px] flex-1 text-sm">
                        <b>{{ s.programme }} · séance {{ s.number }}</b>
                        <span v-if="s.title" class="muted"> — {{ s.title }}</span><br />
                        <span class="text-xs muted">{{ formatSessionDay(s.starts_at, { weekday: 'long', day: 'numeric', month: 'long' }) }} · <SessionTime :start="s.starts_at" :end="s.ends_at" /></span>
                        <span v-if="s.status === 'postponed'" class="chip c-warn ml-1">Reportée</span>
                    </span>
                    <a :href="s.ics_url" class="icon-btn size-9" :aria-label="`Ajouter la séance ${s.number} à mon agenda`"><CalendarPlus class="size-4" aria-hidden="true" /></a>
                    <a v-if="joinable(s)" :href="s.join_url!" target="_blank" rel="noopener" class="btn btn-navy btn-sm">Rejoindre</a>
                    <span v-else class="btn btn-ghost btn-sm cursor-not-allowed opacity-70" aria-disabled="true">{{ s.join_url ? `Ouverture ${formatSessionDay(s.join_opens_at, { hour: '2-digit', minute: '2-digit' })} GMT` : 'Réservé aux inscrits' }}</span>
                </div>
            </section>

            <section class="card flex flex-col gap-3 p-6">
                <h2 class="text-lg font-semibold">Séances passées et enregistrements</h2>
                <p v-if="!past.length" class="text-sm muted">Les enregistrements apparaîtront ici après chaque séance.</p>
                <div class="overflow-x-auto">
                    <table v-if="past.length" class="tbl min-w-[620px]">
                        <thead><tr><th scope="col">Séance</th><th scope="col">Date (GMT)</th><th scope="col">Présence</th><th scope="col">Enregistrement</th></tr></thead>
                        <tbody>
                            <tr v-for="s in past" :key="s.ulid">
                                <td><b class="font-medium">{{ s.programme }}</b><br /><span class="text-xs muted">Séance {{ s.number || '—' }}<template v-if="s.title"> · {{ s.title }}</template></span></td>
                                <td>{{ formatSessionDay(s.starts_at, { day: 'numeric', month: 'short', year: 'numeric' }) }}<span v-if="s.status === 'cancelled'" class="chip c-err ml-1">Annulée</span></td>
                                <td><span v-if="s.present" class="inline-flex items-center gap-1 text-ok"><Check class="size-4" aria-hidden="true" /> Présent(e)</span><span v-else class="muted">—</span></td>
                                <td>
                                    <a v-if="s.recording_url" :href="s.recording_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><PlayCircle class="size-3.5" aria-hidden="true" /> Revoir</a>
                                    <span v-else class="text-xs muted">Pas encore disponible</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
