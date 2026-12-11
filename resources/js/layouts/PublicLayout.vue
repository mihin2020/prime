<script setup lang="ts">
import CookieBanner from '@/components/site/CookieBanner.vue';
import FloatingWhatsapp from '@/components/site/FloatingWhatsapp.vue';
import NewsletterForm from '@/components/site/NewsletterForm.vue';
import SiteFooter from '@/components/site/SiteFooter.vue';
import SiteHeader from '@/components/site/SiteHeader.vue';
import FlashToasts from '@/components/ui/FlashToasts.vue';
import { useShared } from '@/composables/useShared';
import { computed } from 'vue';

/**
 * Mise en page du site public : barre supérieure, en-tête, pied de page avec
 * lettre d'information, bouton WhatsApp flottant, bandeau cookies (CDC §5.2).
 */
defineProps<{ active?: string; whatsappMessage?: string }>();
const { modules } = useShared();
const newsletter = computed(() => modules.value?.site !== false && route().has('newsletter.subscribe'));
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <SiteHeader :active="active" />
        <main id="contenu" class="flex-1">
            <slot />
        </main>
        <SiteFooter>
            <template v-if="newsletter" #newsletter><NewsletterForm /></template>
        </SiteFooter>
        <FloatingWhatsapp :message="whatsappMessage" />
        <CookieBanner />
        <FlashToasts />
    </div>
</template>
