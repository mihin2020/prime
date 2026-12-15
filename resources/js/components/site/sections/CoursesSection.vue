<script setup lang="ts">
import CourseCard from '@/components/cours/CourseCard.vue';
import type { CourseCard as Course } from '@/components/cours/types';
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import { routeOr } from '../types';
import SectionHeading from './SectionHeading.vue';

/** Formations en ligne publiées (flux `courses.featured`). Masquée si le flux est vide. */
defineProps<{ items: Course[] }>();
</script>

<template>
    <section v-if="items.length" class="sec">
        <div class="wrap flex flex-col gap-10">
            <SectionHeading eyebrow="À votre rythme" title="Nos formations en ligne">
                <Link :href="routeOr('cours.index')" class="btn btn-ghost">Tout voir <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </SectionHeading>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,300px),1fr))] gap-6">
                <CourseCard v-for="c in items" :key="c.ulid" :course="c" />
            </div>
        </div>
    </section>
</template>
