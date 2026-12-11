<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import { useCanManage } from '@/components/site/admin/useCanManage';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { CircleCheck, ExternalLink, Eye } from 'lucide-vue-next';

/** Contenus du site : choix de l'accueil actif avec aperçu des cinq modèles (HOME-02). */
interface Variant { value: string; label: string; description: string; preview_url: string }
const props = defineProps<{ active: string; variants: Variant[]; counts: Record<string, number> }>();
const canManage = useCanManage();

function activate(v: Variant) {
    if (!confirm(`Afficher l’accueil « ${v.label} » à tous les visiteurs ?`)) return;
    router.put(route('admin.pages.home.update'), { variant: v.value }, { preserveScroll: true });
}

const stats = [
    { key: 'quotes_new', label: 'Demandes de devis nouvelles', route: 'admin.pages.quotes.index' },
    { key: 'messages_new', label: 'Messages non traités', route: 'admin.pages.messages.index' },
    { key: 'posts', label: 'Articles de blog', route: 'admin.pages.posts.index' },
    { key: 'subscribers', label: 'Abonnés confirmés à la lettre', route: null },
];
</script>

<template>
    <AppLayout space="admin" title="Pages et contenus" active="pages">
        <ContentTabs current="index" />

        <div class="mb-8 grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-4">
            <component :is="s.route ? Link : 'div'" v-for="s in stats" :key="s.key" :href="s.route ? route(s.route) : undefined" class="kpi text-ink no-underline">
                <span class="text-[13px] muted">{{ s.label }}</span><b>{{ props.counts[s.key] ?? 0 }}</b>
            </component>
        </div>

        <section aria-labelledby="home-title" class="flex flex-col gap-4">
            <div>
                <h2 id="home-title" class="text-xl font-semibold">Accueil du site</h2>
                <p class="text-sm muted">Choisissez le modèle affiché aux visiteurs. Prévisualisez chaque modèle avant de l’activer : l’aperçu utilise les contenus réels (programmes, témoignages, articles).</p>
            </div>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,300px),1fr))] gap-4">
                <article v-for="v in variants" :key="v.value" class="card flex flex-col gap-3 p-5" :class="{ 'border-2 !border-navy': v.value === active }">
                    <div class="flex items-center justify-between gap-2">
                        <b class="text-lg">{{ v.label }}</b>
                        <span v-if="v.value === active" class="chip c-ok">Actif</span>
                    </div>
                    <p class="flex-1 text-sm muted">{{ v.description }}</p>
                    <div class="flex flex-wrap gap-2">
                        <a :href="v.preview_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><Eye class="size-4" aria-hidden="true" /> Aperçu<span class="sr-only"> du modèle {{ v.label }} (nouvel onglet)</span></a>
                        <button v-if="canManage && v.value !== active" type="button" class="btn btn-navy btn-sm" @click="activate(v)"><CircleCheck class="size-4" aria-hidden="true" /> Activer</button>
                    </div>
                </article>
            </div>
            <a :href="route('home')" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 self-start text-sm font-medium">Voir le site public <ExternalLink class="size-4" aria-hidden="true" /></a>
            <p class="text-[13px] muted">Le constructeur de pages visuel (modification et duplication des sections, CDC §7) arrive dans un prochain lot.</p>
        </section>
    </AppLayout>
</template>
