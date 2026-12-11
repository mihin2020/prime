<script setup lang="ts">
import CheckoutSteps from '@/components/commerce/CheckoutSteps.vue';
import FlashToasts from '@/components/ui/FlashToasts.vue';
import { useShared } from '@/composables/useShared';
import { formatFcfa } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Check, Clock, Download, FileUp, Hourglass, Phone, X } from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';

interface PaymentData {
    ulid: string;
    reference: string;
    method: string;
    driver: string;
    amount: number;
    status: 'pending' | 'awaiting_proof' | 'proof_submitted' | 'succeeded' | 'failed' | 'cancelled';
    status_label: string;
    failure_reason: string | null;
    phone: string | null;
    installment: string | null;
    proof_submitted: boolean;
    expires_at: string | null;
    simulator_url: string | null;
}

/**
 * Retour du navigateur (maquette PaiementStatut) : affiche uniquement l'état connu du serveur.
 * En attente, la page s'actualise toutes les 5 s jusqu'à la notification du prestataire.
 */
const props = defineProps<{
    payment: PaymentData;
    order: { ulid: string; reference: string; total: number; balance: number; items_count: number; status: string };
    invoice: { number: string; url: string } | null;
    bank: { beneficiary: string; bank_name: string; iban: string; bic: string } | null;
}>();

const { user } = useShared();
const firstName = computed(() => (user.value?.name ?? '').split(' ')[0]);
const proofForm = useForm<{ proof: File | null }>({ proof: null });
const remaining = ref('');
let poll: ReturnType<typeof setInterval> | undefined;
let tick: ReturnType<typeof setInterval> | undefined;

function updateRemaining() {
    if (!props.payment.expires_at) return;
    const ms = new Date(props.payment.expires_at).getTime() - Date.now();
    if (ms <= 0) {
        remaining.value = '0:00';
        return;
    }
    const s = Math.floor(ms / 1000);
    remaining.value = `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
}

onMounted(() => {
    if (props.payment.status === 'pending') {
        poll = setInterval(() => router.reload({ only: ['payment', 'order', 'invoice'] }), 5000);
        updateRemaining();
        tick = setInterval(updateRemaining, 1000);
    }
});
onBeforeUnmount(() => {
    clearInterval(poll);
    clearInterval(tick);
});

function onFile(e: Event) {
    proofForm.proof = (e.target as HTMLInputElement).files?.[0] ?? null;
}
function sendProof() {
    proofForm.post(route('payments.proof', props.payment.ulid), { forceFormData: true, preserveScroll: true });
}
const ordersUrl = computed(() => route('apprenant.orders'));
const formationsUrl = computed(() => (route().has('apprenant.formations') ? route('apprenant.formations') : ordersUrl.value));
</script>

<template>
    <Head :title="`Paiement · ${payment.status_label}`" />
    <div class="min-h-screen bg-soft">
        <CheckoutSteps :step="payment.status === 'succeeded' ? 3 : 2" />
        <main id="contenu" class="wrap flex justify-center py-12">
            <!-- En attente de confirmation (mobile money) -->
            <div v-if="payment.status === 'pending'" class="card flex w-full max-w-md flex-col items-center gap-3.5 p-8 text-center" aria-live="polite">
                <span class="chip c-info">En attente</span>
                <span class="flex size-[84px] animate-spin items-center justify-center rounded-full border-[6px] border-navy-100 border-t-navy [animation-duration:2.5s]" aria-hidden="true" />
                <h1 class="text-xl font-semibold">Confirmez sur votre téléphone</h1>
                <p class="m-0 text-sm muted">
                    Une demande de paiement de <b class="text-ink">{{ formatFcfa(payment.amount) }}</b> a été envoyée<template v-if="payment.phone"> au {{ payment.phone }}</template>.
                    Validez-la avec votre code secret {{ payment.method }}.
                </p>
                <span v-if="remaining" class="tag"><Clock class="size-3.5" aria-hidden="true" /> Expire dans {{ remaining }}</span>
                <a v-if="payment.simulator_url" :href="payment.simulator_url" class="btn btn-navy btn-sm w-full"><Phone class="size-4" aria-hidden="true" /> Ouvrir la page de validation (simulation)</a>
                <p class="m-0 text-xs muted">Ne fermez pas cette page. Elle se met à jour automatiquement.</p>
                <Link :href="ordersUrl" class="btn btn-ghost btn-sm">Changer de moyen de paiement</Link>
            </div>

            <!-- Paiement réussi -->
            <div v-else-if="payment.status === 'succeeded'" class="card flex w-full max-w-md flex-col items-center gap-3.5 border-2 border-[#B7DEC6] p-8 text-center">
                <span class="chip c-ok">Paiement réussi</span>
                <span class="flex size-[84px] items-center justify-center rounded-full bg-[#E6F4EC] text-ok" aria-hidden="true"><Check class="size-10" /></span>
                <h1 class="text-xl font-semibold">Merci{{ firstName ? `, ${firstName}` : '' }} !</h1>
                <p class="m-0 text-sm muted">
                    Commande <b class="text-ink">{{ order.reference }}</b> confirmée.
                    <template v-if="order.balance > 0"> Reste à régler : {{ formatFcfa(order.balance) }} selon votre échéancier.</template>
                    <template v-else> Votre accès est ouvert.</template>
                </p>
                <a :href="formationsUrl" class="btn btn-navy btn-sm w-full">Commencer ma formation</a>
                <a v-if="invoice" :href="invoice.url" class="btn btn-ghost btn-sm w-full"><Download class="size-4" aria-hidden="true" /> Télécharger la facture {{ invoice.number }}</a>
            </div>

            <!-- Paiement échoué -->
            <div v-else-if="payment.status === 'failed' || payment.status === 'cancelled'" class="card flex w-full max-w-md flex-col items-center gap-3.5 border-2 border-[#F5C2BC] p-8 text-center">
                <span class="chip c-err">{{ payment.status === 'failed' ? 'Paiement échoué' : 'Paiement annulé' }}</span>
                <span class="flex size-[84px] items-center justify-center rounded-full bg-[#FDECEA] text-err" aria-hidden="true"><X class="size-10" /></span>
                <h1 class="text-xl font-semibold">Le paiement n’a pas abouti</h1>
                <p class="m-0 text-sm muted"><template v-if="payment.failure_reason">Motif : {{ payment.failure_reason }}. </template>Aucun montant n’a été débité.</p>
                <Link :href="ordersUrl" class="btn btn-navy btn-sm w-full">Réessayer</Link>
                <Link :href="ordersUrl" class="btn btn-ghost btn-sm w-full">Choisir un autre moyen</Link>
                <a :href="route().has('contact') ? route('contact') : '#'" class="text-[12px]">Besoin d’aide ?</a>
            </div>

            <!-- Virement -->
            <div v-else class="card flex w-full max-w-md flex-col gap-3.5 p-8">
                <span class="chip self-center" :class="payment.status === 'proof_submitted' ? 'c-info' : 'c-warn'">
                    {{ payment.status === 'proof_submitted' ? 'Preuve en cours de vérification' : 'Virement à effectuer' }}
                </span>
                <h1 class="text-center text-xl font-semibold">Coordonnées bancaires</h1>
                <dl v-if="bank" class="soft m-0 flex flex-col gap-2 p-4 text-[12px]">
                    <div><dt class="muted">Bénéficiaire</dt><dd class="m-0 font-semibold">{{ bank.beneficiary }}</dd></div>
                    <div><dt class="muted">Banque</dt><dd class="m-0 font-semibold">{{ bank.bank_name }}</dd></div>
                    <div><dt class="muted">IBAN</dt><dd class="m-0 font-semibold break-all">{{ bank.iban }}</dd></div>
                    <div><dt class="muted">BIC</dt><dd class="m-0 font-semibold">{{ bank.bic }}</dd></div>
                    <div><dt class="muted">Montant</dt><dd class="m-0 font-semibold">{{ formatFcfa(payment.amount) }}</dd></div>
                    <div><dt class="muted">Référence à indiquer</dt><dd class="m-0 font-semibold">{{ order.reference }}</dd></div>
                </dl>
                <div v-if="payment.status === 'proof_submitted'" class="flex flex-col items-center gap-2 text-center text-sm">
                    <Hourglass class="size-6 text-navy" aria-hidden="true" />
                    Preuve reçue. Votre accès sera ouvert dès validation par notre équipe (sous 24 h ouvrées).
                </div>
                <form v-else class="flex flex-col gap-3" @submit.prevent="sendProof">
                    <label for="proof" class="flex cursor-pointer flex-col items-center gap-1.5 rounded-[14px] border-[1.5px] border-dashed border-[#9DB2CE] bg-soft p-[18px] text-center">
                        <FileUp class="size-6 text-navy" aria-hidden="true" />
                        <b class="text-[12px]">{{ proofForm.proof ? proofForm.proof.name : 'Déposer la preuve de virement' }}</b>
                        <span class="help">PDF, JPG ou PNG, 5 Mo maximum</span>
                    </label>
                    <input id="proof" type="file" class="sr-only" accept="application/pdf,image/jpeg,image/png" @change="onFile" />
                    <span v-if="proofForm.errors.proof" class="err-t" role="alert">{{ proofForm.errors.proof }}</span>
                    <button type="submit" class="btn btn-navy btn-sm" :disabled="!proofForm.proof || proofForm.processing">Envoyer la preuve</button>
                </form>
                <span class="text-center text-xs muted">Votre accès sera ouvert dès validation par notre équipe (sous 24 h ouvrées).</span>
                <Link :href="ordersUrl" class="text-center text-[12px]">Voir mes achats</Link>
            </div>
        </main>
        <FlashToasts />
    </div>
</template>
