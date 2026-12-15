<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import { routeOr, type ServiceFeedItem } from '../types';
import Placeholder from '../Placeholder.vue';
import SectionHeading from './SectionHeading.vue';

/** Services mis en avant (flux `services.featured`) : format et prix « à partir de » ou « sur devis ». */
defineProps<{ items: ServiceFeedItem[] }>();
</script>

<template>
    <section v-if="items.length" class="sec">
        <div class="wrap flex flex-col gap-10">
            <SectionHeading eyebrow="Nos services" title="Former, accompagner, transformer">
                <Link :href="routeOr('services.index')" class="btn btn-ghost">Tout voir <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </SectionHeading>
            <ul class="grid grid-cols-[repeat(auto-fill,minmax(min(100%,300px),1fr))] gap-6">
                <li v-for="s in items.slice(0, 3)" :key="s.ulid ?? s.title" class="card lift relative flex flex-col overflow-hidden">
                    <Placeholder :label="s.title" class="aspect-[16/9]" />
                    <div class="flex flex-1 flex-col gap-3 p-5">
                        <h3 class="text-[17px] font-semibold">
                            <Link v-if="s.url" :href="s.url" class="text-ink no-underline after:absolute after:inset-0">{{ s.title }}</Link>
                            <template v-else>{{ s.title }}</template>
                        </h3>
                        <b class="mt-auto text-sm text-navy">{{ s.price_label ?? 'Sur devis' }}</b>
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>
