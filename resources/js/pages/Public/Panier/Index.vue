<script setup lang="ts">
import Placeholder from '@/components/site/Placeholder.vue';
import PageHero from '@/components/site/PageHero.vue';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatFcfa } from '@/lib/format';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUpRight, Info, Lock, Minus, Plus, ShoppingCart, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

interface QuoteLine {
    type: string;
    ulid: string;
    quantity: number;
    title: string;
    url: string | null;
    unit_price: number;
    subtotal: number;
    discount: number;
    total: number;
    available: boolean;
    reason: string | null;
}

interface Quote {
    lines: QuoteLine[];
    subtotal: number;
    discount: number;
    tax_rate: number;
    tax: number;
    total: number;
    blocking: string[];
}

const props = defineProps<{ quote: Quote; methods: string[] }>();
const page = usePage();
const errors = computed(() => page.props.errors as Record<string, string>);

function setQuantity(line: QuoteLine, quantity: number) {
    if (quantity < 1 || quantity > 100) return;
    router.patch(route('cart.update', { type: line.type, ulid: line.ulid }), { quantity }, { preserveScroll: true });
}

function remove(line: QuoteLine) {
    router.delete(route('cart.remove', { type: line.type, ulid: line.ulid }), { preserveScroll: true });
}

const articles = computed(() => props.quote.lines.length);
const canCheckout = computed(() => articles.value > 0 && props.quote.blocking.length === 0);
</script>

<template>
    <Head title="Mon panier" />
    <PublicLayout>
        <PageHero title="Mon panier" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Panier' }]" />

        <section class="sec">
            <div v-if="!articles" class="wrap">
                <div class="card mx-auto flex max-w-xl flex-col items-center gap-4 p-10 text-center">
                    <ShoppingCart class="size-10 text-navy" aria-hidden="true" />
                    <h2 class="text-xl font-semibold">Votre panier est vide</h2>
                    <Link :href="route().has('programmes.index') ? route('programmes.index') : route('home')" class="btn btn-navy">Découvrir les formations</Link>
                </div>
            </div>

            <div v-else class="wrap flex flex-wrap items-start gap-9">
                <div class="flex min-w-0 flex-[999_1_620px] flex-col gap-4">
                    <b class="text-lg">{{ articles }} article{{ articles > 1 ? 's' : '' }}</b>
                    <p v-if="errors.cart" class="err-t m-0" role="alert">{{ errors.cart }}</p>

                    <article v-for="line in quote.lines" :key="`${line.type}-${line.ulid}`" class="card flex flex-wrap items-center gap-[18px] p-[18px]" :class="{ 'border-err/40 bg-[#FFFBFA]': !line.available }">
                        <Placeholder :label="line.title" class="h-20 w-[120px] shrink-0 rounded-xl" />
                        <div class="flex min-w-[200px] flex-1 flex-col gap-1">
                            <component :is="line.url ? 'a' : 'b'" :href="line.url ?? undefined" class="font-semibold text-ink no-underline">{{ line.title }}</component>
                            <span class="text-[12px] muted">{{ formatFcfa(line.unit_price) }} l’unité</span>
                            <span v-if="!line.available" class="chip c-err self-start">{{ line.reason }}</span>
                        </div>
                        <div class="flex items-center rounded-full border border-line">
                            <button type="button" class="icon-btn border-0 bg-transparent" :aria-label="`Retirer une unité de ${line.title}`" :disabled="line.quantity <= 1" @click="setQuantity(line, line.quantity - 1)">
                                <Minus class="size-4" aria-hidden="true" />
                            </button>
                            <span class="min-w-6 text-center font-semibold" aria-live="polite">{{ line.quantity }}</span>
                            <button type="button" class="icon-btn border-0 bg-transparent" :aria-label="`Ajouter une unité de ${line.title}`" @click="setQuantity(line, line.quantity + 1)">
                                <Plus class="size-4" aria-hidden="true" />
                            </button>
                        </div>
                        <span class="min-w-[110px] text-right">
                            <template v-if="line.discount > 0"><s class="text-[12px] muted">{{ formatFcfa(line.subtotal) }}</s><br /></template>
                            <b class="text-navy">{{ formatFcfa(line.total) }}</b>
                        </span>
                        <button type="button" class="icon-btn" :aria-label="`Retirer ${line.title} du panier`" @click="remove(line)"><Trash2 class="size-4" aria-hidden="true" /></button>
                    </article>

                    <div v-if="quote.blocking.length" class="goldsoft flex items-start gap-3 px-5 py-4 text-sm" role="status">
                        <Info class="size-5 shrink-0 text-gold-700" aria-hidden="true" />
                        <span>Retirez les éléments indisponibles pour passer au paiement.</span>
                    </div>

                    <Link :href="route().has('programmes.index') ? route('programmes.index') : route('home')" class="flex items-center gap-1.5 text-sm">
                        <ArrowLeft class="size-3.5" aria-hidden="true" /> Continuer mes achats
                    </Link>
                </div>

                <aside class="soft flex flex-[1_1_340px] flex-col gap-3.5 p-[26px]" aria-label="Récapitulatif">
                    <b class="text-[17px]">Récapitulatif</b>
                    <dl class="m-0 flex flex-col gap-2.5 text-sm">
                        <div class="flex justify-between"><dt>Sous-total</dt><dd class="m-0">{{ formatFcfa(quote.subtotal) }}</dd></div>
                        <div v-if="quote.discount" class="flex justify-between text-ok"><dt>Remise</dt><dd class="m-0">−{{ formatFcfa(quote.discount) }}</dd></div>
                        <div class="flex justify-between"><dt>Taxe ({{ quote.tax_rate }} %)</dt><dd class="m-0">{{ formatFcfa(quote.tax) }}</dd></div>
                        <div class="flex justify-between border-t border-navy-100 pt-3 text-lg font-bold"><dt>Total</dt><dd class="m-0">{{ formatFcfa(quote.total) }}</dd></div>
                    </dl>
                    <Link v-if="canCheckout" :href="route('checkout.show')" class="btn btn-gold">Passer au paiement <ArrowUpRight class="size-4" aria-hidden="true" /></Link>
                    <button v-else type="button" class="btn btn-gold" disabled>Passer au paiement</button>
                    <span class="flex items-center justify-center gap-1.5 text-xs muted">
                        <Lock class="size-3" aria-hidden="true" /> Paiement sécurisé<template v-if="methods.length"> · {{ methods.join(', ') }}</template>
                    </span>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
