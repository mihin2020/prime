<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { routeOr } from '../types';

/** Offre organisations « Formez toute votre équipe » (CDC §6.2). */
</script>

<template>
    <section class="sec bg-navy-50">
        <div class="wrap flex flex-wrap items-center justify-between gap-10">
            <div class="flex flex-[1_1_460px] flex-col gap-3.5">
                <span class="eyebrow">Offre organisations</span>
                <h2 class="h2">Formez toute votre équipe</h2>
                <p class="muted">Inscrivez vos collaborateurs en quelques clics, suivez leur progression et recevez une facture unique. Tarifs de groupe selon le nombre de participants.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <Link :href="routeOr('devis')" class="btn btn-navy">Demander un devis équipe</Link>
                <Link :href="routeOr('offres.index')" class="btn btn-ghost">Voir les formules</Link>
            </div>
        </div>
    </section>
</template>
