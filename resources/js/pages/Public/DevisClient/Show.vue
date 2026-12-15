<script setup lang="ts">
import NameFields from '@/components/ui/NameFields.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { useForm } from '@inertiajs/vue3';
import { FileDown } from 'lucide-vue-next';
import { ref } from 'vue';

/** Consultation publique d'un devis, acceptation ou refus motivé (maquette DevisClient). */
const { token } = defineProps<{
    token: string;
    quote: {
        number: string; title: string; organization: string; status: string; status_label: string; valid_until: string; terms: string | null;
        subtotal: number; tax_rate_bp: number; tax: number; total: number; decided_at: string | null; decided_by: string | null;
        lines: { description: string; quantity: number; unit_price: number; discount_percent: number; total: number }[];
    };
    decidable: boolean;
}>();
const mode = ref<'accept' | 'refuse' | null>(null);
const accept = useForm({ name: '', consent: false });
const refuse = useForm({ reason: '' });
</script>

<template>
    <PublicLayout>
        <div class="wrap flex max-w-3xl flex-col gap-6 py-10">
            <header class="flex flex-col gap-1">
                <span class="eyebrow">Devis {{ quote.number }}</span>
                <h1 class="text-3xl font-bold text-navy">{{ quote.title }}</h1>
                <p class="muted">Pour {{ quote.organization }} · valable jusqu’au {{ formatDate(quote.valid_until) }} · <span class="chip" :class="quote.status === 'accepted' ? 'c-ok' : quote.status === 'refused' ? 'c-err' : quote.status === 'expired' ? 'c-warn' : 'c-info'">{{ quote.status_label }}</span></p>
            </header>

            <div class="card overflow-x-auto">
                <table class="tbl min-w-[560px]">
                    <thead><tr><th scope="col">Désignation</th><th scope="col">Qté</th><th scope="col">Prix unitaire HT</th><th scope="col">Remise</th><th scope="col">Total HT</th></tr></thead>
                    <tbody><tr v-for="(l, i) in quote.lines" :key="i"><td>{{ l.description }}</td><td>{{ l.quantity }}</td><td>{{ formatFcfa(l.unit_price) }}</td><td>{{ l.discount_percent }} %</td><td>{{ formatFcfa(l.total) }}</td></tr></tbody>
                </table>
            </div>
            <dl class="ml-auto grid grid-cols-[auto_auto] gap-x-6 text-sm">
                <dt>Total HT</dt><dd class="text-right">{{ formatFcfa(quote.subtotal) }}</dd>
                <dt>Taxe ({{ quote.tax_rate_bp / 100 }} %)</dt><dd class="text-right">{{ formatFcfa(quote.tax) }}</dd>
                <dt class="text-lg font-bold">Total à payer</dt><dd class="text-right text-lg font-bold">{{ formatFcfa(quote.total) }}</dd>
            </dl>
            <a :href="route('devis.client.pdf', token)" class="btn btn-ghost btn-sm self-end"><FileDown class="size-4" aria-hidden="true" /> Télécharger le PDF</a>
            <p v-if="quote.terms" class="soft whitespace-pre-line p-4 text-sm">{{ quote.terms }}</p>

            <p v-if="quote.decided_at" class="goldsoft p-4 text-sm">Décision enregistrée le {{ formatDate(quote.decided_at, { dateStyle: 'long' }) }}<template v-if="quote.decided_by"> par {{ quote.decided_by }}</template>.</p>
            <p v-else-if="quote.status === 'expired'" class="goldsoft p-4 text-sm">Ce devis a expiré. Contactez-nous pour en obtenir une version à jour.</p>

            <section v-if="decidable" class="card flex flex-col gap-4 p-6" aria-labelledby="h-dec">
                <h2 id="h-dec" class="text-xl font-semibold">Votre décision</h2>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-gold" :aria-pressed="mode === 'accept'" @click="mode = 'accept'">Accepter le devis</button>
                    <button type="button" class="btn btn-ghost" :aria-pressed="mode === 'refuse'" @click="mode = 'refuse'">Refuser</button>
                </div>
                <form v-if="mode === 'accept'" class="flex flex-col gap-3" @submit.prevent="accept.post(route('devis.client.accept', token), { preserveScroll: true })">
                    <NameFields id="a-name" v-model="accept.name" :error="accept.errors.name" />
                    <label class="check"><input v-model="accept.consent" type="checkbox" /> J’accepte ce devis et ses conditions au nom de {{ quote.organization }}.</label>
                    <p v-if="accept.errors.consent" class="err-t">{{ accept.errors.consent }}</p>
                    <button type="submit" class="btn btn-navy self-start" :disabled="accept.processing">Confirmer l’acceptation</button>
                </form>
                <form v-if="mode === 'refuse'" class="flex flex-col gap-3" @submit.prevent="refuse.post(route('devis.client.refuse', token), { preserveScroll: true })">
                    <div class="field"><label for="r-reason">Motif du refus</label><textarea id="r-reason" v-model="refuse.reason" rows="3" class="textarea" required /><p v-if="refuse.errors.reason" class="err-t">{{ refuse.errors.reason }}</p></div>
                    <button type="submit" class="btn btn-navy self-start" :disabled="refuse.processing">Confirmer le refus</button>
                </form>
            </section>
        </div>
    </PublicLayout>
</template>