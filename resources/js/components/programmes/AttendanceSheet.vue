<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Save } from 'lucide-vue-next';
import { watch } from 'vue';
import type { AttendanceRow } from './types';

/**
 * Feuille de présence d'une séance (COH-08) : saisie manuelle par l'administration
 * ou par le formateur du programme. `action` = URL PUT de la route de présence.
 */
const props = defineProps<{ rows: AttendanceRow[]; action: string; readonly?: boolean }>();

const form = useForm({ rows: props.rows.map((r) => ({ user: r.user, present: r.present, minutes: r.minutes })) });
watch(
    () => props.rows,
    (rows) => {
        form.rows = rows.map((r) => ({ user: r.user, present: r.present, minutes: r.minutes }));
        form.defaults();
    },
);

function allPresent(value: boolean) {
    form.rows.forEach((r) => (r.present = value));
}

function submit() {
    form.put(props.action, { preserveScroll: true });
}
</script>

<template>
    <form class="flex flex-col gap-4" @submit.prevent="submit">
        <p v-if="!rows.length" class="soft p-4 text-sm">Aucun inscrit actif dans cette cohorte pour le moment.</p>
        <template v-else>
            <div v-if="!readonly" class="flex flex-wrap gap-2">
                <button type="button" class="btn btn-ghost btn-sm" @click="allPresent(true)">Tous présents</button>
                <button type="button" class="btn btn-ghost btn-sm" @click="allPresent(false)">Tous absents</button>
            </div>
            <div class="overflow-x-auto">
                <table class="tbl min-w-[560px] bg-white">
                    <thead>
                        <tr><th scope="col">Inscrit</th><th scope="col" class="w-32">Présent</th><th scope="col" class="w-40">Minutes suivies</th></tr>
                    </thead>
                    <tbody>
                        <tr v-for="(row, i) in rows" :key="row.user">
                            <td>
                                <span class="flex items-center gap-2.5"><span class="av size-8 text-xs">{{ row.initials }}</span><span><b class="block font-medium">{{ row.name }}</b><span class="text-xs muted">{{ row.email }}</span></span></span>
                            </td>
                            <td>
                                <label class="check"><input v-model="form.rows[i].present" type="checkbox" :disabled="readonly" :aria-label="`Présence de ${row.name}`" /> {{ form.rows[i].present ? 'Oui' : 'Non' }}</label>
                            </td>
                            <td>
                                <input v-model.number="form.rows[i].minutes" type="number" min="0" max="1440" class="input min-h-9 w-28" :disabled="readonly" :aria-label="`Minutes suivies par ${row.name}`" />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <span v-if="Object.keys(form.errors).length" class="err-t">Vérifiez la saisie : certaines valeurs sont invalides.</span>
            <button v-if="!readonly" type="submit" class="btn btn-navy self-end" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer la présence</button>
        </template>
    </form>
</template>
