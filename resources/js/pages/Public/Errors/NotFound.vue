<script setup lang="ts">
import SeoHead from '@/components/site/SeoHead.vue';
import { routeOr } from '@/components/site/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { Link, router } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { ref } from 'vue';

/** Page 404 personnalisée (maquette VerifCertificat, gabarit 404). */
const q = ref('');
function search() {
    if (route().has('catalogue.index')) router.get(route('catalogue.index'), { q: q.value });
    else router.get(route('blog.index'), { q: q.value });
}
</script>

<template>
    <SeoHead title="Page introuvable" />
    <PublicLayout>
        <section class="bg-navy-50">
            <div class="wrap flex flex-col items-center gap-4 pt-20 pb-24 text-center">
                <p class="text-[88px] leading-none font-bold tracking-[-.04em] text-navy md:text-[110px]" aria-hidden="true">4<span class="text-gold">0</span>4</p>
                <h1 class="text-[26px] font-bold">Cette page s’est absentée du comptoir</h1>
                <p class="max-w-[520px] muted">Le lien est peut-être ancien ou mal saisi. Cherchez ce dont vous avez besoin ou revenez à l’accueil.</p>
                <form role="search" class="flex w-full max-w-[460px] gap-2 rounded-full border border-line bg-white p-1.5" @submit.prevent="search">
                    <label for="nf-q" class="sr-only">Rechercher sur le site</label>
                    <span class="flex items-center pl-3 text-muted"><Search class="size-[18px]" aria-hidden="true" /></span>
                    <input id="nf-q" v-model="q" type="search" placeholder="Formation, article…" class="min-w-0 flex-1 border-0 outline-none" />
                    <button type="submit" class="btn btn-navy btn-sm">Rechercher</button>
                </form>
                <div class="flex flex-wrap justify-center gap-2.5">
                    <Link :href="route('home')" class="btn btn-navy">Retour à l’accueil</Link>
                    <Link :href="routeOr('catalogue.index', undefined, routeOr('programmes.index', undefined, routeOr('faq')))" class="btn btn-ghost">Voir les formations</Link>
                </div>
            </div>
        </section>
    </PublicLayout>
</template>
