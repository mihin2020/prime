<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { Link, router } from '@inertiajs/vue3';

/** Espace apprenant : mon abonnement (état, règlements, annulation). */
interface PaymentRow { id: number; amount: number; kind: string; period_start: string; period_end: string; refunded: boolean }
interface SubRow {
    ulid: string; plan: string; period_label: string; price: number; status_label: string; status_tone: string;
    has_access: boolean; period_end: string; access_until: string; trial_ends_at: string | null; auto_renew: boolean; cancellable: boolean;
    payments: PaymentRow[];
}

defineProps<{ subscriptions: SubRow[] }>();

const kindLabel = (k: string) => ({ initial: 'Souscription', trial: 'Essai', renewal: 'Renouvellement' })[k] ?? k;
function cancel(s: SubRow) {
    if (confirm('Annuler cet abonnement ? Votre accès reste ouvert jusqu’à la fin de la période payée.')) {
        router.post(route('apprenant.subscription.cancel', s.ulid), {}, { preserveScroll: true });
    }
}
</script>

<template>
    <AppLayout space="apprenant" title="Mon abonnement" active="subscription">
        <div class="flex flex-col gap-6">
            <div v-if="!subscriptions.length" class="card flex flex-col items-start gap-3 p-6">
                <p class="muted">Vous n’avez aucun abonnement.</p>
                <Link :href="route('abonnements.index')" class="btn btn-gold btn-sm">Voir les formules</Link>
            </div>
            <section v-for="s in subscriptions" :key="s.ulid" class="card flex flex-col gap-4 p-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-navy">{{ s.plan }} <span class="text-xs font-medium muted">({{ s.period_label }}, {{ formatFcfa(s.price) }})</span></h2>
                        <p class="text-sm muted">
                            <template v-if="s.status_label === 'Annulé'">Accès jusqu’au {{ formatDate(s.period_end) }}.</template>
                            <template v-else-if="s.has_access">Période en cours jusqu’au {{ formatDate(s.period_end) }}<span v-if="s.auto_renew"> · reconduction à régler à l’échéance</span>.</template>
                            <template v-else>Accès terminé le {{ formatDate(s.access_until) }}.</template>
                        </p>
                    </div>
                    <span class="chip" :class="s.status_tone">{{ s.status_label }}</span>
                </div>
                <p v-if="s.trial_ends_at && s.status_label === 'Essai'" class="help">Essai gratuit jusqu’au {{ formatDate(s.trial_ends_at) }}.</p>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[520px] bg-white">
                        <thead><tr><th scope="col">Règlement</th><th scope="col">Période</th><th scope="col">Montant</th></tr></thead>
                        <tbody>
                            <tr v-for="p in s.payments" :key="p.id">
                                <td>{{ kindLabel(p.kind) }}<span v-if="p.refunded" class="chip c-err ml-2">Remboursé</span></td>
                                <td>{{ formatDate(p.period_start, { dateStyle: 'medium' }) }} – {{ formatDate(p.period_end, { dateStyle: 'medium' }) }}</td>
                                <td>{{ formatFcfa(p.amount) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link :href="route().has('apprenant.orders') ? route('apprenant.orders') : '#'" class="btn btn-ghost btn-sm">Factures</Link>
                    <Link v-if="!s.has_access || s.status_label === 'En retard'" :href="route('abonnements.index')" class="btn btn-gold btn-sm">Renouveler</Link>
                    <button v-if="s.cancellable" type="button" class="btn btn-ghost btn-sm" @click="cancel(s)">Annuler l’abonnement</button>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
