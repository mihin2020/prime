<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link } from '@inertiajs/vue3';
import { Award, CalendarCheck, TrendingUp, Users } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

/**
 * Tableau de bord de l'organisation (maquette OrgDashboard). Les données viennent de
 * `organisation.summary` (JSON) : taux de présence et progression sont masqués si les modules concernés sont absents.
 */
interface Learner { id: string; name: string; email: string; cohorts: number; courses: number; attendance_rate: number | null; progress: number | null; certificates: number }
interface Summary {
    organization: { name: string };
    counts: { members: number; active: number; invited: number; certificates: number; seats_available: number };
    avg_attendance: number | null; avg_progress: number | null; has_attendance: boolean; has_progress: boolean;
    learners: Learner[]; missions: { title: string; status: string; steps: { title: string; done: boolean }[] }[]; unpaid_orders: number;
}
const { user } = useShared();
const data = ref<Summary | null>(null);
const loading = ref(true);

onMounted(async () => {
    try {
        const res = await fetch(route('organisation.summary'), { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        data.value = (await res.json()).organization;
    } finally {
        loading.value = false;
    }
});
const pct = (v: number | null) => (v === null ? '–' : `${v} %`);
</script>

<template>
    <AppLayout space="organisation" title="Tableau de bord" active="dash">
        <div class="flex flex-col gap-6">
            <div class="soft flex flex-col gap-2 p-7">
                <span class="eyebrow">Espace organisation</span>
                <h2 class="text-2xl font-bold">Bonjour {{ user?.name }}</h2>
                <p v-if="data" class="muted">{{ data.organization.name }} : {{ data.counts.active }} collaborateur(s) actif(s), {{ data.counts.invited }} invitation(s) en attente.</p>
                <p v-else-if="!loading" class="muted">Aucune organisation n’est rattachée à votre compte. Contactez l’équipe PRIME RISE ACADEMY.</p>
            </div>

            <template v-if="data">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="kpi"><Users class="size-5 text-gold-700" aria-hidden="true" /><b>{{ data.counts.active }}</b><span>Collaborateurs inscrits</span></div>
                    <div v-if="data.has_progress" class="kpi"><TrendingUp class="size-5 text-gold-700" aria-hidden="true" /><b>{{ pct(data.avg_progress) }}</b><span>Progression moyenne</span></div>
                    <div v-if="data.has_attendance" class="kpi"><CalendarCheck class="size-5 text-gold-700" aria-hidden="true" /><b>{{ pct(data.avg_attendance) }}</b><span>Taux de présence</span></div>
                    <div class="kpi"><Award class="size-5 text-gold-700" aria-hidden="true" /><b>{{ data.counts.certificates }}</b><span>Attestations obtenues</span></div>
                </div>

                <p v-if="data.unpaid_orders" class="goldsoft p-4 text-sm">{{ data.unpaid_orders }} commande(s) en attente de règlement. <Link :href="route('organisation.billing')">Voir la facturation</Link></p>

                <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-suivi">
                    <div class="flex items-center justify-between"><h3 id="h-suivi" class="text-lg font-semibold">Suivi par collaborateur</h3><Link :href="route('organisation.members.index')" class="btn btn-ghost btn-sm">Gérer les collaborateurs</Link></div>
                    <div class="overflow-x-auto">
                        <table class="tbl min-w-[640px]">
                            <thead><tr><th scope="col">Collaborateur</th><th scope="col">Cohortes</th><th scope="col">Cours</th><th v-if="data.has_attendance" scope="col">Présence</th><th v-if="data.has_progress" scope="col">Progression</th><th scope="col">Attestations</th></tr></thead>
                            <tbody>
                                <tr v-if="!data.learners.length"><td colspan="6" class="text-center muted">Aucun collaborateur actif pour le moment.</td></tr>
                                <tr v-for="l in data.learners" :key="l.id"><td><b>{{ l.name }}</b><br /><span class="text-xs muted">{{ l.email }}</span></td><td>{{ l.cohorts }}</td><td>{{ l.courses }}</td><td v-if="data.has_attendance">{{ pct(l.attendance_rate) }}</td><td v-if="data.has_progress">{{ pct(l.progress) }}</td><td>{{ l.certificates }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section v-if="data.missions.length" class="card flex flex-col gap-2 p-5" aria-labelledby="h-miss">
                    <h3 id="h-miss" class="text-lg font-semibold">Accompagnements en cours</h3>
                    <Link v-for="(m, i) in data.missions" :key="i" :href="route('organisation.mission')" class="flex items-center justify-between text-sm"><span>{{ m.title }}</span><span class="muted">{{ m.steps.filter((s) => s.done).length }}/{{ m.steps.length }} étapes</span></Link>
                </section>
            </template>
        </div>
    </AppLayout>
</template>