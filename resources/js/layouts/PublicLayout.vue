<script setup lang="ts">
import FloatingWhatsapp from '@/components/site/FloatingWhatsapp.vue';
import SiteFooter from '@/components/site/SiteFooter.vue';
import SiteHeader from '@/components/site/SiteHeader.vue';
import FlashToasts from '@/components/ui/FlashToasts.vue';

/**
 * Mise en page du site public : barre supérieure, en-tête, pied de page,
 * bouton WhatsApp flottant (CDC §5.2).
 */
defineProps<{ active?: string; whatsappMessage?: string }>();
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <SiteHeader :active="active" />
        <main id="contenu" class="flex-1">
            <slot />
        </main>
        <SiteFooter />
        <FloatingWhatsapp :message="whatsappMessage" />
        <FlashToasts />
    </div>
</template>
