<script setup lang="ts">
import { ChevronLeft, ChevronRight, Star } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import type { Testimonial } from '../types';
import SectionHeading from './SectionHeading.vue';

/**
 * Témoignages en carrousel accessible : boutons précédent/suivant, région
 * annoncée, aucun défilement automatique. Affiche 1 ou 2 cartes selon la largeur.
 */
const props = withDefaults(defineProps<{ items: Testimonial[]; title?: string; eyebrow?: string; tone?: 'soft' | 'warm' }>(), {
    title: 'Ils nous ont fait confiance',
    eyebrow: 'Témoignages',
    tone: 'soft',
});

const perView = ref(1);
const index = ref(0);
const maxIndex = computed(() => Math.max(0, props.items.length - perView.value));
const visible = computed(() => props.items.slice(index.value, index.value + perView.value));
const initials = (n: string) => n.split(/\s+/).slice(0, 2).map((p) => p[0]).join('').toUpperCase();

function resize() {
    perView.value = window.innerWidth >= 900 ? 2 : 1;
    index.value = Math.min(index.value, maxIndex.value);
}
onMounted(() => {
    resize();
    window.addEventListener('resize', resize);
});
onUnmounted(() => window.removeEventListener('resize', resize));
const prev = () => (index.value = index.value <= 0 ? maxIndex.value : index.value - 1);
const next = () => (index.value = index.value >= maxIndex.value ? 0 : index.value + 1);
</script>

<template>
    <section v-if="items.length" class="sec" aria-roledescription="carrousel" :aria-label="title">
        <div class="wrap flex flex-col gap-9">
            <SectionHeading :eyebrow="eyebrow" :title="title">
                <div v-if="items.length > perView" class="flex gap-2.5">
                    <button type="button" class="icon-btn" aria-label="Témoignage précédent" aria-controls="temoignages" @click="prev"><ChevronLeft class="size-5" aria-hidden="true" /></button>
                    <button type="button" class="icon-btn !bg-navy !text-white" aria-label="Témoignage suivant" aria-controls="temoignages" @click="next"><ChevronRight class="size-5" aria-hidden="true" /></button>
                </div>
            </SectionHeading>
            <div id="temoignages" class="grid gap-[22px] md:grid-cols-2" aria-live="polite">
                <figure
                    v-for="(t, i) in visible"
                    :key="t.id"
                    class="m-0 flex flex-col gap-4 p-7"
                    :class="tone === 'warm' ? 'rounded-[28px] bg-gold-100' : 'soft'"
                    role="group"
                    aria-roledescription="diapositive"
                    :aria-label="`${index + i + 1} sur ${items.length}`"
                >
                    <span class="flex gap-0.5 text-[#b57f10]" :aria-label="`Note ${t.rating} sur 5`" role="img">
                        <Star v-for="n in 5" :key="n" class="size-4" :class="n <= t.rating ? 'fill-current' : 'opacity-30'" aria-hidden="true" />
                    </span>
                    <blockquote class="m-0 muted">« {{ t.quote }} »</blockquote>
                    <figcaption class="mt-auto flex items-center gap-3">
                        <span class="av" aria-hidden="true">{{ initials(t.name) }}</span>
                        <span>
                            <b class="block text-[14px]">{{ t.name }}</b>
                            <span class="text-[12px] muted">{{ [t.role, t.organization].filter(Boolean).join(', ') }}<template v-if="t.location"> · {{ t.location }}</template></span>
                        </span>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>
</template>
