<script setup lang="ts">
import Counter from '../Counter.vue';
import type { KeyFigure } from '../types';

/** Chiffres clés en compteurs animés (CDC §6.1). Masqué si aucun chiffre n'est renseigné. */
withDefaults(defineProps<{ figures: KeyFigure[]; spaced?: boolean }>(), { spaced: true });
</script>

<template>
    <section v-if="figures.length" :class="spaced ? 'px-6 pt-14 md:pt-[88px]' : 'px-6'" aria-label="Chiffres clés">
        <dl class="wrap grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-6 rounded-[28px] bg-navy !px-8 py-11 text-white md:!px-10">
            <div v-for="f in figures" :key="f.id" class="flex flex-col-reverse gap-1">
                <dt class="text-[#c9d5e6]">{{ f.label }}</dt>
                <dd class="text-[39px] font-bold text-gold"><Counter :value="f.value" /><template v-if="f.suffix"> {{ f.suffix }}</template></dd>
            </div>
        </dl>
    </section>
</template>
