<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Check, Clock, Plus } from 'lucide-vue-next';
import { computed } from 'vue';
import { quoteUrl, type FormulaData } from './types';

/** Carte de formule (maquette Formules) : prix, durée, éléments inclus, options, échéancier. */
const props = defineProps<{ formula: FormulaData }>();
const devis = computed(() => quoteUrl({ formula: props.formula.slug }));
</script>

<template>
    <div :id="`formule-${formula.slug}`" class="card flex scroll-mt-32 flex-col gap-3.5 p-6 sm:p-[30px]" :class="formula.is_featured ? 'border-2 border-navy' : ''">
        <span v-if="formula.badge" class="chip c-gold self-start">{{ formula.badge }}</span>
        <b class="text-[22px]">{{ formula.name }}</b>
        <span v-if="formula.audience" class="text-sm muted">{{ formula.audience }}</span>
        <span>
            <span class="text-[13px] muted">{{ formula.price_prefix }}</span><br />
            <b class="text-[28px] leading-tight text-navy">{{ formula.price_amount_label }}</b>
            <span v-if="!formula.is_quote" class="text-sm muted"> HT</span>
        </span>
        <span v-if="formula.duration" class="tag self-start"><Clock class="size-3.5" aria-hidden="true" /> {{ formula.duration }}</span>
        <p v-if="formula.description" class="text-sm muted">{{ formula.description }}</p>
        <template v-if="formula.show_details">
            <hr class="w-full border-0 border-t border-line" />
            <b v-if="formula.included.length" class="text-[13px] muted">Inclus</b>
            <ul class="m-0 flex list-none flex-col gap-2 p-0">
                <li v-for="it in formula.included" :key="it.slug" class="flex gap-2.5 text-sm">
                    <Check class="size-[18px] shrink-0 text-ok" aria-hidden="true" />
                    <span><Link v-if="it.url" :href="it.url" class="text-ink no-underline hover:text-gold-700">{{ it.title }}</Link><template v-else>{{ it.title }}</template><span v-if="it.quantity > 1" class="muted"> × {{ it.quantity }}</span></span>
                </li>
            </ul>
            <template v-if="formula.options.length">
                <b class="text-[13px] muted">En option</b>
                <ul class="m-0 flex list-none flex-col gap-2 p-0">
                    <li v-for="it in formula.options" :key="it.slug" class="flex gap-2.5 text-sm">
                        <Plus class="size-[18px] shrink-0 text-gold-700" aria-hidden="true" />
                        <span>{{ it.title }} <span class="muted">· {{ it.price_label }}</span></span>
                    </li>
                </ul>
            </template>
        </template>
        <p v-if="formula.installments.length" class="text-[13px] muted"><b class="font-medium text-ink">Paiement :</b> {{ formula.installments.join(' · ') }}</p>
        <a v-if="devis" :href="devis" class="btn btn-navy mt-auto">{{ formula.is_quote ? 'Demander un devis' : 'Choisir cette formule' }}</a>
    </div>
</template>
