<script setup lang="ts">
import { Landmark } from 'lucide-vue-next';

export interface CheckoutMethod {
    key: string;
    label: string;
    hint: string;
    badge: string;
    needs_phone: boolean;
    driver: string;
}

/** Choix du moyen de paiement (maquette Paiement) avec saisie du numéro mobile money. */
const props = defineProps<{ methods: CheckoutMethod[]; phoneError?: string; methodError?: string; idPrefix?: string }>();
const method = defineModel<string>('method', { required: true });
const phone = defineModel<string>('phone', { default: '' });
const prefix = props.idPrefix ?? 'pm';

const badgeClass: Record<string, string> = {
    OM: 'bg-[#FF7900] text-white',
    MOOV: 'bg-[#0057A8] text-white',
};
const isSimulated = (m: CheckoutMethod) => m.driver === 'simulated_mobile_money';
</script>

<template>
    <fieldset class="m-0 flex flex-col gap-3.5 border-0 p-0">
        <legend class="sr-only">Moyen de paiement</legend>
        <template v-for="m in methods" :key="m.key">
            <label
                class="flex cursor-pointer items-center gap-3.5 rounded-[14px] border px-[18px] py-4 text-sm"
                :class="method === m.key ? 'border-2 border-navy bg-navy-50' : 'border-line'"
            >
                <input v-model="method" type="radio" :name="`${prefix}-method`" :value="m.key" class="accent-navy" />
                <span class="flex h-[30px] w-11 shrink-0 items-center justify-center rounded-md text-[11px] font-bold" :class="badgeClass[m.badge] ?? 'bg-navy-50 text-navy'">
                    <Landmark v-if="m.badge === 'VIR'" class="size-[18px]" aria-hidden="true" />
                    <template v-else>{{ m.badge }}</template>
                </span>
                <span class="flex-1">
                    <b>{{ m.label }}</b>
                    <span v-if="isSimulated(m)" class="ml-2 rounded-full bg-gold-50 px-2 py-0.5 text-[11px] font-semibold text-gold-700">Simulation</span>
                    <br />
                    <span class="text-xs muted">{{ m.hint }}</span>
                </span>
            </label>
            <div v-if="method === m.key && m.needs_phone" class="flex flex-col gap-2.5 pb-1.5 pl-6 sm:pl-[58px]">
                <div class="field">
                    <label :for="`${prefix}-phone`">Numéro {{ m.label }}</label>
                    <input :id="`${prefix}-phone`" v-model="phone" type="tel" class="input" :class="{ 'is-err': phoneError }" placeholder="+226 07 12 34 56" autocomplete="tel" inputmode="tel" required />
                    <span v-if="phoneError" class="err-t">{{ phoneError }}</span>
                </div>
                <span class="help">Vous recevrez une demande de confirmation. Composez votre code secret uniquement sur votre téléphone.</span>
            </div>
        </template>
        <p v-if="!methods.length" class="m-0 text-sm muted">Aucun moyen de paiement n’est activé pour le moment. Contactez-nous.</p>
        <span v-if="methodError" class="err-t">{{ methodError }}</span>
    </fieldset>
</template>
