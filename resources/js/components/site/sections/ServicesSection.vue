<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import { routeOr, type ServiceFeedItem } from '../types';
import SectionHeading from './SectionHeading.vue';

/** Services mis en avant (flux `services.featured`) : format et prix « à partir de » ou « sur devis ». */
defineProps<{ items: ServiceFeedItem[] }>();
</script>

<template>
    <section v-if="items.length" class="sec bg-soft">
        <div class="wrap flex flex-col gap-9">
            <SectionHeading eyebrow="Nos services" title="Former, accompagner, transformer">
                <Link :href="routeOr('services.index')" class="btn btn-ghost">Tous les services <ArrowRight class="size-4" aria-hidden="true" /></Link>
            </SectionHeading>
            <ul class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,300px),1fr))] gap-5">
                <li v-for="s in items" :key="s.ulid ?? s.title" class="card flex flex-col gap-3 p-6">
                    <span v-if="s.type_label" class="tag self-start">{{ s.type_label }}</span>
                    <h3 class="text-lg font-semibold">{{ s.title }}</h3>
                    <span v-if="s.format" class="text-sm muted">{{ s.format }}</span>
                    <div class="mt-auto flex items-center justify-between gap-3 border-t border-line pt-3">
                        <b class="text-sm text-navy">{{ s.price_label ?? 'Sur devis' }}</b>
                        <Link v-if="s.url" :href="s.url" class="text-sm font-semibold">Voir le service<span class="sr-only"> {{ s.title }}</span></Link>
                    </div>
                </li>
            </ul>
        </div>
    </section>
</template>
