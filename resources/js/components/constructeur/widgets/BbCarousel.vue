<script setup lang="ts">
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { ref } from 'vue';

/** Carrousel à flèches : il ne défile jamais tout seul. */
defineProps<{ items: Record<string, any>[]; per: number }>();
const track = ref<HTMLElement | null>(null);
const go = (d: number) => track.value?.scrollBy({ left: d * (track.value.firstElementChild?.clientWidth ?? 300), behavior: 'smooth' });
</script>

<template>
    <div class="relative">
        <div ref="track" class="bb-track" :style="{ '--per': per }" tabindex="0" aria-label="Carrousel">
            <div v-for="(s, i) in items" :key="i" class="card overflow-hidden">
                <img v-if="s.src" :src="s.src" :alt="s.title || ''" class="w-full object-cover" :class="per === 1 ? 'aspect-[21/9]' : 'aspect-[4/3]'" loading="lazy" />
                <div v-if="s.title || s.text || s.label" class="flex flex-col items-start gap-2 p-5 text-left">
                    <h3 v-if="s.title" class="font-semibold text-navy">{{ s.title }}</h3>
                    <p v-if="s.text" class="text-sm text-muted">{{ s.text }}</p>
                    <a v-if="s.label && s.url" :href="s.url" class="btn btn-ghost btn-sm mt-1">{{ s.label }}</a>
                </div>
            </div>
        </div>
        <div v-if="items.length > per" class="mt-4 flex justify-center gap-2" data-bb-live>
            <button type="button" class="icon-btn" aria-label="Précédent" @click="go(-1)"><ChevronLeft class="size-5" aria-hidden="true" /></button>
            <button type="button" class="icon-btn" aria-label="Suivant" @click="go(1)"><ChevronRight class="size-5" aria-hidden="true" /></button>
        </div>
    </div>
</template>
