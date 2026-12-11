<script setup lang="ts">
import PageHero from '@/components/site/PageHero.vue';
import SeoHead from '@/components/site/SeoHead.vue';
import { formatDate } from '@/lib/format';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link } from '@inertiajs/vue3';
import { CircleCheck } from 'lucide-vue-next';

/** Confirmation d'envoi de la demande de devis. */
defineProps<{ quote: { reference: string; organization: string; meeting_mode: string; meeting_at: string | null; email: string } }>();
</script>

<template>
    <SeoHead title="Demande envoyée" />
    <PublicLayout>
        <PageHero title="Demander un devis" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Devis', href: route('devis') }, { label: 'Confirmation' }]" />
        <section class="sec">
            <div class="wrap max-w-[760px]">
                <div class="card flex flex-col items-center gap-3.5 px-6 py-10 text-center" role="status">
                    <span class="flex size-[76px] items-center justify-center rounded-full bg-ok-bg text-ok"><CircleCheck class="size-9" aria-hidden="true" /></span>
                    <h2 class="text-[26px] font-bold">Demande envoyée</h2>
                    <p class="max-w-[480px] muted">
                        Merci ! Votre demande <b class="text-ink">{{ quote.reference }}</b> pour {{ quote.organization }} est bien enregistrée.
                        <template v-if="quote.meeting_at">
                            Créneau souhaité pour l’entretien de cadrage {{ quote.meeting_mode === 'onsite' ? 'dans vos locaux' : 'en ligne' }} :
                            <b class="text-ink">{{ formatDate(quote.meeting_at, { weekday: 'long', day: 'numeric', month: 'long', hour: '2-digit', minute: '2-digit' }) }}</b>.
                        </template>
                        Notre équipe vous confirme le rendez-vous par WhatsApp ou par e-mail ({{ quote.email }}).
                    </p>
                    <div class="flex flex-wrap justify-center gap-2.5">
                        <Link :href="route('home')" class="btn btn-navy btn-sm">Retour à l’accueil</Link>
                        <Link :href="route('faq')" class="btn btn-ghost btn-sm">Questions fréquentes</Link>
                    </div>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
