<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatFcfa } from '@/lib/format';
import { Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

/** Éditeur de devis (CRM-05) : lignes, remises, taxe, validité, conditions. */
interface Line { description: string; quantity: number; unit_price: number; discount_percent: number }
const props = defineProps<{
    quote: { id: string; number: string } | null;
    opportunity: { id: string | null; title: string | null; organization: string; request_id: string | null };
    defaults: { title: string; valid_until: string; tax_rate_bp: number; terms: string | null; lines: Line[] };
}>();
const form = useForm({ title: props.defaults.title, valid_until: props.defaults.valid_until, tax_rate_bp: props.defaults.tax_rate_bp, terms: props.defaults.terms ?? '', lines: props.defaults.lines.map((l) => ({ ...l })) });

const lineTotal = (l: Line) => Math.floor((l.quantity * l.unit_price * (100 - (l.discount_percent || 0))) / 100);
const subtotal = computed(() => form.lines.reduce((s, l) => s + lineTotal(l), 0));
const tax = computed(() => Math.floor((subtotal.value * form.tax_rate_bp) / 10000));
const add = () => form.lines.push({ description: '', quantity: 1, unit_price: 0, discount_percent: 0 });
function submit() {
    if (props.quote) form.put(route('admin.crm.quotes.update', props.quote.id));
    else form.post(route('admin.crm.quotes.store', props.opportunity.id!));
}
</script>

<template>
    <AppLayout space="admin" :title="quote ? `Modifier ${quote.number}` : 'Nouveau devis'" active="quotes">
        <form class="flex flex-col gap-6" @submit.prevent="submit">
            <p class="muted">Client : <b>{{ opportunity.organization }}</b><Link v-if="opportunity.request_id" :href="route('admin.pages.quotes.show', opportunity.request_id)" class="ml-3 text-sm">Revoir la demande</Link></p>
            <section class="card grid gap-3 p-5 sm:grid-cols-3">
                <div class="field sm:col-span-3"><label for="title">Objet du devis</label><input id="title" v-model="form.title" class="input" required /><p v-if="form.errors.title" class="err-t">{{ form.errors.title }}</p></div>
                <div class="field"><label for="valid">Valable jusqu’au</label><input id="valid" v-model="form.valid_until" type="date" class="input" required /><p v-if="form.errors.valid_until" class="err-t">{{ form.errors.valid_until }}</p></div>
                <div class="field"><label for="tax">Taxe (%)</label><input id="tax" :value="form.tax_rate_bp / 100" type="number" min="0" max="30" step="0.01" class="input" @input="form.tax_rate_bp = Math.round(Number(($event.target as HTMLInputElement).value) * 100)" /></div>
            </section>

            <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-lines">
                <h2 id="h-lines" class="text-lg font-semibold">Lignes</h2>
                <p v-if="form.errors.lines" class="err-t">{{ form.errors.lines }}</p>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[760px]">
                        <thead><tr><th scope="col">Désignation</th><th scope="col">Qté</th><th scope="col">Prix unitaire HT</th><th scope="col">Remise %</th><th scope="col">Total HT</th><th scope="col"><span class="sr-only">Supprimer</span></th></tr></thead>
                        <tbody>
                            <tr v-for="(l, i) in form.lines" :key="i">
                                <td><label :for="`d${i}`" class="sr-only">Désignation ligne {{ i + 1 }}</label><input :id="`d${i}`" v-model="l.description" class="input" required /></td>
                                <td><label :for="`q${i}`" class="sr-only">Quantité</label><input :id="`q${i}`" v-model.number="l.quantity" type="number" min="1" class="input w-20" /></td>
                                <td><label :for="`p${i}`" class="sr-only">Prix unitaire</label><input :id="`p${i}`" v-model.number="l.unit_price" type="number" min="0" class="input w-32" /></td>
                                <td><label :for="`r${i}`" class="sr-only">Remise</label><input :id="`r${i}`" v-model.number="l.discount_percent" type="number" min="0" max="100" class="input w-20" /></td>
                                <td>{{ formatFcfa(lineTotal(l)) }}</td>
                                <td><button type="button" class="btn btn-ghost btn-sm" :disabled="form.lines.length === 1" :aria-label="`Supprimer la ligne ${i + 1}`" @click="form.lines.splice(i, 1)"><Trash2 class="size-3.5" aria-hidden="true" /></button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button type="button" class="btn btn-ghost btn-sm self-start" @click="add"><Plus class="size-3.5" aria-hidden="true" /> Ajouter une ligne</button>
                <dl class="ml-auto grid grid-cols-[auto_auto] gap-x-6 text-sm">
                    <dt>Total HT</dt><dd class="text-right">{{ formatFcfa(subtotal) }}</dd>
                    <dt>Taxe</dt><dd class="text-right">{{ formatFcfa(tax) }}</dd>
                    <dt class="font-bold">Total à payer</dt><dd class="text-right font-bold">{{ formatFcfa(subtotal + tax) }}</dd>
                </dl>
            </section>

            <section class="card p-5"><div class="field"><label for="terms">Conditions (paiement, délais)</label><textarea id="terms" v-model="form.terms" rows="4" class="textarea" /></div></section>
            <div><button type="submit" class="btn btn-navy" :disabled="form.processing">{{ quote ? 'Enregistrer le devis' : 'Créer le devis' }}</button></div>
        </form>
    </AppLayout>
</template>