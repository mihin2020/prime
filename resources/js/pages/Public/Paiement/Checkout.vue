<script setup lang="ts">
import CheckoutSteps from '@/components/commerce/CheckoutSteps.vue';
import PaymentMethodPicker, { type CheckoutMethod } from '@/components/commerce/PaymentMethodPicker.vue';
import FlashToasts from '@/components/ui/FlashToasts.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Lock } from 'lucide-vue-next';
import { computed } from 'vue';

interface Line {
    type: string;
    ulid: string;
    title: string;
    quantity: number;
    total: number;
    subtotal: number;
}
interface Plan {
    value: string;
    label: string;
    schedule: { sequence: number; label: string; amount: number; due_date: string }[];
}

const props = defineProps<{
    quote: { lines: Line[]; subtotal: number; discount: number; coupon: { code: string } | null; coupon_code: string | null; tax_rate: number; tax: number; total: number; blocking: string[] };
    methods: CheckoutMethod[];
    plans: Plan[];
    billing: { name: string; organization: string; ifu: string; address: string; city: string; country: string; phone: string };
    cities: string[];
}>();

const form = useForm({
    name: props.billing.name,
    organization: props.billing.organization,
    ifu: props.billing.ifu,
    address: props.billing.address,
    city: props.billing.city,
    country: props.billing.country,
    coupon: props.quote.coupon?.code ?? '',
    payment_method: props.methods[0]?.key ?? '',
    phone: props.billing.phone,
    payment_plan: 'full',
    terms: false,
});

const countries = [
    { code: 'BF', label: 'Burkina Faso' },
    { code: 'CI', label: 'Côte d’Ivoire' },
    { code: 'ML', label: 'Mali' },
    { code: 'NE', label: 'Niger' },
    { code: 'SN', label: 'Sénégal' },
    { code: 'TG', label: 'Togo' },
    { code: 'BJ', label: 'Bénin' },
    { code: 'FR', label: 'France' },
];
const cityOptions = computed(() => (props.cities.includes(form.city) || !form.city ? props.cities : [...props.cities, form.city]));
const allErrors = computed(() => form.errors as Record<string, string>);
const selectedPlan = computed(() => props.plans.find((p) => p.value === form.payment_plan) ?? props.plans[0]);
const firstAmount = computed(() => selectedPlan.value?.schedule[0]?.amount ?? props.quote.total);

function submit() {
    form.post(route('checkout.store'), { preserveScroll: true });
}
</script>

<template>
    <Head title="Paiement" />
    <div class="min-h-screen bg-soft">
        <CheckoutSteps :step="2" />
        <div class="wrap flex flex-wrap items-start gap-8 pt-10 pb-16">
            <form class="flex min-w-0 flex-[999_1_620px] flex-col gap-[22px]" novalidate @submit.prevent="submit">
                <p v-if="allErrors.cart" class="err-t m-0" role="alert">{{ allErrors.cart }}</p>

                <section class="card flex flex-col gap-4 p-5 sm:p-7">
                    <h2 class="text-xl font-semibold">1. Coordonnées de facturation</h2>
                    <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                        <div class="field">
                            <label for="b-name">Nom complet</label>
                            <input id="b-name" v-model="form.name" class="input" :class="{ 'is-err': form.errors.name }" autocomplete="name" required />
                            <span v-if="form.errors.name" class="err-t">{{ form.errors.name }}</span>
                        </div>
                        <div class="field">
                            <label for="b-org">Organisation / société (facultatif)</label>
                            <input id="b-org" v-model="form.organization" class="input" autocomplete="organization" />
                        </div>
                        <div class="field">
                            <label for="b-ifu">IFU (facultatif)</label>
                            <input id="b-ifu" v-model="form.ifu" class="input" :class="{ 'is-err': form.errors.ifu }" placeholder="Numéro IFU" />
                            <span v-if="form.errors.ifu" class="err-t">{{ form.errors.ifu }}</span>
                        </div>
                        <div class="field">
                            <label for="b-address">Adresse</label>
                            <input id="b-address" v-model="form.address" class="input" :class="{ 'is-err': form.errors.address }" autocomplete="street-address" placeholder="Secteur, rue, porte" required />
                            <span v-if="form.errors.address" class="err-t">{{ form.errors.address }}</span>
                        </div>
                        <div class="field">
                            <label for="b-city">Ville</label>
                            <input id="b-city" v-model="form.city" class="input" list="b-cities" :class="{ 'is-err': form.errors.city }" autocomplete="address-level2" required />
                            <datalist id="b-cities"><option v-for="c in cityOptions" :key="c" :value="c" /></datalist>
                            <span v-if="form.errors.city" class="err-t">{{ form.errors.city }}</span>
                        </div>
                        <div class="field">
                            <label for="b-country">Pays</label>
                            <select id="b-country" v-model="form.country" class="select" autocomplete="country">
                                <option v-for="c in countries" :key="c.code" :value="c.code">{{ c.label }}</option>
                            </select>
                        </div>
                    </div>
                </section>

                <section v-if="plans.length > 1" class="card flex flex-col gap-3.5 p-5 sm:p-7">
                    <h2 class="text-xl font-semibold">2. Échéancier</h2>
                    <fieldset class="m-0 grid grid-cols-1 gap-3 border-0 p-0 sm:grid-cols-3">
                        <legend class="sr-only">Échéancier de paiement</legend>
                        <label v-for="p in plans" :key="p.value" class="flex cursor-pointer flex-col gap-1.5 rounded-[14px] border p-4 text-sm" :class="form.payment_plan === p.value ? 'border-2 border-navy bg-navy-50' : 'border-line'">
                            <span class="flex items-center gap-2"><input v-model="form.payment_plan" type="radio" name="plan" :value="p.value" class="accent-navy" /><b>{{ p.label }}</b></span>
                            <span v-for="s in p.schedule" :key="s.sequence" class="text-xs muted">{{ s.label }} : {{ formatFcfa(s.amount) }} · {{ s.sequence === 1 ? 'aujourd’hui' : formatDate(s.due_date) }}</span>
                        </label>
                    </fieldset>
                    <span v-if="form.errors.payment_plan" class="err-t">{{ form.errors.payment_plan }}</span>
                </section>

                <section class="card flex flex-col gap-3.5 p-5 sm:p-7">
                    <h2 class="text-xl font-semibold">{{ plans.length > 1 ? '3' : '2' }}. Moyen de paiement</h2>
                    <PaymentMethodPicker v-model:method="form.payment_method" v-model:phone="form.phone" :methods="methods" :phone-error="form.errors.phone" :method-error="form.errors.payment_method" />
                </section>

                <label class="check text-[13px]">
                    <input v-model="form.terms" type="checkbox" />
                    <span>J’ai lu et j’accepte les <a :href="route().has('pages.terms') ? route('pages.terms') : '#'" target="_blank" rel="noopener">conditions générales de vente</a>.</span>
                </label>
                <span v-if="form.errors.terms" class="err-t">{{ form.errors.terms }}</span>
                <span v-if="form.errors.coupon" class="err-t" role="alert">{{ form.errors.coupon }}</span>

                <button type="submit" class="btn btn-gold self-start" :disabled="form.processing || !methods.length">
                    Payer {{ formatFcfa(firstAmount) }} <Lock class="size-4" aria-hidden="true" />
                </button>
            </form>

            <aside class="card flex flex-[1_1_340px] flex-col gap-3 p-6 text-sm" aria-label="Votre commande">
                <b class="text-[17px]">Votre commande</b>
                <div v-for="l in quote.lines" :key="`${l.type}-${l.ulid}`" class="flex justify-between gap-2.5">
                    <span>{{ l.title }}<template v-if="l.quantity > 1"> × {{ l.quantity }}</template></span>
                    <span class="whitespace-nowrap">{{ formatFcfa(l.subtotal) }}</span>
                </div>
                <div v-if="quote.discount" class="flex justify-between text-ok"><span>Remise {{ quote.coupon?.code }}</span><span>−{{ formatFcfa(quote.discount) }}</span></div>
                <div v-if="quote.tax" class="flex justify-between"><span>Taxe ({{ quote.tax_rate }} %)</span><span>{{ formatFcfa(quote.tax) }}</span></div>
                <div class="flex justify-between border-t border-line pt-3 text-lg font-bold"><span>Total</span><span>{{ formatFcfa(quote.total) }}</span></div>
                <div v-if="selectedPlan && selectedPlan.schedule.length > 1" class="soft flex flex-col gap-1 p-3 text-xs">
                    <b>{{ selectedPlan.label }}</b>
                    <span v-for="s in selectedPlan.schedule" :key="s.sequence">{{ s.label }} : {{ formatFcfa(s.amount) }} — {{ formatDate(s.due_date) }}</span>
                </div>
                <span class="text-xs muted">La facture PDF sera disponible dans votre espace après paiement.</span>
                <Link :href="route('cart.index')" class="text-[13px]">Modifier le panier</Link>
            </aside>
        </div>
        <FlashToasts />
    </div>
</template>
