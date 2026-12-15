<script setup lang="ts">
import QuoteTabs from '@/components/site/admin/QuoteTabs.vue';
import FieldError from '@/components/site/admin/FieldError.vue';
import { statusChip } from '@/components/site/admin/status';
import { useCanManage } from '@/components/site/admin/useCanManage';
import AppLayout from '@/layouts/AppLayout.vue';
import { useShared } from '@/composables/useShared';
import { formatDate, formatFcfa, whatsappLink } from '@/lib/format';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, FilePlus2, Mail, MessageCircle } from 'lucide-vue-next';

/** Fiche d'une demande de devis (CRM-01). */
interface Quote {
    id: string; reference: string; status: string; status_label: string; organization_name: string; organization_type: string; location: string;
    participants: number; sites: number; needs: string[]; formula_slug: string | null; items: string[]; objectives: string | null; calendar_constraints: string | null;
    contact_name: string; contact_role: string; contact_phone: string; contact_email: string; meeting_mode: string; meeting_at: string | null;
    internal_notes: string | null; source: string; created_at: string | null;
}
interface Priced { id: string; number: string; status: string; total: number; refusal_reason: string | null }
const props = defineProps<{ quote: Quote; statuses: { value: string; label: string }[]; priced: Priced[] }>();
const { can, hasRole, page } = useShared();
const canPrice = (hasRole('super-admin') || can('crm.quote.manage')) && !page.props.hiddenRoutes.includes('admin.crm.quotes.prepare');
const PRICED: Record<string, [string, string]> = { draft: ['Brouillon', 'c-mute'], sent: ['Envoyé', 'c-info'], accepted: ['Accepté', 'c-ok'], refused: ['Refusé', 'c-err'], expired: ['Expiré', 'c-warn'] };
const canManage = useCanManage();
const form = useForm({ status: props.quote.status, internal_notes: props.quote.internal_notes ?? '' });
const save = () => form.put(route('admin.pages.quotes.update', props.quote.id), { preserveScroll: true });
</script>

<template>
    <AppLayout space="admin" :title="`Devis ${quote.reference}`" active="quotes">
        <QuoteTabs current="requests" />
        <Link :href="route('admin.pages.quotes.index')" class="mb-4 inline-flex items-center gap-1.5 text-sm"><ArrowLeft class="size-4" aria-hidden="true" /> Toutes les demandes</Link>
        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
            <div class="flex flex-col gap-4">
                <section class="card p-6">
                    <div class="mb-4 flex flex-wrap items-center gap-2"><h2 class="text-lg font-semibold">1. Organisation</h2><span class="chip" :class="statusChip(quote.status)">{{ quote.status_label }}</span></div>
                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="muted">Nom</dt><dd class="font-medium">{{ quote.organization_name }}</dd></div>
                        <div><dt class="muted">Type</dt><dd>{{ quote.organization_type }}</dd></div>
                        <div><dt class="muted">Pays et ville</dt><dd>{{ quote.location }}</dd></div>
                        <div><dt class="muted">Personnes à former · sites</dt><dd>{{ quote.participants }} · {{ quote.sites }}</dd></div>
                    </dl>
                </section>
                <section class="card p-6">
                    <h2 class="mb-4 text-lg font-semibold">2. Besoins</h2>
                    <ul class="mb-3 flex flex-wrap gap-2"><li v-for="n in quote.needs" :key="n" class="tag">{{ n }}</li></ul>
                    <dl class="grid gap-3 text-sm">
                        <div v-if="quote.formula_slug"><dt class="muted">Formule choisie</dt><dd>{{ quote.formula_slug }}</dd></div>
                        <div v-if="quote.items.length"><dt class="muted">Modules choisis</dt><dd>{{ quote.items.join(', ') }}</dd></div>
                        <div><dt class="muted">Objectifs</dt><dd class="whitespace-pre-line">{{ quote.objectives || '—' }}</dd></div>
                        <div><dt class="muted">Contraintes de calendrier</dt><dd>{{ quote.calendar_constraints || '—' }}</dd></div>
                    </dl>
                </section>
                <section class="card p-6">
                    <h2 class="mb-4 text-lg font-semibold">3. Contact</h2>
                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div><dt class="muted">Nom</dt><dd class="font-medium">{{ quote.contact_name }}</dd></div>
                        <div><dt class="muted">Fonction</dt><dd>{{ quote.contact_role }}</dd></div>
                        <div><dt class="muted">WhatsApp</dt><dd>{{ quote.contact_phone }}</dd></div>
                        <div><dt class="muted">E-mail</dt><dd>{{ quote.contact_email }}</dd></div>
                    </dl>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <a :href="whatsappLink(quote.contact_phone, `Bonjour ${quote.contact_name}, merci pour votre demande de devis ${quote.reference}. `)" target="_blank" rel="noopener" class="btn btn-navy btn-sm"><MessageCircle class="size-4" aria-hidden="true" /> WhatsApp</a>
                        <a :href="`mailto:${quote.contact_email}?subject=${encodeURIComponent('Votre demande de devis ' + quote.reference)}`" class="btn btn-ghost btn-sm"><Mail class="size-4" aria-hidden="true" /> E-mail</a>
                    </div>
                </section>
                <section class="card p-6">
                    <h2 class="mb-2 text-lg font-semibold">4. Entretien de cadrage offert</h2>
                    <p class="text-sm">{{ quote.meeting_mode === 'onsite' ? 'Dans les locaux du client' : 'En ligne' }} · créneau souhaité : <b>{{ formatDate(quote.meeting_at, { dateStyle: 'full', timeStyle: 'short' }) }}</b> (à confirmer au client)</p>
                    <p class="mt-2 text-[12px] muted">Reçue le {{ formatDate(quote.created_at, { dateStyle: 'long', timeStyle: 'short' }) }} · source : {{ quote.source }}</p>
                </section>
            </div>
            <div class="flex flex-col gap-4 self-start">
            <section v-if="canPrice || priced.length" class="card flex flex-col gap-3 p-5" aria-labelledby="h-priced">
                <h2 id="h-priced" class="text-lg font-semibold">Devis chiffré</h2>
                <p v-if="!priced.length" class="text-sm muted">Après l’entretien de cadrage, chiffrez le devis puis envoyez-le : le client l’accepte ou le refuse en ligne.</p>
                <Link v-for="p in priced" :key="p.id" :href="route('admin.crm.quotes.show', p.id)" class="flex flex-wrap items-center justify-between gap-2 rounded-card border border-line p-3 text-sm text-ink no-underline hover:border-gold">
                    <b>{{ p.number }}</b><span class="chip" :class="PRICED[p.status]?.[1]">{{ PRICED[p.status]?.[0] ?? p.status }}</span><span class="w-full muted">{{ formatFcfa(p.total) }}</span>
                    <span v-if="p.refusal_reason" class="w-full text-[12px] text-err">Motif : {{ p.refusal_reason }}</span>
                </Link>
                <Link v-if="canPrice" :href="route('admin.crm.quotes.prepare', quote.id)" class="btn btn-gold"><FilePlus2 class="size-4" aria-hidden="true" /> {{ priced.some((p) => p.status === 'draft') ? 'Continuer le brouillon' : priced.length ? 'Préparer un autre devis' : 'Préparer le devis' }}</Link>
            </section>
            <form v-if="canManage" class="card flex flex-col gap-4 p-5" @submit.prevent="save">
                <div class="field"><label for="q-status">Statut</label><select id="q-status" v-model="form.status" class="select"><option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option></select><FieldError :message="form.errors.status" /></div>
                <div class="field"><label for="q-notes">Notes internes</label><textarea id="q-notes" v-model="form.internal_notes" class="textarea" /><FieldError :message="form.errors.internal_notes" /></div>
                <button type="submit" class="btn btn-navy" :disabled="form.processing">Mettre à jour</button>
            </form>
            </div>
        </div>
    </AppLayout>
</template>
