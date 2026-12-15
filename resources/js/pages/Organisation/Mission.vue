<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Check, Circle } from 'lucide-vue-next';

/** Accompagnement en cours : démarche en 5 étapes (maquette OrgAccompagnement). */
defineProps<{ organization: string; missions: { title: string; status: string; starts_on: string | null; ends_on: string | null; steps: { title: string; done: boolean }[] }[] }>();
const labels: Record<string, string> = { planned: 'Planifiée', in_progress: 'En cours', done: 'Terminée', cancelled: 'Annulée' };
</script>

<template>
    <AppLayout space="organisation" title="Mon accompagnement" active="mission">
        <div class="flex flex-col gap-6">
            <p v-if="!missions.length" class="soft p-6 text-sm">Aucun accompagnement en cours. Il apparaît ici dès l’acceptation de votre devis.</p>
            <section v-for="(m, i) in missions" :key="i" class="card flex flex-col gap-4 p-5" :aria-label="m.title">
                <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="text-xl font-semibold">{{ m.title }}</h2><span class="chip" :class="m.status === 'done' ? 'c-ok' : 'c-warn'">{{ labels[m.status] ?? m.status }}</span></div>
                <p v-if="m.starts_on" class="muted text-sm">Du {{ formatDate(m.starts_on, { dateStyle: 'medium' }) }}<template v-if="m.ends_on"> au {{ formatDate(m.ends_on, { dateStyle: 'medium' }) }}</template></p>
                <ol class="grid gap-3 md:grid-cols-5">
                    <li v-for="(s, j) in m.steps" :key="j" class="soft flex items-center gap-2 p-3 text-sm"><component :is="s.done ? Check : Circle" class="size-4" :class="s.done ? 'text-ok' : 'text-muted'" aria-hidden="true" /><span :class="{ 'font-semibold': s.done }">{{ s.title }}</span><span class="sr-only">{{ s.done ? '(terminée)' : '(à venir)' }}</span></li>
                </ol>
            </section>
        </div>
    </AppLayout>
</template>