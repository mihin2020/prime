<script setup lang="ts">
import Placeholder from '@/components/site/Placeholder.vue';
import PageHero from '@/components/site/PageHero.vue';
import type { Instructor, ProgrammeSummary } from '@/components/programmes/types';
import { formatDay } from '@/components/programmes/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, MonitorPlay, PlayCircle, Award } from 'lucide-vue-next';

/** Liste des programmes certifiants (CDC §5.1, COH-14). */
defineProps<{ programmes: (ProgrammeSummary & { outcomes: string[]; instructors: Instructor[] })[] }>();

function period(p: ProgrammeSummary): string | null {
    const c = p.next_cohort;
    if (!c) return null;
    return `Du ${formatDay(c.starts_on, { day: 'numeric', month: 'long' })} au ${formatDay(c.ends_on, { day: 'numeric', month: 'long', year: 'numeric' })}`;
}
</script>

<template>
    <Head title="Programmes certifiants" />
    <PublicLayout active="certificates" whatsapp-message="Bonjour PRIME RISE ACADEMY, je souhaite des informations sur les programmes certifiants 2027.">
        <PageHero title="Programmes certifiants" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Certificats' }]" />

        <section class="sec">
            <div class="wrap flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4 text-center">
                    <h2 class="h2">12 semaines pour maîtriser un métier</h2>
                    <ul class="flex flex-wrap justify-center gap-3">
                        <li class="tag"><MonitorPlay class="size-4 text-gold-700" aria-hidden="true" /> En direct sur Zoom</li>
                        <li class="tag"><PlayCircle class="size-4 text-gold-700" aria-hidden="true" /> Séances enregistrées</li>
                        <li class="tag"><Award class="size-4 text-gold-700" aria-hidden="true" /> Certificat vérifiable</li>
                    </ul>
                </div>

                <p v-if="!programmes.length" class="soft p-6">Les prochains programmes certifiants seront bientôt annoncés.</p>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                    <article v-for="p in programmes" :key="p.ulid" class="card lift relative flex flex-col gap-4 p-3.5">
                        <div class="relative">
                            <Placeholder :label="p.title" class="aspect-[16/10] rounded-xl" />
                            <span v-if="p.badge" class="lvl absolute top-3 left-3">{{ p.badge }}</span>
                        </div>
                        <div class="flex flex-1 flex-col gap-3 px-1.5 pb-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span v-if="p.next_cohort" class="chip" :class="p.next_cohort.status === 'open' ? 'c-ok' : 'c-info'">{{ p.next_cohort.status_label }}</span>
                                <b class="ml-auto text-navy">{{ p.price_label }}</b>
                            </div>
                            <h3 class="text-[17px] leading-[1.35] font-semibold"><Link :href="p.url" class="text-ink no-underline after:absolute after:inset-0">{{ p.title }}</Link></h3>
                            <span v-if="period(p)" class="mt-auto flex items-center gap-2 border-t border-line pt-3 text-xs muted"><CalendarDays class="size-4 flex-none" aria-hidden="true" /> {{ period(p) }}</span>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
