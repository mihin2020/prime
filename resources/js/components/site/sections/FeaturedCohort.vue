<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { routeOr, type CohortFeedItem } from '../types';

/**
 * Prochain programme certifiant avec compte à rebours jusqu'au démarrage (CDC §6.2).
 * Le compte à rebours est mis à jour chaque minute (pas d'annonce répétée aux lecteurs d'écran).
 */
const props = defineProps<{ cohort: CohortFeedItem | null }>();
const now = ref(Date.now());
let timer: ReturnType<typeof setInterval> | undefined;
onMounted(() => (timer = setInterval(() => (now.value = Date.now()), 60_000)));
onUnmounted(() => clearInterval(timer));

const parts = computed(() => {
    if (!props.cohort) return null;
    const diff = Math.max(0, new Date(`${props.cohort.date}T19:00:00Z`).getTime() - now.value);
    const d = Math.floor(diff / 86_400_000);
    const h = Math.floor((diff % 86_400_000) / 3_600_000);
    const m = Math.floor((diff % 3_600_000) / 60_000);
    return { d, h, m };
});
const pad = (n: number) => String(n).padStart(2, '0');
</script>

<template>
    <section v-if="cohort && parts" class="sec">
        <div class="wrap flex flex-wrap items-center gap-10 rounded-[28px] bg-navy !px-6 py-12 text-white md:!px-12">
            <div class="flex flex-[1_1_460px] flex-col gap-4">
                <span class="eyebrow !text-[#e9d3a3]">Prochaine cohorte · {{ formatDate(cohort.date, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) }}</span>
                <h2 class="h2 !text-white">Certificat « {{ cohort.title }} »</h2>
                <p class="text-[#c9d5e6]">{{ cohort.slots_label ?? 'Séances en direct sur Zoom' }}, toutes les séances enregistrées.</p>
                <div class="flex flex-wrap gap-3">
                    <Link :href="cohort.url ?? routeOr('agenda')" class="btn btn-gold">Je m’inscris</Link>
                    <span class="tag border-[#2a5283] bg-transparent text-gold-100">Conforme au règlement n°07/2009/CM/UEMOA</span>
                </div>
            </div>
            <div class="grid flex-[0_1_380px] grid-cols-4 gap-2.5 text-center" role="timer" aria-live="off" :aria-label="`Démarrage dans ${parts.d} jours, ${parts.h} heures et ${parts.m} minutes`">
                <div class="rounded-[14px] bg-navy-700 px-1 py-4"><b class="block text-[30px] text-gold">{{ parts.d }}</b><span class="text-xs text-[#c9d5e6]">jours</span></div>
                <div class="rounded-[14px] bg-navy-700 px-1 py-4"><b class="block text-[30px] text-gold">{{ pad(parts.h) }}</b><span class="text-xs text-[#c9d5e6]">heures</span></div>
                <div class="rounded-[14px] bg-navy-700 px-1 py-4"><b class="block text-[30px] text-gold">{{ pad(parts.m) }}</b><span class="text-xs text-[#c9d5e6]">min</span></div>
                <div class="rounded-[14px] bg-navy-700 px-1 py-4">
                    <b class="block text-[30px] text-gold">{{ cohort.seats_left ?? '—' }}</b><span class="text-xs text-[#c9d5e6]">places</span>
                </div>
            </div>
        </div>
    </section>
</template>
