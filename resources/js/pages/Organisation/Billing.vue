<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { Download, ExternalLink } from 'lucide-vue-next';

/** Devis, commandes et factures de l'organisation (maquette OrgFactures). */
defineProps<{
    organization: string;
    orders: { id: string; reference: string | null; status: string; total: number; paid: number; created_at: string }[];
    invoices: { id: string; number: string; type: string; total: number; issued_at: string; url: string | null }[];
    quotes: { number: string; title: string; status: string; total: number; valid_until: string; url: string }[];
}>();
const quoteLabels: Record<string, string> = { sent: 'À valider', accepted: 'Accepté', refused: 'Refusé', expired: 'Expiré' };
</script>

<template>
    <AppLayout space="organisation" title="Devis et factures" active="billing">
        <div class="flex flex-col gap-6">
            <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-q">
                <h2 id="h-q" class="text-lg font-semibold">Devis</h2>
                <div class="overflow-x-auto"><table class="tbl min-w-[560px]">
                    <thead><tr><th scope="col">Devis</th><th scope="col">Montant</th><th scope="col">Validité</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Consulter</span></th></tr></thead>
                    <tbody>
                        <tr v-if="!quotes.length"><td colspan="5" class="text-center muted">Aucun devis.</td></tr>
                        <tr v-for="q in quotes" :key="q.number"><td><b>{{ q.number }}</b><br /><span class="text-xs muted">{{ q.title }}</span></td><td>{{ formatFcfa(q.total) }}</td><td>{{ formatDate(q.valid_until, { dateStyle: 'medium' }) }}</td><td><span class="chip" :class="q.status === 'accepted' ? 'c-ok' : q.status === 'sent' ? 'c-info' : 'c-mute'">{{ quoteLabels[q.status] ?? q.status }}</span></td>
                            <td class="text-right"><a :href="q.url" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><ExternalLink class="size-3.5" aria-hidden="true" /> Consulter</a></td></tr>
                    </tbody></table></div>
            </section>
            <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-o">
                <h2 id="h-o" class="text-lg font-semibold">Commandes</h2>
                <div class="overflow-x-auto"><table class="tbl min-w-[560px]">
                    <thead><tr><th scope="col">Référence</th><th scope="col">Date</th><th scope="col">Total</th><th scope="col">Réglé</th><th scope="col">Statut</th></tr></thead>
                    <tbody>
                        <tr v-if="!orders.length"><td colspan="5" class="text-center muted">Aucune commande.</td></tr>
                        <tr v-for="o in orders" :key="o.id"><td>{{ o.reference ?? o.id }}</td><td>{{ formatDate(o.created_at, { dateStyle: 'medium' }) }}</td><td>{{ formatFcfa(o.total) }}</td><td>{{ formatFcfa(o.paid) }}</td><td><span class="chip c-mute">{{ o.status }}</span></td></tr>
                    </tbody></table></div>
            </section>
            <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-i">
                <h2 id="h-i" class="text-lg font-semibold">Factures</h2>
                <ul class="flex flex-col gap-2 text-sm">
                    <li v-if="!invoices.length" class="muted">Aucune facture.</li>
                    <li v-for="i in invoices" :key="i.id" class="flex items-center justify-between gap-2"><span>{{ i.number }} · {{ formatDate(i.issued_at, { dateStyle: 'medium' }) }} · {{ formatFcfa(i.total) }}</span>
                        <a v-if="i.url" :href="i.url" class="btn btn-ghost btn-sm" :aria-label="`Télécharger la facture ${i.number}`"><Download class="size-3.5" aria-hidden="true" /> PDF</a></li>
                </ul>
            </section>
        </div>
    </AppLayout>
</template>