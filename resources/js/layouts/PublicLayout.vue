<script setup lang="ts">
import BuilderRegion from '@/components/constructeur/BuilderRegion.vue';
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
// `ownBody` : la page gère elle-même sa zone de contenu (pages créées dans le constructeur).
defineProps<{ active?: string; whatsappMessage?: string; ownBody?: boolean }>();
const { modules, page } = useShared();
/** Dans l'aperçu de l'éditeur, les fenêtres flottantes gênent la sélection. */
const editing = computed(() => !!(page.props as { builder?: { editing?: string | null } }).builder?.editing);
const newsletter = computed(() => modules.value?.site !== false && route().has('newsletter.subscribe'));
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <BuilderRegion region="header"><SiteHeader :active="active" /></BuilderRegion>
        <main id="contenu" class="flex-1">
            <slot v-if="ownBody" />
            <BuilderRegion v-else region="body"><slot /></BuilderRegion>
        </main>
        <BuilderRegion region="footer">
            <SiteFooter>
                <template v-if="newsletter" #newsletter><NewsletterForm /></template>
            </SiteFooter>
        </BuilderRegion>
        <template v-if="!editing">
            <FloatingWhatsapp :message="whatsappMessage" />
            <CookieBanner />
        </template>
        <FlashToasts />
    </div>
</template>
