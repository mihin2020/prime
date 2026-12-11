<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Award, BookOpen, Building2, CalendarDays } from 'lucide-vue-next';
import { routeOr } from '../types';

/** Encarts d'accès rapide (CDC §6.4) : Programmes, Agenda, Certificats, Espace organisation. */
</script>

<template>
    <section class="relative -mt-14" aria-label="Accès rapides">
        <ul class="wrap grid grid-cols-[repeat(auto-fit,minmax(min(100%,230px),1fr))] gap-4">
            <li>
                <Link :href="routeOr('programmes.index', undefined, routeOr('catalogue.index'))" class="card flex h-full items-center gap-3.5 p-[22px] text-ink no-underline shadow-[0_14px_34px_rgba(6,30,58,.1)]">
                    <BookOpen class="size-7 text-navy" aria-hidden="true" /><span><b class="block">Programmes</b><span class="text-[12px] muted">Certificats et modules</span></span>
                </Link>
            </li>
            <li>
                <Link :href="routeOr('agenda')" class="card flex h-full items-center gap-3.5 p-[22px] text-ink no-underline shadow-[0_14px_34px_rgba(6,30,58,.1)]">
                    <CalendarDays class="size-7 text-navy" aria-hidden="true" /><span><b class="block">Agenda</b><span class="text-[12px] muted">Sessions à venir</span></span>
                </Link>
            </li>
            <li>
                <Link :href="routeOr('certificates.verify.form')" class="card flex h-full items-center gap-3.5 p-[22px] text-ink no-underline shadow-[0_14px_34px_rgba(6,30,58,.1)]">
                    <Award class="size-7 text-navy" aria-hidden="true" /><span><b class="block">Certificats</b><span class="text-[12px] muted">Vérifier un diplôme</span></span>
                </Link>
            </li>
            <li>
                <Link :href="routeOr('login')" class="flex h-full items-center gap-3.5 rounded-card bg-gold p-[22px] text-navy-900 no-underline shadow-[0_14px_34px_rgba(6,30,58,.1)] hover:text-navy-900">
                    <Building2 class="size-7" aria-hidden="true" /><span><b class="block">Espace organisation</b><span class="text-[12px]">Mutuelles, entreprises</span></span>
                </Link>
            </li>
        </ul>
    </section>
</template>
