<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatNumber } from '@/lib/format';

defineProps<{ kpis: { label: string; value: number | string; hint?: string }[] }>();
</script>

<template>
    <AppLayout space="admin" title="Tableau de bord" active="dash">
        <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Indicateurs">
            <div v-for="k in kpis" :key="k.label" class="kpi">
                <span class="text-[12px] muted">{{ k.label }}</span>
                <b>{{ typeof k.value === 'number' ? formatNumber(k.value) : k.value }}</b>
                <span v-if="k.hint" class="chip c-info self-start">{{ k.hint }}</span>
            </div>
        </section>
    </AppLayout>
</template>
