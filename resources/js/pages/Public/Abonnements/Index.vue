<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatFcfa } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { BookOpen, Check } from 'lucide-vue-next';

/** Tarifs des abonnements à l'Académie (CDC §15.2). */
interface PlanRow {
    ulid: string;
    name: string;
    description: string | null;
    price: number;
    period_label: string;
    period_unit: string;
    trial_days: number;
    courses: string[];
    trial_available: boolean;
    purchasable: boolean;
    block_reason: string | null;
}

defineProps<{ plans: PlanRow[] }>();

function subscribe(p: PlanRow) {
    router.post(route('cart.add'), { type: 'subscription', ulid: p.ulid, quantity: 1 });
}
</script>

<template>
    <PublicLayout active="abonnements">
        <Head title="Abonnements" />
        <section class="wrap sec">
            <p class="eyebrow">Académie</p>
            <h1 class="h2">Abonnements</h1>
            <p class="muted mt-2 max-w-2xl">Un accès continu aux cours en ligne de l’Académie. Annulation possible à tout moment : l’accès reste ouvert jusqu’à la fin de la période payée.</p>

            <p v-if="!plans.length" class="card mt-8 p-6 muted">Aucune formule d’abonnement n’est proposée pour le moment.</p>
            <div v-else class="mt-8 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
                <article v-for="p in plans" :key="p.ulid" class="card flex flex-col gap-4 p-6">
                    <div>
                        <h2 class="text-lg font-bold text-navy">{{ p.name }}</h2>
                        <p class="text-xs muted">Formule {{ p.period_label }}</p>
                    </div>
                    <p class="text-3xl font-extrabold text-navy">{{ formatFcfa(p.price) }}<span class="text-sm font-medium muted"> / {{ p.period_unit }}</span></p>
                    <p v-if="p.description" class="text-sm">{{ p.description }}</p>
                    <p v-if="p.trial_available" class="chip c-gold self-start">Essai gratuit de {{ p.trial_days }} jours</p>
                    <ul v-if="p.courses.length" class="flex flex-col gap-1 text-sm">
                        <li v-for="c in p.courses" :key="c" class="flex items-start gap-2"><Check class="mt-0.5 size-4 shrink-0 text-ok" aria-hidden="true" /> {{ c }}</li>
                    </ul>
                    <p v-else class="flex items-center gap-2 text-sm muted"><BookOpen class="size-4" aria-hidden="true" /> Catalogue de cours précisé à l’inscription.</p>
                    <div class="mt-auto">
                        <button type="button" class="btn btn-gold w-full" :disabled="!p.purchasable" @click="subscribe(p)">{{ p.trial_available ? 'Commencer l’essai' : 'S’abonner' }}</button>
                        <p v-if="p.block_reason" class="help mt-2">{{ p.block_reason }}</p>
                    </div>
                </article>
            </div>
        </section>
    </PublicLayout>
</template>
