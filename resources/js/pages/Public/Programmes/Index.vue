<script setup lang="ts">
import type { Instructor, ProgrammeSummary } from '@/components/programmes/types';
import { formatDay } from '@/components/programmes/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ArrowUpRight, CalendarDays, Clock, MonitorPlay, PlayCircle, Award } from 'lucide-vue-next';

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
        <section class="pagehead">
            <span aria-hidden="true" class="absolute -top-20 -right-15 size-80 rounded-full border-[44px] border-navy-100" />
            <span aria-hidden="true" class="absolute bottom-7 left-[6%] size-[18px] rotate-45 bg-gold" />
            <div class="wrap relative flex flex-wrap items-end justify-between gap-5 pt-16">
                <h1 class="pb-10 text-[31px] font-bold md:text-[42px]">Programmes certifiants</h1>
                <nav aria-label="Fil d’Ariane" class="flex gap-2 pb-10 text-sm">
                    <Link :href="route('home')" class="text-muted no-underline">Accueil</Link><span class="text-gold" aria-hidden="true">•</span><span class="font-medium text-navy">Certificats</span>
                </nav>
            </div>
        </section>

        <section class="sec">
            <div class="wrap flex flex-col gap-8">
                <div class="flex max-w-3xl flex-col gap-3">
                    <span class="eyebrow">Certificats en ligne 2027</span>
                    <h2 class="h2">12 semaines pour maîtriser un métier de la protection sociale</h2>
                    <p class="muted">100 % en ligne : 2 séances d’1 h par semaine en direct sur Zoom, toutes enregistrées et consultables en différé. Inscription par QR code, lien ou WhatsApp.</p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="soft flex gap-3 p-4 text-sm"><MonitorPlay class="size-5 flex-none text-navy" aria-hidden="true" /><span><b class="block">En direct sur Zoom</b><span class="muted">24 h de séances avec la formatrice</span></span></div>
                    <div class="soft flex gap-3 p-4 text-sm"><PlayCircle class="size-5 flex-none text-navy" aria-hidden="true" /><span><b class="block">Séances enregistrées</b><span class="muted">À revoir à votre rythme</span></span></div>
                    <div class="soft flex gap-3 p-4 text-sm"><Award class="size-5 flex-none text-navy" aria-hidden="true" /><span><b class="block">Certificat vérifiable</b><span class="muted">Présence minimale et validation finale</span></span></div>
                </div>

                <p v-if="!programmes.length" class="soft p-6">Les prochains programmes certifiants seront bientôt annoncés.</p>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                    <article v-for="p in programmes" :key="p.ulid" class="card flex flex-col overflow-hidden">
                        <div class="flex flex-col gap-2.5 p-[26px] text-white" :style="{ background: p.color ?? '#0A325D' }">
                            <span v-if="p.badge" class="lvl self-start" :class="{ 'bg-white!': p.badge === 'UEMOA' }">{{ p.badge === 'UEMOA' ? 'Conforme UEMOA 07/2009' : p.badge }}</span>
                            <h3 class="text-[19px] leading-[1.3] font-semibold text-white">{{ p.title }}</h3>
                        </div>
                        <div class="flex flex-1 flex-col gap-2.5 p-[22px] text-sm">
                            <span v-if="period(p)" class="flex gap-2"><CalendarDays class="size-4 flex-none text-navy" aria-hidden="true" /> {{ period(p) }}</span>
                            <span v-if="p.next_cohort" class="flex gap-2"><Clock class="size-4 flex-none text-navy" aria-hidden="true" /> {{ p.next_cohort.slots_label }}</span>
                            <span v-if="p.subtitle" class="muted">{{ p.subtitle }}</span>
                            <ul v-if="p.outcomes.length" class="m-0 flex list-disc flex-col gap-1 pl-5 text-[12px]">
                                <li v-for="o in p.outcomes" :key="o">{{ o }}</li>
                            </ul>
                            <div class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3">
                                <span>
                                    <span class="block text-xs muted">Tarif</span>
                                    <b class="text-navy">{{ p.price_label }}</b>
                                </span>
                                <span v-if="p.next_cohort" class="chip" :class="p.next_cohort.status === 'open' ? 'c-ok' : 'c-info'">{{ p.next_cohort.status_label }}</span>
                            </div>
                            <Link :href="p.url" class="btn btn-navy btn-sm self-start">Découvrir <ArrowUpRight class="size-4" aria-hidden="true" /></Link>
                        </div>
                    </article>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
