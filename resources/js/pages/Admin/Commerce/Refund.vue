<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatFcfa } from '@/lib/format';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, TriangleAlert } from 'lucide-vue-next';
import { computed } from 'vue';

/** Remboursement total ou partiel (ECO-06) : avoir émis, accès retiré pour les lignes cochées. */
const props = defineProps<{
    order: {
        ulid: string;
        reference: string;
        paid: number;
        refunded: number;
        refundable: number;
        customer: { name: string; email: string };
        items: { id: number; title: string; quantity: number; total: number; revoked: boolean }[];
    };
}>();

const form = useForm<{ amount: number; reason: string; items: number[] }>({
    amount: props.order.refundable,
    reason: '',
    items: props.order.items.filter((i) => !i.revoked).map((i) => i.id),
});
const isTotal = computed(() => props.order.refunded + Number(form.amount) >= props.order.paid);

function submit() {
    if (!confirm(`Rembourser ${formatFcfa(Number(form.amount))} ? Un avoir sera émis et cette action est définitive.`)) return;
    form.post(route('admin.orders.refund.store', props.order.ulid));
}
</script>

<template>
    <AppLayout space="admin" :title="`Rembourser ${order.reference}`" active="orders">
        <div class="mx-auto flex max-w-2xl flex-col gap-5">
            <Link :href="route('admin.orders.index', { commande: order.ulid })" class="flex items-center gap-1.5 text-sm"><ArrowLeft class="size-4" aria-hidden="true" /> Retour à la commande</Link>
            <form class="card flex flex-col gap-4 p-6" @submit.prevent="submit">
                <dl class="m-0 grid grid-cols-1 gap-3 text-sm sm:grid-cols-3">
                    <div><dt class="muted">Client</dt><dd class="m-0 font-medium">{{ order.customer.name }}</dd></div>
                    <div><dt class="muted">Encaissé</dt><dd class="m-0 font-medium">{{ formatFcfa(order.paid) }}</dd></div>
                    <div><dt class="muted">Remboursable</dt><dd class="m-0 font-medium">{{ formatFcfa(order.refundable) }}</dd></div>
                </dl>
                <div class="field">
                    <label for="amount">Montant à rembourser (FCFA)</label>
                    <input id="amount" v-model.number="form.amount" type="number" min="1" :max="order.refundable" step="1" class="input" :class="{ 'is-err': form.errors.amount }" required />
                    <span v-if="form.errors.amount" class="err-t">{{ form.errors.amount }}</span>
                    <span class="help">{{ isTotal ? 'Remboursement total : la commande passera au statut « Remboursée ».' : 'Remboursement partiel.' }}</span>
                </div>
                <div class="field">
                    <label for="reason">Motif (figure sur l’avoir)</label>
                    <textarea id="reason" v-model="form.reason" class="textarea" rows="3" :class="{ 'is-err': form.errors.reason }" required />
                    <span v-if="form.errors.reason" class="err-t">{{ form.errors.reason }}</span>
                </div>
                <fieldset class="m-0 flex flex-col gap-2 border-0 p-0">
                    <legend class="lbl mb-2">Retirer l’accès à</legend>
                    <label v-for="it in order.items" :key="it.id" class="check text-sm">
                        <input v-model="form.items" type="checkbox" :value="it.id" :disabled="it.revoked" />
                        {{ it.title }}<template v-if="it.quantity > 1"> × {{ it.quantity }}</template> · {{ formatFcfa(it.total) }}<span v-if="it.revoked" class="muted"> (accès déjà retiré)</span>
                    </label>
                </fieldset>
                <p class="goldsoft m-0 flex items-start gap-2.5 p-3.5 text-[13px]">
                    <TriangleAlert class="size-4 shrink-0 text-gold-700" aria-hidden="true" />
                    Pour un virement ou des espèces, le reversement est effectué hors plateforme ; l’avoir est émis immédiatement et n’est plus modifiable.
                </p>
                <div class="flex justify-end gap-2.5">
                    <Link :href="route('admin.orders.index', { commande: order.ulid })" class="btn btn-ghost btn-sm">Annuler</Link>
                    <button type="submit" class="btn btn-navy btn-sm" :disabled="form.processing">Rembourser et émettre l’avoir</button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
