<script setup lang="ts">
import PageHero from '@/components/site/PageHero.vue';
import CourseCard from '@/components/cours/CourseCard.vue';
import type { CourseCard as Card } from '@/components/cours/types';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatFcfa } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { ShoppingCart } from 'lucide-vue-next';

/** Page publique d'un pack de cours avec l'économie réalisée (LMS-BDL-03). */
const props = defineProps<{
    bundle: { ulid: string; title: string; description: string | null; price: number; total: number; saving: number; purchasable: boolean };
    courses: Card[];
}>();
const canCart = route().has('cart.add');
function addToCart() {
    router.post(route('cart.add'), { type: 'course_bundle', ulid: props.bundle.ulid, quantity: 1 });
}
</script>

<template>
    <Head :title="`Pack : ${bundle.title}`" />
    <PublicLayout active="courses" :whatsapp-message="`Bonjour PRIME RISE ACADEMY, je souhaite des informations sur le pack « ${bundle.title} ».`">
        <PageHero :title="bundle.title" :crumbs="[{ label: 'Formations', href: route('cours.index') }, { label: 'Pack' }]" />
        <section class="sec">
            <div class="wrap flex flex-wrap items-start gap-10">
                <div class="flex min-w-0 flex-[999_1_600px] flex-col gap-6">
                    <p v-if="bundle.description" class="text-[15px] muted">{{ bundle.description }}</p>
                    <h2 class="text-[22px]">{{ courses.length }} cours inclus</h2>
                    <div class="grid grid-cols-[repeat(auto-fill,minmax(260px,1fr))] gap-[22px]">
                        <CourseCard v-for="c in courses" :key="c.ulid" :course="c" />
                    </div>
                </div>
                <aside class="flex-[1_1_320px]">
                    <div class="soft flex flex-col gap-4 p-[22px]">
                        <span><span class="text-[12px] muted">Prix du pack</span><br /><b class="text-[27px] text-navy">{{ formatFcfa(bundle.price) }}</b></span>
                        <span class="text-sm">Au lieu de <s>{{ formatFcfa(bundle.total) }}</s></span>
                        <span v-if="bundle.saving" class="chip c-ok self-start">Économie de {{ formatFcfa(bundle.saving) }}</span>
                        <button v-if="canCart && bundle.purchasable" type="button" class="btn btn-gold" @click="addToCart"><ShoppingCart class="size-4" aria-hidden="true" /> Ajouter au panier</button>
                        <p v-else class="text-sm muted">Ce pack n’est pas disponible à l’achat pour le moment.</p>
                    </div>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
