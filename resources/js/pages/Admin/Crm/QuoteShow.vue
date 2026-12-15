<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { Link, useForm } from '@inertiajs/vue3';
import { FileDown, Pencil, Send } from 'lucide-vue-next';

/** Fiche d'un devis : lignes, envoi, lien public, décision du client. */
const props = defineProps<{
    quote: {
        id: string; number: string; title: string; organization: string; status: string; status_label: string; tone: string; total: number; subtotal: number; tax: number; tax_rate_bp: number;
        valid_until: string; terms: string | null; sent_at: string | null; decided_at: string | null; decided_by: string | null; decided_ip: string | null; refusal_reason: string | null;
        public_url: string | null; request_id: string | null;
        lines: { description: string; quantity: number; unit_price: number; discount_percent: number; total: number }[];
    };
    recipient: string | null;
}>();
const { can, hasRole } = useShared();
const canManage = hasRole('super-admin') || can('crm.quote.manage');
const send = useForm({ email: props.recipient ?? '' });
</script>

<template>
    <AppLayout space="admin" :title="`Devis ${quote.number}`" active="quotes">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div><Link :href="route('admin.crm.quotes.index')" class="text-xs">Tous les devis</Link><h2 class="text-2xl font-bold">{{ quote.number }} <span class="chip ml-2 align-middle" :class="quote.tone">{{ quote.status_label }}</span></h2><p class="muted">{{ quote.organization }} · {{ quote.title }}</p></div>
                <div class="flex flex-wrap gap-2">
                    <a :href="route('admin.crm.quotes.pdf', quote.id)" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><FileDown class="size-3.5" aria-hidden="true" /> PDF</a>
                    <Link v-if="canManage && quote.status === 'draft'" :href="route('admin.crm.quotes.edit', quote.id)" class="btn btn-ghost btn-sm"><Pencil class="size-3.5" aria-hidden="true" /> Modifier</Link>
                    <Link v-if="quote.request_id" :href="route('admin.pages.quotes.show', quote.request_id)" class="btn btn-ghost btn-sm">Voir la demande</Link>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="tbl min-w-[640px] bg-white">
                    <thead><tr><th scope="col">Désignation</th><th scope="col">Qté</th><th scope="col">Prix unitaire HT</th><th scope="col">Remise</th><th scope="col">Total HT</th></tr></thead>
                    <tbody>
                        <tr v-for="(l, i) in quote.lines" :key="i"><td>{{ l.description }}</td><td>{{ l.quantity }}</td><td>{{ formatFcfa(l.unit_price) }}</td><td>{{ l.discount_percent }} %</td><td>{{ formatFcfa(l.total) }}</td></tr>
                    </tbody>
                </table>
            </div>
            <dl class="ml-auto grid grid-cols-[auto_auto] gap-x-6 text-sm">
                <dt>Total HT</dt><dd class="text-right">{{ formatFcfa(quote.subtotal) }}</dd>
                <dt>Taxe ({{ quote.tax_rate_bp / 100 }} %)</dt><dd class="text-right">{{ formatFcfa(quote.tax) }}</dd>
                <dt class="font-bold">Total à payer</dt><dd class="text-right font-bold">{{ formatFcfa(quote.total) }}</dd>
            </dl>
            <p class="muted text-sm">Valable jusqu’au {{ formatDate(quote.valid_until) }}.</p>

            <section v-if="quote.decided_at" class="soft p-4 text-sm" aria-label="Décision du client">
                <b>{{ quote.status === 'accepted' ? 'Accepté' : 'Refusé' }}</b> le {{ formatDate(quote.decided_at, { dateStyle: 'long', timeStyle: 'short' }) }}
                <template v-if="quote.decided_by"> par {{ quote.decided_by }}</template> (IP {{ quote.decided_ip }}).
                <p v-if="quote.refusal_reason">Motif : {{ quote.refusal_reason }}</p>
            </section>

            <section v-if="canManage && ['draft', 'sent'].includes(quote.status)" class="card flex flex-col gap-3 p-5" aria-labelledby="h-send">
                <h3 id="h-send" class="text-lg font-semibold">{{ quote.status === 'draft' ? 'Envoyer le devis' : 'Renvoyer le devis' }}</h3>
                <form class="flex flex-wrap items-end gap-2" @submit.prevent="send.post(route('admin.crm.quotes.send', quote.id), { preserveScroll: true })">
                    <div class="field"><label for="to">E-mail du destinataire</label><input id="to" v-model="send.email" type="email" class="input w-72" required /><p v-if="send.errors.email" class="err-t">{{ send.errors.email }}</p></div>
                    <button type="submit" class="btn btn-navy btn-sm" :disabled="send.processing"><Send class="size-3.5" aria-hidden="true" /> Envoyer</button>
                </form>
                <p v-if="quote.public_url" class="text-xs muted">Lien de consultation : <a :href="quote.public_url" target="_blank" rel="noopener">{{ quote.public_url }}</a></p>
            </section>
        </div>
    </AppLayout>
</template>