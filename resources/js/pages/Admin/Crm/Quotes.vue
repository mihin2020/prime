<script setup lang="ts">
import QuoteTabs from '@/components/site/admin/QuoteTabs.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { Link, router } from '@inertiajs/vue3';

/** Liste des devis chiffrés. */
interface Row { id: string; number: string; organization: string; status: string; status_label: string; tone: string; total: number; valid_until: string }
defineProps<{ quotes: { data: Row[]; links: { url: string | null; label: string; active: boolean }[] }; statuses: { value: string; label: string }[]; filters: { statut: string | null } }>();
</script>

<template>
    <AppLayout space="admin" title="Devis chiffrés" active="quotes">
        <div class="flex flex-col gap-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <QuoteTabs current="priced" class="!mb-0" />
                <div><label for="st" class="sr-only">Statut</label>
                    <select id="st" class="select min-h-9 w-44 text-[12px]" :value="filters.statut ?? ''" @change="router.get(route('admin.crm.quotes.index'), { statut: ($event.target as HTMLSelectElement).value || undefined }, { preserveState: true })">
                        <option value="">Tous les statuts</option><option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option>
                    </select></div>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl min-w-[640px] bg-white">
                    <thead><tr><th scope="col">Numéro</th><th scope="col">Organisation</th><th scope="col">Total HT + taxe</th><th scope="col">Validité</th><th scope="col">Statut</th></tr></thead>
                    <tbody>
                        <tr v-if="!quotes.data.length"><td colspan="5" class="text-center muted">Aucun devis. Ouvrez une demande reçue puis cliquez sur « Préparer le devis ».</td></tr>
                        <tr v-for="q in quotes.data" :key="q.id">
                            <td><Link :href="route('admin.crm.quotes.show', q.id)" class="font-semibold">{{ q.number }}</Link></td>
                            <td>{{ q.organization }}</td><td>{{ formatFcfa(q.total) }}</td><td>{{ formatDate(q.valid_until, { dateStyle: 'medium' }) }}</td>
                            <td><span class="chip" :class="q.tone">{{ q.status_label }}</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>