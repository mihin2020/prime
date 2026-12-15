<script setup lang="ts">
import { Check, Eye, EyeOff } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Mot de passe avec affichage à la demande ; `rules` montre les critères à remplir pendant la saisie. */
defineProps<{ id: string; invalid?: boolean; autocomplete?: string; rules?: boolean }>();
const model = defineModel<string>({ required: true });
const show = ref(false);
const checks = computed(() => [
    { label: '12 caractères', ok: model.value.length >= 12 },
    { label: 'des lettres', ok: /\p{L}/u.test(model.value) },
    { label: 'des chiffres', ok: /\d/.test(model.value) },
]);
</script>

<template>
    <div class="flex flex-col gap-2">
        <div class="relative">
            <input :id="id" v-model="model" :type="show ? 'text' : 'password'" class="input pr-12" :class="{ 'is-err': invalid }" :autocomplete="autocomplete ?? 'current-password'" :aria-describedby="rules ? `${id}-rules` : undefined" required />
            <button type="button" class="absolute top-1/2 right-1.5 flex size-9 -translate-y-1/2 cursor-pointer items-center justify-center rounded-full border-0 bg-transparent text-muted hover:text-navy" :aria-label="show ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" @click="show = !show">
                <EyeOff v-if="show" class="size-[18px]" aria-hidden="true" /><Eye v-else class="size-[18px]" aria-hidden="true" />
            </button>
        </div>
        <ul v-if="rules" :id="`${id}-rules`" class="m-0 flex list-none flex-wrap gap-x-4 gap-y-1 p-0 text-[12px]">
            <li v-for="c in checks" :key="c.label" class="inline-flex items-center gap-1.5" :class="c.ok ? 'text-ok' : 'text-muted'">
                <span class="flex size-4 items-center justify-center rounded-full border" :class="c.ok ? 'border-ok bg-ok text-white' : 'border-line'"><Check v-if="c.ok" class="size-3" aria-hidden="true" /></span>{{ c.label }}
            </li>
        </ul>
    </div>
</template>
