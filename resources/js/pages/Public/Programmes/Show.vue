<script setup lang="ts">
import SessionTime from '@/components/programmes/SessionTime.vue';
import type { CohortData, Instructor, ProgrammeSummary, SessionData } from '@/components/programmes/types';
import { formatDay, formatSessionDay } from '@/components/programmes/types';
import { useShared } from '@/composables/useShared';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { whatsappLink } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Award, CalendarPlus, Check, Clock, Info, MessageCircle, PlayCircle, QrCode, ShieldCheck, Video, Wrench } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Fiche d'un programme certifiant avec sélecteur de cohorte (maquette FicheFormation, COH-14). */
const props = defineProps<{
    programme: ProgrammeSummary & {
        outcomes: string[];
        weekly_content: { week?: string | null; sessions?: string | null; theme: string }[];
        tools: string[];
        prerequisites: string | null;
        instructors: Instructor[];
        is_published: boolean;
    };
    cohorts: CohortData[];
    selected: string | null;
    sessions: SessionData[];
    source: string;
}>();

const { site } = useShared();
const cohort = computed(() => props.cohorts.find((c) => c.ulid === props.selected) ?? null);
const showAll = ref(false);
const liveSessions = computed(() => props.sessions.filter((s) => s.status !== 'cancelled'));
const visibleSessions = computed(() => (showAll.value ? props.sessions : props.sessions.slice(0, 6)));

const weeks = computed(() => {
    if (!cohort.value) return null;
    const days = (Date.parse(`${cohort.value.ends_on}T00:00:00Z`) - Date.parse(`${cohort.value.starts_on}T00:00:00Z`)) / 86_400_000 + 1;
    return Math.ceil(days / 7);
});
const slotHours = (s: { starts_at: string; ends_at: string }) => {
    const [h1, m1] = s.starts_at.split(':').map(Number);
    const [h2, m2] = s.ends_at.split(':').map(Number);
    return (h2 * 60 + m2 - (h1 * 60 + m1)) / 60;
};
const rhythm = computed(() => {
    const slots = cohort.value?.slots ?? [];
    if (!slots.length) return '—';
    const d = slotHours(slots[0]);
    return `${slots.length} × ${String(d).replace('.', ',')} h / semaine`;
});
const volume = computed(() => {
    const slots = cohort.value?.slots ?? [];
    if (!slots.length || !liveSessions.value.length) return '—';
    const total = liveSessions.value.reduce((sum, s) => sum + (Date.parse(s.ends_at) - Date.parse(s.starts_at)) / 3_600_000, 0);
    return `${String(Math.round(total * 10) / 10).replace('.', ',')} h en direct`;
});

const waMessage = computed(() =>
    cohort.value
        ? `Bonjour PRIME RISE ACADEMY, je souhaite m’inscrire au certificat « ${props.programme.title} » (${cohort.value.name}, à partir du ${formatDay(cohort.value.starts_on, { day: 'numeric', month: 'long', year: 'numeric' })}).`
        : `Bonjour PRIME RISE ACADEMY, je souhaite des informations sur le certificat « ${props.programme.title} ».`,
);
const waHref = computed(() => whatsappLink(site.value.whatsapp, waMessage.value));

const hasCart = computed(() => route().has('cart.add'));
const cartForm = useForm({ type: 'cohort', ulid: '', quantity: 1, source: props.source });
function enroll() {
    if (!cohort.value) return;
    cartForm.ulid = cohort.value.ulid;
    cartForm.post(route('cart.add'), { preserveScroll: true });
}

function selectCohort(event: Event) {
    const ulid = (event.target as HTMLSelectElement).value;
    router.get(route('programmes.show', props.programme.slug), { cohorte: ulid }, { preserveScroll: true, preserveState: true, replace: true });
}

const seatsLabel = computed(() => {
    const c = cohort.value;
    if (!c) return '';
    if (c.seats_left === null) return 'Places illimitées';
    return c.seats_left > 0 ? `${c.seats_left} place${c.seats_left > 1 ? 's' : ''} restante${c.seats_left > 1 ? 's' : ''}` : 'Complet';
});
</script>

<template>
    <Head :title="programme.title" />
    <PublicLayout active="certificates" :whatsapp-message="waMessage">
        <section class="pagehead">
            <span aria-hidden="true" class="absolute -top-20 -right-15 size-80 rounded-full border-[44px] border-navy-100" />
            <span aria-hidden="true" class="absolute bottom-7 left-[6%] size-[18px] rotate-45 bg-gold" />
            <div class="wrap relative flex flex-wrap items-end justify-between gap-5 pt-16">
                <p class="pb-10 text-[28px] leading-tight font-bold md:text-[42px]">Certificat {{ programme.badge ?? '' }}</p>
                <nav aria-label="Fil d’Ariane" class="flex flex-wrap gap-2 pb-10 text-sm">
                    <Link :href="route('home')" class="text-muted no-underline">Accueil</Link><span class="text-gold" aria-hidden="true">•</span>
                    <Link :href="route('programmes.index')" class="text-muted no-underline">Certificats</Link><span class="text-gold" aria-hidden="true">•</span>
                    <span class="font-medium text-navy">{{ programme.badge ?? 'Programme' }}</span>
                </nav>
            </div>
        </section>

        <section class="sec pt-16">
            <div class="wrap flex flex-wrap items-start gap-10">
                <div class="flex min-w-0 flex-[999_1_600px] flex-col gap-6">
                    <p v-if="!programme.is_published" class="goldsoft p-4 text-sm">Aperçu d’un programme en brouillon : cette page n’est pas visible du public.</p>
                    <span class="flex flex-wrap gap-2">
                        <span class="chip c-gold">Certificat · 100 % en ligne</span>
                        <span v-for="s in programme.sectors" :key="s" class="chip c-info">{{ s }}</span>
                        <span v-if="cohort" class="chip" :class="cohort.status_tone">{{ cohort.status_label }}</span>
                    </span>
                    <h1 class="text-[26px] leading-[1.2] font-bold md:text-[33px]">{{ programme.title }}</h1>
                    <p v-if="programme.subtitle" class="text-base muted">{{ programme.subtitle }}</p>
                    <div v-for="i in programme.instructors" :key="i.name" class="flex flex-wrap items-center gap-3.5 border-t border-line pt-4">
                        <span class="av">{{ i.initials }}</span>
                        <span><b class="block font-medium">{{ i.name }}</b><span v-if="i.job_title" class="text-[12px] muted">{{ i.job_title }}</span></span>
                    </div>

                    <div v-if="cohort" class="grid grid-cols-2 gap-3 md:grid-cols-4">
                        <div class="soft p-4"><span class="text-xs muted">Démarrage</span><br /><b>{{ formatDay(cohort.starts_on, { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' }) }}</b></div>
                        <div class="soft p-4"><span class="text-xs muted">Fin</span><br /><b>{{ formatDay(cohort.ends_on, { day: 'numeric', month: 'long', year: 'numeric' }) }}</b></div>
                        <div class="soft p-4"><span class="text-xs muted">Rythme</span><br /><b>{{ rhythm }}</b></div>
                        <div class="soft p-4"><span class="text-xs muted">Volume</span><br /><b>{{ volume }}</b></div>
                    </div>

                    <nav class="tabs mt-2.5" aria-label="Sections du programme">
                        <a href="#apercu" class="on">Aperçu</a><a href="#calendrier">Calendrier</a><a href="#programme">Programme</a><a href="#certificat">Certificat</a><a v-if="programme.instructors.length" href="#formatrice">Formatrice</a>
                    </nav>

                    <h2 id="apercu" class="scroll-mt-28 text-2xl font-semibold">À la fin, vous saurez</h2>
                    <ul class="m-0 flex list-none flex-col gap-3 p-0 text-[14px]">
                        <li v-for="o in programme.outcomes" :key="o" class="flex gap-2.5"><Check class="size-5 flex-none text-ok" aria-hidden="true" /> {{ o }}</li>
                    </ul>
                    <div v-if="programme.compliance" class="soft flex gap-3 p-4 text-sm"><ShieldCheck class="size-5 flex-none text-navy" aria-hidden="true" /><span><b>Conformité réglementaire :</b> {{ programme.compliance }}</span></div>

                    <h2 class="text-2xl font-semibold">Comment ça se passe</h2>
                    <div class="grid grid-cols-1 gap-3.5 md:grid-cols-3">
                        <div class="card flex flex-col gap-2 p-5"><Video class="size-7 text-navy" aria-hidden="true" /><b>En direct sur Zoom</b><span class="text-[12px] muted">{{ cohort?.slots_label ?? 'Créneaux communiqués prochainement' }}. Le lien est disponible dans votre espace 15 minutes avant chaque séance.</span></div>
                        <div class="card flex flex-col gap-2 p-5"><PlayCircle class="size-7 text-navy" aria-hidden="true" /><b>Séances enregistrées</b><span class="text-[12px] muted">Chaque séance est publiée dans votre espace : vous suivez aussi en différé, à votre rythme.</span></div>
                        <div class="card flex flex-col gap-2 p-5"><Award class="size-7 text-navy" aria-hidden="true" /><b>Certificat vérifiable</b><span class="text-[12px] muted">Délivré selon les règles du programme : présence minimale et validation finale.</span></div>
                    </div>

                    <h2 id="calendrier" class="scroll-mt-28 text-2xl font-semibold">Calendrier de la cohorte <span class="text-[14px] font-normal muted">· heure affichée en GMT et dans votre fuseau</span></h2>
                    <template v-if="cohort">
                        <ul class="m-0 flex list-none flex-wrap gap-3 p-0">
                            <li v-for="s in cohort.slots" :key="s.weekday + s.starts_at" class="soft flex items-center gap-2 px-4 py-3 text-sm">
                                <Clock class="size-4 text-navy" aria-hidden="true" /><b>{{ s.day_label }}</b> <SessionTime :start="s.sample_start_iso" :end="s.sample_end_iso" />
                            </li>
                        </ul>
                        <div v-if="sessions.length" class="overflow-x-auto">
                            <table class="tbl min-w-[560px]">
                                <thead><tr><th scope="col" class="w-20">Séance</th><th scope="col">Date</th><th scope="col">Heure</th><th scope="col" class="w-28"><span class="sr-only">Agenda</span></th></tr></thead>
                                <tbody>
                                    <tr v-for="s in visibleSessions" :key="s.ulid">
                                        <td>{{ s.status === 'cancelled' ? '—' : s.number }}</td>
                                        <td>
                                            {{ formatSessionDay(s.starts_at, { weekday: 'short', day: 'numeric', month: 'long', year: 'numeric' }) }}
                                            <span v-if="s.status !== 'scheduled'" class="chip ml-1" :class="s.status_tone">{{ s.status_label }}</span>
                                        </td>
                                        <td><SessionTime :start="s.starts_at" :end="s.ends_at" /></td>
                                        <td><a :href="s.ics_url" class="text-[12px]" :aria-label="`Ajouter la séance ${s.number} à mon agenda`">Ajouter</a></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <button v-if="sessions.length > 6" type="button" class="btn btn-ghost btn-sm" @click="showAll = !showAll">{{ showAll ? 'Réduire' : `Voir les ${sessions.length} séances` }}</button>
                            <a :href="cohort.ics_url" class="btn btn-ghost btn-sm"><CalendarPlus class="size-4" aria-hidden="true" /> Toute la cohorte dans mon agenda (.ics)</a>
                        </div>
                    </template>
                    <p v-else class="soft p-4 text-sm">La prochaine cohorte sera annoncée prochainement. Écrivez-nous sur WhatsApp pour être prévenu(e).</p>

                    <template v-if="programme.weekly_content.length">
                        <h2 id="programme" class="scroll-mt-28 text-2xl font-semibold">Programme semaine par semaine</h2>
                        <div class="card overflow-hidden">
                            <table class="tbl border-0">
                                <thead><tr><th scope="col" class="w-24">Semaine</th><th scope="col">Séances</th><th scope="col">Thème</th></tr></thead>
                                <tbody>
                                    <tr v-for="(w, i) in programme.weekly_content" :key="i"><td>{{ w.week }}</td><td>{{ w.sessions }}</td><td>{{ w.theme }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </template>

                    <div v-if="programme.tools.length || programme.prerequisites" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div v-if="programme.tools.length" class="card flex flex-col gap-2 p-5">
                            <b class="flex items-center gap-2"><Wrench class="size-5 text-navy" aria-hidden="true" /> Outils fournis</b>
                            <ul class="m-0 flex list-disc flex-col gap-1 pl-5 text-sm"><li v-for="t in programme.tools" :key="t">{{ t }}</li></ul>
                        </div>
                        <div v-if="programme.prerequisites" class="card flex flex-col gap-2 p-5">
                            <b class="flex items-center gap-2"><Info class="size-5 text-navy" aria-hidden="true" /> Prérequis</b>
                            <p class="text-sm whitespace-pre-line">{{ programme.prerequisites }}</p>
                        </div>
                    </div>

                    <h2 id="certificat" class="scroll-mt-28 text-2xl font-semibold">Règles du certificat</h2>
                    <div v-if="cohort" class="goldsoft flex gap-3 px-5 py-4 text-sm">
                        <Award class="size-5 flex-none text-gold-700" aria-hidden="true" />
                        <span>
                            Certificat vérifiable délivré sous réserve de <b>{{ cohort.rules.min_attendance_percent }} % de présence</b> aux séances en direct
                            <template v-if="cohort.rules.final_validation !== 'none'"> et de la validation finale : <b>{{ cohort.rules.final_validation_label.toLowerCase() }}</b></template>.
                            À défaut, une attestation de participation est remise.
                        </span>
                    </div>

                    <template v-if="programme.instructors.length">
                        <h2 id="formatrice" class="scroll-mt-28 text-2xl font-semibold">{{ programme.instructors.length > 1 ? 'Formatrices et formateurs' : 'Votre formatrice' }}</h2>
                        <div v-for="i in programme.instructors" :key="i.name" class="card flex items-center gap-4 p-5">
                            <span class="av size-14 text-lg">{{ i.initials }}</span>
                            <span><b class="block">{{ i.name }}</b><span v-if="i.job_title" class="text-sm muted">{{ i.job_title }}</span></span>
                        </div>
                    </template>
                </div>

                <aside class="relative w-full flex-[1_1_360px] lg:sticky lg:top-28" aria-label="Inscription">
                    <div class="soft flex flex-col gap-4 p-[22px]">
                        <div class="flex aspect-[16/10] flex-col justify-end gap-1 rounded-[14px] bg-cover bg-center p-[18px]" :style="programme.visual_url ? { backgroundImage: `linear-gradient(transparent 30%, rgba(6,30,58,.85)), url(${programme.visual_url})` } : { background: programme.color ?? '#0A325D' }">
                            <span class="text-xs tracking-[.08em] text-[#E9D3A3] uppercase">Certificat{{ programme.badge ? ` · ${programme.badge}` : '' }}</span>
                            <b class="text-xl leading-[1.3] text-white">{{ programme.title }}</b>
                        </div>
                        <span>
                            <span class="text-[12px] muted">Tarif</span><br />
                            <b class="text-[24px] text-navy">{{ cohort?.price_label ?? programme.price_label }}</b>
                        </span>
                        <ul v-if="cohort && cohort.price !== null && cohort.installments.length" class="m-0 flex list-none flex-col gap-1 p-0 text-[12px]">
                            <li v-for="p in cohort.installments" :key="p.key" class="flex justify-between gap-2"><span class="muted">{{ p.label }}</span><b class="font-medium">{{ p.amount_label }}</b></li>
                        </ul>
                        <span class="text-[12px] muted">Paiement en une ou plusieurs fois selon l’échéancier défini pour la cohorte.</span>

                        <div v-if="cohorts.length" class="field">
                            <label for="cohorte">Cohorte</label>
                            <select id="cohorte" class="select" :value="selected ?? ''" @change="selectCohort">
                                <option v-for="c in cohorts" :key="c.ulid" :value="c.ulid">{{ c.name }} · {{ formatDay(c.starts_on, { day: 'numeric', month: 'short' }) }} – {{ formatDay(c.ends_on, { day: 'numeric', month: 'short', year: 'numeric' }) }}</option>
                            </select>
                            <span v-if="cohort" class="help">{{ seatsLabel }}<template v-if="cohort.enrollment_deadline"> · inscriptions jusqu’au {{ formatDay(cohort.enrollment_deadline, { day: 'numeric', month: 'long' }) }}</template></span>
                        </div>

                        <template v-if="cohort && cohort.purchasable && hasCart">
                            <button type="button" class="btn btn-gold" :disabled="cartForm.processing" @click="enroll">S’inscrire à la cohorte</button>
                        </template>
                        <template v-else-if="cohort && cohort.purchasable">
                            <a :href="waHref" target="_blank" rel="noopener" class="btn btn-gold">S’inscrire à la cohorte</a>
                            <span class="text-xs muted">Le paiement en ligne arrive bientôt : l’équipe finalise votre inscription sur WhatsApp.</span>
                        </template>
                        <p v-else-if="cohort?.block_reason" class="rounded-xl bg-white p-3 text-[12px]" role="status">{{ cohort.block_reason }}</p>
                        <a :href="waHref" target="_blank" rel="noopener" class="btn btn-navy"><MessageCircle class="size-4" aria-hidden="true" /> Question sur WhatsApp</a>

                        <ul v-if="cohort" class="m-0 list-none p-0 text-sm">
                            <li class="flex justify-between border-b border-navy-100 py-2.5"><span class="flex gap-2"><Clock class="size-4" aria-hidden="true" /> Durée</span><b class="font-medium">{{ weeks }} semaines</b></li>
                            <li class="flex justify-between border-b border-navy-100 py-2.5"><span class="flex gap-2"><Video class="size-4" aria-hidden="true" /> Direct</span><b class="font-medium">{{ liveSessions.length }} séances</b></li>
                            <li class="flex justify-between border-b border-navy-100 py-2.5"><span class="flex gap-2"><PlayCircle class="size-4" aria-hidden="true" /> Replays</span><b class="font-medium">Accès {{ cohort.recording_access_label.toLowerCase() }}</b></li>
                            <li class="flex justify-between py-2.5"><span class="flex gap-2"><Award class="size-4" aria-hidden="true" /> Certificat</span><b class="font-medium">Oui, vérifiable</b></li>
                        </ul>

                        <div v-if="cohort" class="card flex items-center gap-3.5 p-4">
                            <img :src="cohort.qr_svg" alt="QR code d’inscription à la cohorte" width="84" height="84" class="size-[84px] flex-none rounded-[10px] border-2 border-navy" loading="lazy" />
                            <span class="text-[12px]">
                                <b class="flex items-center gap-1.5"><QrCode class="size-4" aria-hidden="true" /> Inscription par QR code</b>
                                <span class="muted">Le même code figure sur l’affiche de la cohorte.</span><br />
                                <span class="break-all">{{ cohort.short_url.replace(/^https?:\/\//, '') }}</span>
                            </span>
                        </div>
                        <span class="text-center text-xs muted">Vous inscrivez une équipe ? <Link v-if="route().has('quote.create')" :href="route('quote.create')">Tarif de groupe</Link><a v-else :href="whatsappLink(site.whatsapp, `Bonjour, je souhaite un tarif de groupe pour le certificat « ${programme.title} ».`)" target="_blank" rel="noopener">Tarif de groupe</a></span>
                    </div>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
