<script setup lang="ts">
import { formatDate } from '@/lib/format';
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import Placeholder from '../Placeholder.vue';
import type { PostCard } from '../types';
import SectionHeading from './SectionHeading.vue';

/** Articles récents du blog (3 derniers), masquée si aucun article publié. */
withDefaults(defineProps<{ posts: PostCard[]; title?: string; eyebrow?: string }>(), { title: 'Articles récents', eyebrow: 'Le blog' });
</script>

<template>
    <section v-if="posts.length" class="sec">
        <div class="wrap flex flex-col gap-9">
            <SectionHeading :eyebrow="eyebrow" :title="title">
                <Link :href="route('blog.index')" class="btn btn-ghost">Tous les articles <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </SectionHeading>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,280px),1fr))] gap-[22px]">
                <article v-for="p in posts" :key="p.id" class="card flex flex-col gap-3 p-3.5">
                    <div class="relative">
                        <Placeholder :label="`Illustration : ${p.title}`" tone="soft" class="aspect-[16/10] rounded-xl" />
                        <span v-if="p.category" class="lvl absolute top-3 left-3">{{ p.category.name }}</span>
                    </div>
                    <span class="text-xs muted">{{ formatDate(p.published_at, { day: 'numeric', month: 'short', year: 'numeric' }) }} · {{ p.reading_minutes }} min</span>
                    <h3 class="text-[17px] leading-[1.35] font-semibold"><Link :href="route('blog.show', p.slug)" class="text-ink no-underline">{{ p.title }}</Link></h3>
                    <Link :href="route('blog.show', p.slug)" class="mt-auto text-[13px] font-semibold">Lire la suite<span class="sr-only"> : {{ p.title }}</span></Link>
                </article>
            </div>
        </div>
    </section>
</template>
