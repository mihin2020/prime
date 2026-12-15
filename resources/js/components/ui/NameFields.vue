<script setup lang="ts">
import { ref, watch } from 'vue';

/**
 * Nom et prénom en deux champs pour les formulaires qui enregistrent une seule identité :
 * la valeur transmise est « Prénom Nom », vide tant que l'un des deux manque.
 */
const props = defineProps<{ id: string; error?: string; pill?: boolean; firstName?: string | null; lastName?: string | null }>();
const model = defineModel<string>({ required: true });
const words = (model.value ?? '').trim().split(/\s+/).filter(Boolean);
const last = ref(props.lastName || (words[words.length - 1] ?? ''));
const first = ref(props.firstName || words.slice(0, -1).join(' '));
const full = () => (last.value.trim() && first.value.trim() ? `${first.value.trim()} ${last.value.trim()}` : '');

watch([last, first], () => (model.value = full()));
watch(model, (v) => {
    if (!v && full()) last.value = first.value = '';
});
</script>

<template>
    <div class="field">
        <label :for="`${id}-last`">Nom *</label>
        <input :id="`${id}-last`" v-model="last" class="input" :class="{ pill, 'is-err': error && !last.trim() }" autocomplete="family-name" required maxlength="80" />
        <span v-if="error" class="err-t">{{ !last.trim() || !first.trim() ? 'Renseignez le nom et le prénom.' : error }}</span>
    </div>
    <div class="field">
        <label :for="`${id}-first`">Prénom *</label>
        <input :id="`${id}-first`" v-model="first" class="input" :class="{ pill, 'is-err': error && !first.trim() }" autocomplete="given-name" required maxlength="80" />
    </div>
</template>
