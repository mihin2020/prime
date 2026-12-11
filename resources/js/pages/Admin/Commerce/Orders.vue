<script setup lang="ts">
import StatusChip from '@/components/commerce/StatusChip.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import type { Paginated } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Banknote, Check, Download, ExternalLink, FileText, Search, Undo2, X } from 'lucide-vue-next';
import { computed, reactive, ref, watch } from 'vue';

interface OrderRow {
    ulid: string;
    reference: string;
    customer: string;
    method: string;
    total: number;
    status: string;
    status_label: string;
    status_tone: string;
    created_at: string;
}
interface InstallmentRow {
    ulid: string;
    label: string;
    amount: number;
    due_date: string;
    status: string;
    status_label: string;
    overdue: boolean;
    order_ulid?: string;
    order_reference?: string;
    customer?: string;
}
interface PaymentRow {
    ulid: string;
    reference: string;
    method: string;
    amount: number;
    status: string;
    status_label: string;
    status_tone: string;
    failure_reason: string | null;
    receipt_number: string | null;
    created_at: string;
    phone: string | null;
    proof: { name: string; mime: string; size: number; url: string; submitted_at: string } | null;
    reviewable: boolean;
    review_note: string | null;
    reviewer: string | null;
    overpayment: boolean;
}
interface OrderDetail extends OrderRow {
    content: string;
    paid: number;
    refunded: number;
    balance: number;
    refundable: number;
    subtotal: number;
    discount: number;
    coupon_code: string | null;
    tax: number;
    plan: string;
    billing: { name: string; organization: string | null; ifu: string | null; address: string; city: string; country: string };
    customer: never;
    items: { id: number; title: string; quantity: number; total: number; revoked: boolean }[];
    installments: InstallmentRow[];
    payments: PaymentRow[];
    invoices: { ulid: string; number: string; type_label: string; total: number; url: string }[];
    refunds: { amount: number; reason: string; driver_status: string; created_at: string }[];
}
interface Gateway {
    key: string;
    label: string;
    enabled: boolean;
    mode: string;
    has_api_key: boolean;
    webhooks: boolean;
    fields: { key: string; label: string; value: string }[];
    last_event: { at: string; outcome: string } | null;
}

const props = defineProps<{
    tab: string;
    search: string;
    orders: Paginated<OrderRow> | null;
    installments: Paginated<InstallmentRow> | null;
    selected: (Omit<OrderDetail, 'customer'> & { customer: { name: string; email: string; phone: string | null } }) | null;
    counts: Record<string, number>;
    receivables: { overdue: number; upcoming: number };
    gateways: Gateway[];
    can: { manage: boolean; refund: boolean; gateways: boolean };
}>();

const tabs = computed(() => [
    { key: 'toutes', label: 'Toutes' },
    { key: 'a-valider', label: `À valider (${props.counts['a-valider'] ?? 0})` },
    { key: 'payees', label: 'Payées' },
    { key: 'echeances', label: `Échéances (${props.counts.echeances ?? 0})` },
    { key: 'remboursees', label: 'Remboursées' },
    { key: 'echouees', label: 'Échouées' },
]);
const q = ref(props.search);

function go(params: Record<string, string | undefined>) {
    router.get(route('admin.orders.index'), { onglet: props.tab, q: q.value || undefined, ...params }, { preserveState: true, preserveScroll: true });
}
function open(ulid: string) {
    go({ commande: ulid });
}

const notes = reactive<Record<string, string>>({});
const review = useForm({ note: '' });
function approve(p: PaymentRow) {
    review.note = notes[p.ulid] ?? '';
    review.post(route('admin.payments.approve', p.ulid), { preserveScroll: true });
}
function reject(p: PaymentRow) {
    review.note = notes[p.ulid] ?? '';
    review.post(route('admin.payments.reject', p.ulid), { preserveScroll: true });
}

const cashForm = useForm({ installment: '', note: '' });
function cash(i: InstallmentRow) {
    if (!props.selected || !confirm(`Enregistrer un encaissement en espèces de ${formatFcfa(i.amount)} ?`)) return;
    cashForm.installment = i.ulid;
    cashForm.post(route('admin.orders.cash', props.selected.ulid), { preserveScroll: true });
}
function cancelOrder() {
    if (!props.selected || !confirm('Annuler cette commande ? Aucun paiement n’a été reçu.')) return;
    router.post(route('admin.orders.cancel', props.selected.ulid), {}, { preserveScroll: true });
}

const editing = ref<string | null>(null);
const gwForm = useForm<{ enabled: boolean; mode: string; api_key: string; fields: Record<string, string> }>({ enabled: false, mode: 'test', api_key: '', fields: {} });
function editGateway(g: Gateway) {
    editing.value = g.key;
    gwForm.enabled = g.enabled;
    gwForm.mode = g.mode;
    gwForm.api_key = '';
    gwForm.fields = Object.fromEntries(g.fields.map((f) => [f.key, f.value ?? '']));
}
function saveGateway(g: Gateway) {
    gwForm.put(route('admin.payment-methods.update', g.key), { preserveScroll: true, onSuccess: () => (editing.value = null) });
}
watch(
    () => props.selected?.ulid,
    () => review.clearErrors(),
);
const isImage = (mime: string) => mime.startsWith('image/');
</script>

<template>
    <AppLayout space="admin" title="Commandes et paiements" active="orders">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="tabs flex-wrap" aria-label="Statut">
                    <Link v-for="t in tabs" :key="t.key" :href="route('admin.orders.index', { onglet: t.key })" :class="{ on: tab === t.key }" :aria-current="tab === t.key ? 'page' : undefined" preserve-scroll>{{ t.label }}</Link>
                </nav>
                <div class="flex flex-wrap gap-2.5">
                    <form class="flex gap-2" role="search" @submit.prevent="go({})">
                        <label for="q" class="sr-only">Rechercher une commande</label>
                        <input id="q" v-model="q" class="input pill min-h-[38px] w-[220px]" placeholder="Référence, client, facture" />
                        <button type="submit" class="icon-btn" aria-label="Rechercher"><Search class="size-4" aria-hidden="true" /></button>
                    </form>
                    <a :href="route('admin.orders.export')" class="btn btn-ghost btn-sm"><Download class="size-4" aria-hidden="true" /> Export comptable</a>
                </div>
            </div>

            <div v-if="tab === 'echeances'" class="grid grid-cols-[repeat(auto-fit,minmax(220px,1fr))] gap-[18px]">
                <div class="kpi border-[#F5C2BC] bg-[#FFF7F6]"><span class="text-[13px] muted">Impayés (échéances dépassées)</span><b>{{ formatFcfa(receivables.overdue) }}</b></div>
                <div class="kpi"><span class="text-[13px] muted">À encaisser sous 30 jours</span><b>{{ formatFcfa(receivables.upcoming) }}</b></div>
            </div>

            <div class="flex flex-wrap items-start gap-6">
                <div class="min-w-0 flex-[2_1_600px] overflow-x-auto">
                    <table v-if="orders" class="tbl min-w-[760px] bg-white">
                        <thead>
                            <tr>
                                <th scope="col" class="w-[18%]">Commande</th>
                                <th scope="col" class="w-[24%]">Client</th>
                                <th scope="col" class="w-[16%]">Moyen</th>
                                <th scope="col" class="w-[16%]">Montant</th>
                                <th scope="col" class="w-[14%]">Statut</th>
                                <th scope="col" class="w-[12%]">Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="o in orders.data" :key="o.ulid" class="cursor-pointer hover:bg-navy-50" :class="{ 'bg-navy-50': selected?.ulid === o.ulid }" @click="open(o.ulid)">
                                <td><button type="button" class="font-semibold text-ink" @click.stop="open(o.ulid)">{{ o.reference }}</button></td>
                                <td>{{ o.customer }}</td>
                                <td>{{ o.method }}</td>
                                <td>{{ formatFcfa(o.total) }}</td>
                                <td><StatusChip :label="o.status_label" :tone="o.status_tone" /></td>
                                <td>{{ formatDate(o.created_at, { day: 'numeric', month: 'short' }) }}</td>
                            </tr>
                            <tr v-if="!orders.data.length"><td colspan="6" class="py-8 text-center muted">Aucune commande.</td></tr>
                        </tbody>
                    </table>

                    <table v-if="installments" class="tbl min-w-[760px] bg-white">
                        <thead>
                            <tr>
                                <th scope="col">Échéance</th>
                                <th scope="col">Commande</th>
                                <th scope="col">Client</th>
                                <th scope="col">Montant</th>
                                <th scope="col">Date limite</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="i in installments.data" :key="i.ulid" class="cursor-pointer hover:bg-navy-50" @click="i.order_ulid && open(i.order_ulid)">
                                <td>{{ i.label }}</td>
                                <td><b>{{ i.order_reference }}</b></td>
                                <td>{{ i.customer }}</td>
                                <td>{{ formatFcfa(i.amount) }}</td>
                                <td><span :class="i.overdue ? 'chip c-err' : ''">{{ formatDate(i.due_date, { dateStyle: 'medium' }) }}</span></td>
                            </tr>
                            <tr v-if="!installments.data.length"><td colspan="5" class="py-8 text-center muted">Aucune échéance en attente.</td></tr>
                        </tbody>
                    </table>

                    <nav v-if="(orders ?? installments) && (orders ?? installments)!.last_page > 1" class="mt-4 flex flex-wrap gap-1.5" aria-label="Pagination">
                        <template v-for="l in (orders ?? installments)!.links" :key="l.label">
                            <Link v-if="l.url" :href="l.url" class="btn btn-sm" :class="l.active ? 'btn-navy' : 'btn-ghost'" preserve-scroll>{{ l.label.replace('&laquo;', '«').replace('&raquo;', '»') }}</Link>
                        </template>
                    </nav>
                </div>

                <section v-if="selected" class="card flex flex-[1_1_380px] flex-col gap-3.5 border-navy p-6 shadow-[0_18px_40px_rgba(6,30,58,.12)]" aria-labelledby="sel-title">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="sel-title" class="text-lg font-semibold">{{ selected.reference }}</h2>
                        <StatusChip :label="selected.status_label" :tone="selected.status_tone" />
                    </div>
                    <dl class="m-0 grid grid-cols-2 gap-2.5 text-[13px]">
                        <div><dt class="muted">Client</dt><dd class="m-0 font-medium">{{ selected.customer.name }}<br /><span class="muted">{{ selected.customer.email }}</span></dd></div>
                        <div><dt class="muted">Facturation</dt><dd class="m-0 font-medium">{{ selected.billing.organization || selected.billing.name }}<template v-if="selected.billing.ifu"> · IFU {{ selected.billing.ifu }}</template><br /><span class="muted">{{ selected.billing.city }} ({{ selected.billing.country }})</span></dd></div>
                        <div><dt class="muted">Montant TTC</dt><dd class="m-0 font-medium">{{ formatFcfa(selected.total) }}</dd></div>
                        <div><dt class="muted">Encaissé / reste</dt><dd class="m-0 font-medium">{{ formatFcfa(selected.paid) }} / {{ formatFcfa(selected.balance) }}</dd></div>
                        <div><dt class="muted">Échéancier</dt><dd class="m-0 font-medium">{{ selected.plan }}</dd></div>
                        <div><dt class="muted">Remise</dt><dd class="m-0 font-medium">{{ selected.discount ? `${formatFcfa(selected.discount)} (${selected.coupon_code})` : '—' }}</dd></div>
                    </dl>

                    <div class="flex flex-col gap-1 text-[13px]">
                        <b>Contenu</b>
                        <span v-for="it in selected.items" :key="it.id" class="flex justify-between gap-2" :class="{ 'line-through muted': it.revoked }">
                            <span>{{ it.title }}<template v-if="it.quantity > 1"> × {{ it.quantity }}</template></span><span>{{ formatFcfa(it.total) }}</span>
                        </span>
                    </div>

                    <div class="flex flex-col gap-2 text-[13px]">
                        <b>Échéances</b>
                        <div v-for="i in selected.installments" :key="i.ulid" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line px-3 py-2">
                            <span>{{ i.label }} · {{ formatFcfa(i.amount) }}<br /><span class="text-xs" :class="i.overdue ? 'text-err' : 'muted'">{{ formatDate(i.due_date, { dateStyle: 'medium' }) }}</span></span>
                            <span class="flex items-center gap-2">
                                <span class="chip" :class="i.status === 'paid' ? 'c-ok' : i.status === 'cancelled' ? 'c-mute' : 'c-warn'">{{ i.status_label }}</span>
                                <button v-if="can.manage && i.status === 'pending'" type="button" class="btn btn-ghost btn-sm" :disabled="cashForm.processing" @click="cash(i)"><Banknote class="size-4" aria-hidden="true" /> Espèces</button>
                            </span>
                        </div>
                        <span v-if="cashForm.errors.installment" class="err-t">{{ cashForm.errors.installment }}</span>
                    </div>

                    <div class="flex flex-col gap-3 text-[13px]">
                        <b>Paiements</b>
                        <p v-if="!selected.payments.length" class="m-0 muted">Aucune tentative de paiement.</p>
                        <div v-for="p in selected.payments" :key="p.ulid" class="flex flex-col gap-2 rounded-lg border border-line p-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span>{{ p.method }} · {{ formatFcfa(p.amount) }}<template v-if="p.receipt_number"> · reçu {{ p.receipt_number }}</template></span>
                                <StatusChip :label="p.status_label" :tone="p.status_tone" />
                            </div>
                            <span class="text-xs muted">{{ p.reference }} · {{ formatDate(p.created_at, { dateStyle: 'medium', timeStyle: 'short' }) }}<template v-if="p.reviewer"> · revu par {{ p.reviewer }}</template></span>
                            <span v-if="p.failure_reason" class="text-xs text-err">{{ p.failure_reason }}</span>
                            <span v-if="p.overpayment" class="chip c-err self-start">Trop-perçu : échéance déjà réglée</span>
                            <template v-if="p.proof">
                                <div class="flex aspect-[4/3] flex-col items-center justify-center gap-2 overflow-hidden rounded-xl border border-line bg-soft">
                                    <img v-if="isImage(p.proof.mime)" :src="p.proof.url" :alt="`Preuve de virement ${p.proof.name}`" class="h-full w-full object-contain" />
                                    <iframe v-else :src="p.proof.url" :title="`Preuve de virement ${p.proof.name}`" class="h-full w-full" />
                                </div>
                                <a :href="p.proof.url" target="_blank" rel="noopener" class="flex items-center gap-1.5 text-xs"><ExternalLink class="size-3.5" aria-hidden="true" /> {{ p.proof.name }} · ouvrir dans un nouvel onglet</a>
                            </template>
                            <template v-if="p.reviewable && can.manage">
                                <div class="field">
                                    <label :for="`note-${p.ulid}`">Note interne (motif obligatoire pour un refus)</label>
                                    <input :id="`note-${p.ulid}`" v-model="notes[p.ulid]" class="input" placeholder="Ex. montant vérifié sur le relevé du 28/11" />
                                    <span v-if="review.errors.note" class="err-t">{{ review.errors.note }}</span>
                                </div>
                                <div class="flex gap-2.5">
                                    <button type="button" class="btn btn-navy btn-sm flex-1" :disabled="review.processing" @click="approve(p)"><Check class="size-4" aria-hidden="true" /> Valider le paiement</button>
                                    <button type="button" class="btn btn-ghost btn-sm flex-1 text-err" :disabled="review.processing" @click="reject(p)"><X class="size-4" aria-hidden="true" /> Refuser</button>
                                </div>
                                <span class="text-xs muted">La validation ouvre l’accès, génère la facture et envoie l’e-mail « paiement réussi ».</span>
                            </template>
                            <span v-else-if="p.review_note" class="text-xs muted">Note : {{ p.review_note }}</span>
                        </div>
                    </div>

                    <div v-if="selected.invoices.length" class="flex flex-col gap-1.5 text-[13px]">
                        <b>Factures et avoirs</b>
                        <a v-for="inv in selected.invoices" :key="inv.ulid" :href="inv.url" class="flex items-center gap-1.5"><FileText class="size-3.5" aria-hidden="true" /> {{ inv.type_label }} {{ inv.number }} · {{ formatFcfa(inv.total) }}</a>
                    </div>
                    <div v-if="selected.refunds.length" class="flex flex-col gap-1 text-[13px]">
                        <b>Remboursements</b>
                        <span v-for="(r, idx) in selected.refunds" :key="idx">{{ formatFcfa(r.amount) }} · {{ r.reason }} <span class="muted">({{ r.driver_status === 'manual' ? 'reversement manuel' : 'remboursé par le prestataire' }})</span></span>
                    </div>

                    <div class="flex flex-wrap gap-2.5 border-t border-line pt-3.5">
                        <Link v-if="can.refund && selected.refundable > 0" :href="route('admin.orders.refund.create', selected.ulid)" class="btn btn-ghost btn-sm"><Undo2 class="size-4" aria-hidden="true" /> Rembourser</Link>
                        <button v-if="can.manage && selected.paid === 0 && ['pending', 'awaiting_proof', 'failed'].includes(selected.status)" type="button" class="btn btn-ghost btn-sm" @click="cancelOrder">Annuler la commande</button>
                    </div>
                </section>
            </div>

            <section class="card flex flex-col gap-3.5 p-[22px]" aria-labelledby="gw-title">
                <h2 id="gw-title" class="text-lg font-semibold">Moyens de paiement</h2>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[680px]">
                        <thead>
                            <tr><th scope="col" class="w-[30%]">Moyen</th><th scope="col" class="w-[22%]">Mode</th><th scope="col" class="w-[22%]">Dernier webhook</th><th scope="col" class="w-[12%]">Actif</th><th scope="col" class="w-[14%]">Réglages</th></tr>
                        </thead>
                        <tbody>
                            <template v-for="g in gateways" :key="g.key">
                                <tr>
                                    <td><b>{{ g.label }}</b></td>
                                    <td><span v-if="g.webhooks" class="chip" :class="g.mode === 'live' ? 'c-ok' : 'c-warn'">{{ g.mode === 'live' ? 'Production' : 'Test' }}</span><span v-else>Manuel</span></td>
                                    <td>{{ g.last_event ? `${formatDate(g.last_event.at, { dateStyle: 'short', timeStyle: 'short' })} · ${g.last_event.outcome === 'processed' ? 'OK' : 'rejeté'}` : '—' }}</td>
                                    <td><span class="chip" :class="g.enabled ? 'c-ok' : 'c-mute'">{{ g.enabled ? 'Actif' : 'Inactif' }}</span></td>
                                    <td><button v-if="can.gateways" type="button" class="btn btn-ghost btn-sm" @click="editing === g.key ? (editing = null) : editGateway(g)">{{ editing === g.key ? 'Fermer' : 'Modifier' }}</button></td>
                                </tr>
                                <tr v-if="editing === g.key">
                                    <td colspan="5">
                                        <form class="grid grid-cols-1 gap-3 sm:grid-cols-2" @submit.prevent="saveGateway(g)">
                                            <label class="check text-sm"><input v-model="gwForm.enabled" type="checkbox" /> Moyen activé</label>
                                            <div class="field">
                                                <label :for="`mode-${g.key}`">Mode</label>
                                                <select :id="`mode-${g.key}`" v-model="gwForm.mode" class="select"><option value="test">Test</option><option value="live">Production</option></select>
                                            </div>
                                            <div v-for="f in g.fields" :key="f.key" class="field">
                                                <label :for="`f-${g.key}-${f.key}`">{{ f.label }}</label>
                                                <input :id="`f-${g.key}-${f.key}`" v-model="gwForm.fields[f.key]" class="input" />
                                            </div>
                                            <div v-if="g.webhooks" class="field">
                                                <label :for="`key-${g.key}`">Clé API (chiffrée)</label>
                                                <input :id="`key-${g.key}`" v-model="gwForm.api_key" type="password" class="input" autocomplete="off" :placeholder="g.has_api_key ? 'Enregistrée · laisser vide pour conserver' : 'Non renseignée'" />
                                            </div>
                                            <div class="flex items-end justify-end gap-2.5 sm:col-span-2">
                                                <button type="button" class="btn btn-ghost btn-sm" @click="editing = null">Annuler</button>
                                                <button type="submit" class="btn btn-navy btn-sm" :disabled="gwForm.processing">Enregistrer</button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <p class="m-0 text-xs muted">Orange Money et Moov Money fonctionnent en simulation tant que l’agrégateur de paiement n’est pas choisi (CDC §24).</p>
            </section>
        </div>
    </AppLayout>
</template>
