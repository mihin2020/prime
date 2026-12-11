<script setup lang="ts">
import { formatFcfa } from '@/lib/format';
import { useDebounceFn } from '@vueuse/core';
import { Check, Loader2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { quoteUrl, type Estimate, type FormulaData, type SimulatorItem } from './types';

/**
 * Simulateur public d'estimation (OFF-07). Seuls les éléments cochés et les quantités
 * sont envoyés : le calcul (prix, remises) est fait par le serveur.
 */
const props = defineProps<{ sector: string; formulas: FormulaData[]; items: SimulatorItem[]; discounts: string[] }>();

const choice = ref<string>(props.formulas.find((f) => !f.is_quote)?.slug ?? (props.items.length ? '' : (props.formulas[0]?.slug ?? '')));
const checked = ref<string[]>([]);
const participants = ref(6);
const establishments = ref(1);
const estimate = ref<Estimate | null>(null);
const loading = ref(false);
const error = ref<string | null>(null);

const formula = computed(() => props.formulas.find((f) => f.slug === choice.value) ?? null);
const choices = computed(() => (formula.value ? formula.value.options : props.items));

watch(
    () => props.sector,
    () => {
        choice.value = props.formulas.find((f) => !f.is_quote)?.slug ?? (props.items.length ? '' : (props.formulas[0]?.slug ?? ''));
    },
);
watch(choice, () => {
    checked.value = [];
});

function xsrf(): string {
    const m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
    return m ? decodeURIComponent(m[1]) : '';
}

async function run() {
    loading.value = true;
    error.value = null;
    try {
        const res = await fetch(route('offres.simulate'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
            body: JSON.stringify({
                formula: choice.value || null,
                sector: props.sector,
                items: checked.value,
                participants: participants.value,
                establishments: establishments.value,
            }),
        });
        if (!res.ok) throw new Error(String(res.status));
        estimate.value = (await res.json()) as Estimate;
    } catch {
        error.value = 'L’estimation n’a pas pu être calculée. Vérifiez les nombres saisis puis réessayez.';
    } finally {
        loading.value = false;
    }
}

const debounced = useDebounceFn(run, 300);
watch([choice, checked, participants, establishments], () => debounced(), { deep: true, immediate: true });

const devis = computed(() => quoteUrl({ formula: choice.value || null, items: checked.value, participants: participants.value }));
</script>

<template>
    <form class="card flex flex-col gap-3.5 p-6 sm:p-7" aria-labelledby="simulateur-titre" @submit.prevent="run">
        <h3 id="simulateur-titre" class="text-xl">Simulateur</h3>

        <div class="field">
            <label for="sim-formule">Base de l’estimation</label>
            <select id="sim-formule" v-model="choice" class="select">
                <option v-if="items.length" value="">Composer à la carte</option>
                <option v-for="f in formulas" :key="f.slug" :value="f.slug">Formule {{ f.name }}{{ f.is_quote ? ' (sur devis)' : '' }}</option>
            </select>
        </div>

        <div v-if="formula && formula.included.length" class="flex flex-col gap-1.5 text-sm">
            <span class="text-[12px] muted">Inclus dans la formule</span>
            <span v-for="it in formula.included" :key="it.slug" class="flex items-center gap-2"><Check class="size-4 text-ok" aria-hidden="true" /> {{ it.title }}</span>
        </div>

        <fieldset v-if="choices.length" class="flex flex-col gap-2.5">
            <legend class="mb-2 text-[12px] muted">{{ formula ? 'Options' : 'Éléments à inclure' }}</legend>
            <label
                v-for="c in choices"
                :key="c.slug"
                class="check rounded-xl p-3"
                :class="checked.includes(c.slug) ? 'border-2 border-navy bg-navy-50' : 'border border-line'"
            >
                <input v-model="checked" type="checkbox" :value="c.slug" />
                <span>{{ c.title }} · <span class="muted">{{ c.price_label }}</span></span>
            </label>
        </fieldset>

        <div class="grid grid-cols-2 gap-3">
            <div class="field">
                <label for="sim-participants">Nombre de participants</label>
                <input id="sim-participants" v-model.number="participants" class="input" type="number" min="1" max="1000" inputmode="numeric" />
            </div>
            <div class="field">
                <label for="sim-etablissements">Nombre d’établissements</label>
                <input id="sim-etablissements" v-model.number="establishments" class="input" type="number" min="1" max="100" inputmode="numeric" />
            </div>
        </div>

        <div class="soft flex flex-col gap-1.5 p-4 text-sm" aria-live="polite">
            <template v-if="estimate && estimate.is_quote">
                <span class="font-semibold">Cette formule est établie sur devis.</span>
                <span class="muted">Le tarif dépend de votre contexte : demandez un devis précis, le premier entretien de cadrage est offert.</span>
            </template>
            <template v-else-if="estimate">
                <span v-for="l in estimate.lines" :key="l.key" class="flex justify-between gap-3">
                    <span>{{ l.label }}<br /><span class="text-xs muted">{{ l.detail }}</span></span>
                    <span class="shrink-0">{{ l.amount === null ? 'Sur devis' : formatFcfa(l.amount) }}</span>
                </span>
                <span class="flex justify-between border-t border-navy-100 pt-2"><span>Sous-total HT</span><span>{{ formatFcfa(estimate.subtotal) }}</span></span>
                <span v-if="estimate.discount" class="flex justify-between text-ok">
                    <span>{{ estimate.discount.label }}</span><span>− {{ formatFcfa(estimate.discount.amount) }}</span>
                </span>
                <span class="flex justify-between border-t border-navy-100 pt-2 text-base font-bold">
                    <span>Estimation HT</span><span>{{ formatFcfa(estimate.total) }}</span>
                </span>
                <span v-if="estimate.has_quote_items" class="text-xs muted">Les éléments « sur devis » ne sont pas chiffrés dans cette estimation.</span>
            </template>
            <span v-else-if="loading" class="inline-flex items-center gap-2 muted"><Loader2 class="size-4 animate-spin" aria-hidden="true" /> Calcul en cours…</span>
            <span v-if="error" class="err-t">{{ error }}</span>
            <span v-if="discounts.length && !estimate?.discount" class="text-xs muted">Remises automatiques : {{ discounts.join(' · ') }}.</span>
        </div>

        <a v-if="devis" :href="devis" class="btn btn-gold">Transformer en demande de devis</a>
        <p class="text-xs muted">Estimation indicative, hors taxes, hors frais de salle et de déplacement. Le devis définitif suit l’entretien de cadrage.</p>
    </form>
</template>
