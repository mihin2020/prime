<script setup lang="ts">
/**
 * Champ piège invisible pour les humains (FORM-05) : un robot qui le remplit
 * voit son envoi refusé. Masqué hors écran plutôt que `display:none`.
 */
const model = defineModel<string>({ default: '' });
</script>

<template>
    <div class="absolute -left-[9999px] h-px w-px overflow-hidden" aria-hidden="true">
        <label>Ne pas remplir ce champ <input v-model="model" type="text" name="website" tabindex="-1" autocomplete="off" /></label>
    </div>
</template>
