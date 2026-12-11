<script setup lang="ts">
import { Check, Lock } from 'lucide-vue-next';

/** En-tête simplifié du tunnel d'achat (maquette Paiement) : Panier → Paiement → Confirmation. */
const props = defineProps<{ step: 1 | 2 | 3 }>();
const steps = ['Panier', 'Paiement', 'Confirmation'];
</script>

<template>
    <header class="border-b border-line bg-white">
        <div class="wrap flex min-h-[76px] flex-wrap items-center justify-between gap-4 py-3">
            <a :href="route('home')" class="flex items-center gap-2.5 no-underline">
                <img src="/images/logo.png" alt="" width="44" height="42" class="h-[42px] w-11 object-contain" />
                <b class="text-navy">PRIME RISE ACADEMY</b>
            </a>
            <ol class="m-0 flex list-none flex-wrap items-center gap-[18px] p-0 text-sm" aria-label="Étapes de l’achat">
                <li v-for="(label, i) in steps" :key="label" class="flex items-center gap-2" :class="{ 'font-semibold': i + 1 === props.step, muted: i + 1 > props.step }" :aria-current="i + 1 === props.step ? 'step' : undefined">
                    <span class="stepdot" :class="{ done: i + 1 < props.step, on: i + 1 === props.step }">
                        <Check v-if="i + 1 < props.step" class="size-3.5" aria-hidden="true" />
                        <template v-else>{{ i + 1 }}</template>
                    </span>
                    {{ label }}
                </li>
            </ol>
            <span class="flex items-center gap-1.5 text-[12px] muted"><Lock class="size-3.5" aria-hidden="true" /> Paiement sécurisé</span>
        </div>
    </header>
</template>
