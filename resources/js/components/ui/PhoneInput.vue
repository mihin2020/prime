<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { countries, splitPhone } from '@/lib/countries';
import { ref, watch } from 'vue';
import CountrySelect from './CountrySelect.vue';

/** Téléphone : indicatif choisi par drapeau puis numéro. La valeur envoyée est « +226 70 00 00 00 », ou vide. */
const props = defineProps<{ id: string; invalid?: boolean; country?: string; placeholder?: string; disabled?: boolean; required?: boolean }>();
const model = defineModel<string>({ required: true });
const { page } = useShared();
const list = countries(page.props.locale);
const start = splitPhone(model.value ?? '', list, props.country ?? 'BF');
const code = ref(start.code);
const national = ref(start.national);
const compose = () => {
    const n = national.value.trim();
    return n ? `+${list.find((c) => c.code === code.value)?.dial ?? ''} ${n}` : '';
};

watch([code, national], () => (model.value = compose()));
watch(model, (v) => {
    if (v === compose()) return;
    const next = splitPhone(v ?? '', list, code.value);
    code.value = next.code;
    national.value = next.national;
});
watch(
    () => props.country,
    (c) => c && (code.value = c),
);
</script>

<template>
    <div class="flex">
        <CountrySelect :id="`${id}-country`" v-model="code" compact label="Indicatif" />
        <input :id="id" v-model="national" type="tel" inputmode="tel" autocomplete="tel-national" class="input min-w-0 !rounded-l-none" :class="{ 'is-err': invalid }" :placeholder="placeholder ?? '70 00 00 00'" :disabled="disabled" :required="required" :aria-invalid="invalid || undefined" />
    </div>
</template>
