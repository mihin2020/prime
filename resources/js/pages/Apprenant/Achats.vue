<script setup lang="ts">
import PaymentMethodPicker, { type CheckoutMethod } from '@/components/commerce/PaymentMethodPicker.vue';
import StatusChip from '@/components/commerce/StatusChip.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { router, useForm } from '@inertiajs/vue3';
import { CalendarClock, FileText, X } from 'lucide-vue-next';
import { ref } from 'vue';

interface InvoiceRow {
    ulid: string;
    number: string;
    type: string;
    type_label: string;
    url: string;
}
interface OrderRow {
    ulid: string;
    reference: string;
    content: string;
    created_at: string;
    total: number;
    status: string;
    status_label: string;
    status_tone: string;
    invoices: InvoiceRow[];
}
interface InstallmentRow {
    ulid: string;
    label: string;
    amount: number;
    due_date: string;
    overdue: boolean;
    order_reference: string;
    in_review: boolean;
    open_payment: string | null;
}

const props = defineProps<{
    year: number;
    years: number[];
    kpis: { paid: number; orders: number; in_review: number };
    orders: OrderRow[];
    installments: InstallmentRow[];
    methods: CheckoutMethod[];
    phone: string | null;
}>();

const paying = ref<InstallmentRow | null>(null);
const form = useForm({ payment_method: props.methods[0]?.key ?? '', phone: props.phone ?? '' });

function changeYear(e: Event) {
    router.get(route('apprenant.orders'), { annee: (e.target as HTMLSelectElement).value }, { preserveState: true });
}
function pay() {
    if (!paying.value) return;
    form.post(route('apprenant.installments.pay', paying.value.ulid));
}
</script>

<template>
    <AppLayout space="apprenant" title="Achats et factures" active="orders">
        <div class="flex flex-col gap-6">
            <div class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-[18px]">
                <div class="kpi"><span class="text-[12px] muted">Total payé en {{ year }}</span><b>{{ formatFcfa(kpis.paid) }}</b></div>
                <div class="kpi"><span class="text-[12px] muted">Commandes</span><b>{{ kpis.orders }}</b></div>
                <div class="kpi" :class="{ 'border-[#F2D2A9] bg-[#FEF8F0]': kpis.in_review }">
                    <span class="text-[12px] muted">En attente de validation</span><b>{{ kpis.in_review }}</b>
                    <span v-if="kpis.in_review" class="chip c-warn self-start">Virement en cours de vérification</span>
                </div>
            </div>

            <section v-if="installments.length" class="card flex flex-col gap-3.5 p-[22px]" aria-labelledby="ech-title">
                <h2 id="ech-title" class="text-lg font-semibold">Échéances à payer</h2>
                <ul class="m-0 flex list-none flex-col gap-3 p-0">
                    <li v-for="i in installments" :key="i.ulid" class="flex flex-wrap items-center gap-4 rounded-xl border border-gold-100 bg-gold-50 p-4">
                        <CalendarClock class="size-5 text-gold-700" aria-hidden="true" />
                        <span class="min-w-[180px] flex-1 text-sm">
                            <b>{{ i.label }}</b> · commande {{ i.order_reference }}<br />
                            <span class="text-xs" :class="i.overdue ? 'font-semibold text-err' : 'muted'">{{ i.overdue ? 'En retard depuis le' : 'Avant le' }} {{ formatDate(i.due_date) }}</span>
                        </span>
                        <b class="text-lg text-navy">{{ formatFcfa(i.amount) }}</b>
                        <span v-if="i.in_review" class="chip c-warn">Virement en vérification</span>
                        <template v-else>
                            <a v-if="i.open_payment" :href="i.open_payment" class="btn btn-ghost btn-sm">Reprendre</a>
                            <button type="button" class="btn btn-navy btn-sm" @click="paying = i">Payer l’échéance</button>
                        </template>
                    </li>
                </ul>
            </section>

            <section class="card flex flex-col gap-3.5 p-[22px]" aria-labelledby="cmd-title">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="cmd-title" class="text-lg font-semibold">Mes commandes</h2>
                    <select class="select min-h-[38px] w-[140px] rounded-full" aria-label="Année" :value="year" @change="changeYear">
                        <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
                    </select>
                </div>
                <p v-if="!orders.length" class="m-0 py-6 text-center text-sm muted">Aucune commande en {{ year }}.</p>
                <div v-else class="overflow-x-auto">
                    <table class="tbl min-w-[820px]">
                        <thead>
                            <tr>
                                <th scope="col" class="w-[18%]">N° de commande</th>
                                <th scope="col" class="w-[30%]">Contenu</th>
                                <th scope="col" class="w-[14%]">Date</th>
                                <th scope="col" class="w-[14%]">Montant</th>
                                <th scope="col" class="w-[12%]">Statut</th>
                                <th scope="col" class="w-[12%]">Facture</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="o in orders" :key="o.ulid">
                                <td><b>{{ o.reference }}</b></td>
                                <td>{{ o.content }}</td>
                                <td>{{ formatDate(o.created_at, { dateStyle: 'medium' }) }}</td>
                                <td>{{ formatFcfa(o.total) }}</td>
                                <td><StatusChip v-if="o.total > 0" :label="o.status_label" :tone="o.status_tone" /><span v-else class="chip c-mute">Gratuite</span></td>
                                <td>
                                    <span v-if="!o.invoices.length" class="text-[12px] muted">{{ o.status === 'awaiting_proof' ? 'Après validation' : '—' }}</span>
                                    <a v-for="inv in o.invoices" :key="inv.ulid" :href="inv.url" class="flex items-center gap-1.5 text-[12px]" :title="`${inv.type_label} ${inv.number}`">
                                        <FileText class="size-3.5" aria-hidden="true" /> {{ inv.type === 'credit_note' ? 'Avoir' : 'PDF' }}<span class="sr-only"> {{ inv.number }}</span>
                                    </a>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div v-if="paying" class="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/40 p-4" role="dialog" aria-modal="true" aria-labelledby="pay-title">
            <form class="modal w-full max-w-lg" @submit.prevent="pay">
                <div class="flex items-center justify-between">
                    <h2 id="pay-title" class="text-lg font-semibold">Payer {{ formatFcfa(paying.amount) }}</h2>
                    <button type="button" class="icon-btn" aria-label="Fermer" @click="paying = null"><X class="size-4" aria-hidden="true" /></button>
                </div>
                <p class="m-0 text-sm muted">{{ paying.label }} · commande {{ paying.order_reference }}</p>
                <PaymentMethodPicker v-model:method="form.payment_method" v-model:phone="form.phone" :methods="methods" id-prefix="ech" :phone-error="form.errors.phone" :method-error="form.errors.payment_method" />
                <span v-if="(form.errors as Record<string, string>).installment" class="err-t">{{ (form.errors as Record<string, string>).installment }}</span>
                <div class="flex justify-end gap-2.5">
                    <button type="button" class="btn btn-ghost btn-sm" @click="paying = null">Annuler</button>
                    <button type="submit" class="btn btn-gold btn-sm" :disabled="form.processing">Continuer</button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
