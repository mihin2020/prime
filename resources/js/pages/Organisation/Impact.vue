<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Download } from 'lucide-vue-next';

/** Indicateurs d'impact : présence, progression et attestations téléchargeables (maquette OrgImpact). */
defineProps<{
    organization: string;
    summary: { counts: { active: number; certificates: number }; avg_attendance: number | null; avg_progress: number | null; has_attendance: boolean; has_progress: boolean };
    certificates: { id: string; number: string; title: string; holder: string; issued_at: string }[];
}>();
const pct = (v: number | null) => (v === null ? '–' : `${v} %`);
</script>

<template>
    <AppLayout space="organisation" title="Indicateurs d’impact" active="impact">
        <div class="flex flex-col gap-6">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="kpi"><b>{{ summary.counts.active }}</b><span>Collaborateurs inscrits</span></div>
                <div v-if="summary.has_progress" class="kpi"><b>{{ pct(summary.avg_progress) }}</b><span>Progression moyenne</span></div>
                <div v-if="summary.has_attendance" class="kpi"><b>{{ pct(summary.avg_attendance) }}</b><span>Taux de présence</span></div>
                <div class="kpi"><b>{{ summary.counts.certificates }}</b><span>Attestations délivrées</span></div>
            </div>
            <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-att">
                <h2 id="h-att" class="text-lg font-semibold">Attestations de vos collaborateurs</h2>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[560px]">
                        <thead><tr><th scope="col">Titulaire</th><th scope="col">Formation</th><th scope="col">Délivrée le</th><th scope="col"><span class="sr-only">Télécharger</span></th></tr></thead>
                        <tbody>
                            <tr v-if="!certificates.length"><td colspan="4" class="text-center muted">Aucune attestation délivrée pour le moment.</td></tr>
                            <tr v-for="c in certificates" :key="c.id"><td>{{ c.holder }}</td><td>{{ c.title }}<br /><span class="text-xs muted">{{ c.number }}</span></td><td>{{ formatDate(c.issued_at, { dateStyle: 'medium' }) }}</td>
                                <td class="text-right"><a :href="route('organisation.certificates.download', c.id)" class="btn btn-ghost btn-sm" :aria-label="`Télécharger l’attestation de ${c.holder}`"><Download class="size-3.5" aria-hidden="true" /> PDF</a></td></tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>