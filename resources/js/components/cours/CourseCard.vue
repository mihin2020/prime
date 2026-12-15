<script setup lang="ts">
import Placeholder from '@/components/site/Placeholder.vue';
import { formatFcfa } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { BookOpen, Clock, Users } from 'lucide-vue-next';
import type { CourseCard } from './types';

/** Carte de cours du catalogue (maquette Catalogue). */
defineProps<{ course: CourseCard; list?: boolean }>();
</script>

<template>
    <article class="card lift relative flex gap-4 p-3.5" :class="list ? 'flex-col sm:flex-row' : 'flex-col'">
        <div class="relative flex-none" :class="list ? 'sm:w-[260px]' : ''">
            <img v-if="course.visual_url" :src="course.visual_url" alt="" loading="lazy" class="img-zoom aspect-[16/10] w-full rounded-xl object-cover" />
            <Placeholder v-else :label="course.title" class="aspect-[16/10] rounded-xl" />
            <span class="lvl absolute top-3 left-3">{{ course.level_label }}</span>
        </div>
        <div class="flex min-w-0 flex-1 flex-col gap-2.5 px-1.5 pb-1">
            <div class="flex items-center justify-between gap-2">
                <span class="tag min-w-0"><span class="truncate">{{ course.category ?? 'Formation' }}</span></span>
                <span class="flex flex-none flex-col items-end leading-tight">
                    <b class="text-navy">{{ course.is_free ? 'Gratuit' : formatFcfa(course.price) }}</b>
                    <s v-if="course.compare_at_price" class="text-[11px] muted">{{ formatFcfa(course.compare_at_price) }}</s>
                </span>
            </div>
            <h3 class="text-[16px] leading-[1.35] font-semibold"><Link :href="course.url" class="text-ink no-underline after:absolute after:inset-0">{{ course.title }}</Link></h3>
            <span v-if="course.rating" class="flex items-center gap-2 text-[12px]">
                <span class="stars" aria-hidden="true">{{ '★'.repeat(Math.round(course.rating)) }}{{ '☆'.repeat(5 - Math.round(course.rating)) }}</span>
                <span class="muted">{{ course.rating.toString().replace('.', ',') }} ({{ course.reviews_count }})</span>
            </span>
            <div class="mt-auto flex justify-between gap-2 border-t border-line pt-3 text-[12px] text-muted">
                <span class="flex items-center gap-1"><Clock class="size-3.5" aria-hidden="true" /> {{ course.duration ?? '—' }}</span>
                <span class="flex items-center gap-1"><BookOpen class="size-3.5" aria-hidden="true" /> {{ course.lessons_count }} leçons</span>
                <span class="flex items-center gap-1"><Users class="size-3.5" aria-hidden="true" /> {{ course.students_count }}</span>
            </div>
        </div>
    </article>
</template>
