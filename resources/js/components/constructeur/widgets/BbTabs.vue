<script setup lang="ts">
import { ref, useId } from 'vue';

defineProps<{ items: { label: string; html: string }[] }>();
const on = ref(0);
const id = useId();
</script>

<template>
    <div data-bb-live>
        <div class="flex flex-wrap gap-1 border-b border-line" role="tablist">
            <button v-for="(t, i) in items" :id="`${id}-t${i}`" :key="i" type="button" role="tab" class="cursor-pointer border-0 border-b-2 bg-transparent px-4 py-3 text-sm font-semibold" :class="on === i ? 'border-gold text-navy' : 'border-transparent text-muted'" :aria-selected="on === i" :aria-controls="`${id}-p`" @click="on = i">{{ t.label }}</button>
        </div>
        <div :id="`${id}-p`" role="tabpanel" :aria-labelledby="`${id}-t${on}`" class="bb-rich py-5" v-html="items[on]?.html ?? ''" />
    </div>
</template>
