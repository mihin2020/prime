<script setup lang="ts">
import { formatFcfa } from '@/lib/format';
import { Head, useForm } from '@inertiajs/vue3';
import { CircleAlert, Smartphone } from 'lucide-vue-next';

/**
 * Page hébergée SIMULÉE d'un opérateur de mobile money (en attendant le choix de l'agrégateur).
 * La décision produit une notification signée envoyée au webhook de la plateforme.
 */
const props = defineProps<{
    payment: { ulid: string; reference: string; amount: number; operator: string; method: string; phone: string | null; order_reference: string; expires_at: string | null };
}>();
const form = useForm({ decision: '' });

function decide(decision: 'approve' | 'refuse') {
    form.decision = decision;
    form.post(route('payments.simulator.decide', props.payment.ulid));
}
const brand = props.payment.method === 'orange_money' ? 'bg-[#FF7900]' : 'bg-[#0057A8]';
</script>

<template>
    <Head title="Simulation de paiement mobile" />
    <div class="flex min-h-screen flex-col items-center bg-[#EEF1F5] px-4 py-8">
        <div class="mb-5 flex w-full max-w-md items-start gap-3 rounded-[14px] border-2 border-dashed border-gold bg-gold-50 p-4 text-sm text-gold-700" role="note">
            <CircleAlert class="size-5 shrink-0" aria-hidden="true" />
            <p class="m-0"><b>Simulation – aucun débit réel.</b> Cette page remplace la page de l’opérateur tant que l’agrégateur de paiement n’est pas choisi.</p>
        </div>
        <main id="contenu" class="card flex w-full max-w-md flex-col gap-4 overflow-hidden p-0">
            <div class="flex items-center gap-3 px-6 py-5 text-white" :class="brand">
                <Smartphone class="size-6" aria-hidden="true" />
                <h1 class="text-lg font-semibold text-white">{{ payment.operator }} · paiement marchand</h1>
            </div>
            <dl class="m-0 flex flex-col gap-3 px-6 text-sm">
                <div class="flex justify-between gap-3"><dt class="muted">Marchand</dt><dd class="m-0 font-semibold">PRIME RISE ACADEMY</dd></div>
                <div class="flex justify-between gap-3"><dt class="muted">Commande</dt><dd class="m-0 font-semibold">{{ payment.order_reference }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="muted">Référence</dt><dd class="m-0 font-mono text-xs">{{ payment.reference }}</dd></div>
                <div class="flex justify-between gap-3"><dt class="muted">Numéro débité</dt><dd class="m-0 font-semibold">{{ payment.phone ?? '—' }}</dd></div>
                <div class="flex justify-between gap-3 border-t border-line pt-3 text-lg"><dt class="font-semibold">Montant</dt><dd class="m-0 font-bold text-navy">{{ formatFcfa(payment.amount) }}</dd></div>
            </dl>
            <p class="m-0 px-6 text-xs muted">Sur un vrai paiement, vous saisiriez votre code secret sur votre téléphone. Ici, choisissez l’issue à simuler.</p>
            <div class="flex flex-col gap-2.5 px-6 pb-6 sm:flex-row">
                <button type="button" class="btn btn-navy flex-1" :disabled="form.processing" @click="decide('approve')">Valider le paiement</button>
                <button type="button" class="btn btn-ghost flex-1" :disabled="form.processing" @click="decide('refuse')">Refuser</button>
            </div>
        </main>
    </div>
</template>
