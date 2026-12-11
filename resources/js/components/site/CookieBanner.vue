<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { onMounted, ref, watch } from 'vue';
import { consentPanelOpen, readConsent, saveConsent } from './consent';
import { routeOr } from './types';

/**
 * Bandeau de consentement aux cookies (SV-COM-06, maquette Etats) :
 * tout accepter, tout refuser, ou personnaliser par catégorie.
 */
const visible = ref(false);
const custom = ref(false);
const analytics = ref(false);
const chat = ref(false);

onMounted(() => {
    const c = readConsent();
    if (!c) visible.value = true;
    else {
        analytics.value = c.analytics;
        chat.value = c.chat;
    }
});

watch(consentPanelOpen, (open) => {
    if (open) {
        const c = readConsent();
        analytics.value = c?.analytics ?? false;
        chat.value = c?.chat ?? false;
        custom.value = true;
        visible.value = true;
        consentPanelOpen.value = false;
    }
});

function decide(a: boolean, c: boolean) {
    saveConsent({ analytics: a, chat: c });
    visible.value = false;
    custom.value = false;
}
</script>

<template>
    <section
        v-if="visible"
        class="card fixed inset-x-3 bottom-3 z-50 flex flex-col gap-3 p-[22px] shadow-[0_-10px_40px_rgba(6,30,58,.12)] sm:right-auto sm:left-5 sm:max-w-[440px]"
        role="region"
        aria-labelledby="cookie-title"
    >
        <b id="cookie-title" class="text-[15px]">Votre vie privée</b>
        <p class="text-[13px] muted">
            Nous utilisons des cookies nécessaires au fonctionnement du site et, avec votre accord, des cookies de mesure d’audience et de discussion en ligne.
            <Link :href="routeOr('pages.cookies')" class="font-medium">En savoir plus</Link>
        </p>
        <fieldset v-if="custom" class="flex flex-col gap-2.5 border-0 p-0">
            <legend class="sr-only">Catégories de cookies</legend>
            <label class="check text-[13px]"><input type="checkbox" checked disabled /> <span><b>Nécessaires</b> · toujours actifs (session, sécurité, panier)</span></label>
            <label class="check text-[13px]"><input v-model="analytics" type="checkbox" /> <span><b>Mesure d’audience</b> · statistiques de fréquentation</span></label>
            <label class="check text-[13px]"><input v-model="chat" type="checkbox" /> <span><b>Discussion en ligne</b> · fenêtre de discussion instantanée</span></label>
        </fieldset>
        <div class="flex flex-wrap gap-2">
            <template v-if="custom">
                <button type="button" class="btn btn-navy btn-sm" @click="decide(analytics, chat)">Enregistrer mes choix</button>
                <button type="button" class="btn btn-ghost btn-sm" @click="decide(true, true)">Tout accepter</button>
            </template>
            <template v-else>
                <button type="button" class="btn btn-navy btn-sm" @click="decide(true, true)">Tout accepter</button>
                <button type="button" class="btn btn-ghost btn-sm" @click="decide(false, false)">Tout refuser</button>
                <button type="button" class="btn btn-sm text-navy" @click="custom = true">Personnaliser</button>
            </template>
        </div>
    </section>
</template>
