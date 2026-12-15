<script setup lang="ts">
import LineChart from '@/components/metier/LineChart.vue';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';

/** Indicateur d'impact : valeur de départ, cible, mesures datées et courbe. */
const props = defineProps<{ indicator: { ulid: string; name: string; unit: string | null; baseline: number; target: number; measurements: { date: string; value: number; note: string | null }[] } }>();
const { can, hasRole } = useShared();
const manage = hasRole('super-admin') || can('metier.survey.manage');
const form = useForm({ measured_on: new Date().toISOString().slice(0, 10), value: '' as number | '', note: '' });
const last = () => props.indicator.measurements.at(-1)?.value;
const progress = () => (last() === undefined ? null : Math.round(((last()! - props.indicator.baseline) / (props.indicator.target - props.indicator.baseline || 1)) * 100));
</script>

<template>
    <AppLayout space="admin" :title="indicator.name" active="metier">
        <div class="flex flex-col gap-6">
            <p>Départ <b>{{ indicator.baseline }} {{ indicator.unit }}</b> · Cible <b>{{ indicator.target }} {{ indicator.unit }}</b> · Dernière mesure <b>{{ last() ?? '—' }} {{ indicator.unit }}</b><template v-if="progress() !== null"> · Avancement <b>{{ progress() }} %</b> de l’objectif</template></p>
            <section class="card p-5"><LineChart :points="indicator.measurements.map((m) => ({ date: m.date, value: m.value }))" :baseline="indicator.baseline" :target="indicator.target" :unit="indicator.unit" /></section>
            <section class="card p-5" aria-labelledby="h-m"><h2 id="h-m" class="h2 mb-3">Mesures</h2>
                <table class="tbl bg-white"><thead><tr><th scope="col">Date</th><th scope="col">Valeur</th><th scope="col">Note</th></tr></thead><tbody><tr v-for="m in indicator.measurements" :key="m.date + m.value"><td>{{ m.date }}</td><td>{{ m.value }} {{ indicator.unit }}</td><td>{{ m.note }}</td></tr></tbody></table>
                <form v-if="manage" class="mt-4 grid items-end gap-3 md:grid-cols-4" @submit.prevent="form.post(route('admin.metier.indicators.measure', indicator.ulid), { preserveScroll: true, onSuccess: () => form.reset('value', 'note') })">
                    <div class="field"><label for="m-d">Date</label><input id="m-d" v-model="form.measured_on" type="date" class="input" required /></div>
                    <div class="field"><label for="m-v">Valeur</label><input id="m-v" v-model.number="form.value" type="number" step="any" class="input" required /></div>
                    <div class="field"><label for="m-n">Note</label><input id="m-n" v-model="form.note" class="input" /></div><div><button class="btn btn-navy btn-sm" :disabled="form.processing">Ajouter</button></div></form>
            </section>
        </div>
    </AppLayout>
</template>
