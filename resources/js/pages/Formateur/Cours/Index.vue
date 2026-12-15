<script setup lang="ts">
import Pager from '@/components/ui/Pager.vue';
import { usePager } from '@/composables/usePager';
import NewCourseButton from '@/components/cours/NewCourseButton.vue';
import type { Option } from '@/components/cours/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import type { Space } from '@/lib/navigation';
import { Link, router } from '@inertiajs/vue3';
import { Copy, Eye, ListTree, Pencil, Search } from 'lucide-vue-next';
import { ref } from 'vue';

/** Mes cours (maquette FormateurCours) : un formateur ne voit que ses cours. */
interface Row {
    ulid: string;
    title: string;
    category: string | null;
    lessons_count: number;
    students_count: number;
    price_label: string;
    rating: number | null;
    status: string;
    status_label: string;
    status_tone: string;
    review_note: string | null;
    updated_at: string | null;
    url: string;
}
const props = defineProps<{ space: Space; tab: string; q: string; counts: Record<string, number>; statuses: Option[]; courses: Row[] }>();
const search = ref(props.q);
const go = (statut: string) => router.get(route('formateur.courses.index'), { ...(statut !== 'tous' ? { statut } : {}), ...(search.value ? { q: search.value } : {}) }, { preserveScroll: true });
const duplicate = (ulid: string) => router.post(route('formateur.courses.duplicate', ulid));
const pager = usePager(() => props.courses);
</script>

<template>
    <AppLayout :space="space" title="Mes cours" active="courses">
        <div class="flex flex-col gap-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="tabs" aria-label="Statut">
                    <button type="button" :class="{ on: tab === 'tous' }" @click="go('tous')">Tous ({{ counts.tous }})</button>
                    <button v-for="s in statuses" :key="s.value" type="button" :class="{ on: tab === s.value }" @click="go(s.value)">{{ s.label }} ({{ counts[s.value] ?? 0 }})</button>
                </nav>
                <NewCourseButton />
            </div>
            <form class="flex flex-wrap items-center gap-2.5" role="search" @submit.prevent="go(tab)">
                <label class="flex min-h-10 min-w-[260px] items-center gap-2 rounded-full border border-line bg-white px-4">
                    <Search class="size-4 text-muted" aria-hidden="true" /><span class="sr-only">Rechercher un cours</span>
                    <input v-model="search" type="search" placeholder="Rechercher un cours" class="min-w-0 flex-1 border-0 text-sm outline-0" />
                </label>
            </form>
            <div class="overflow-x-auto">
                <table class="tbl min-w-[880px] bg-white">
                    <thead><tr><th scope="col">Cours</th><th scope="col">Inscrits</th><th scope="col">Prix</th><th scope="col">Note</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-if="!courses.length"><td colspan="6" class="text-center muted">Aucun cours. Créez votre premier cours.</td></tr>
                        <tr v-for="c in pager.rows.value" :key="c.ulid">
                            <td>
                                <b>{{ c.title }}</b><br />
                                <span class="text-[12px] muted">{{ c.category ?? 'Sans catégorie' }} · {{ c.lessons_count }} leçon(s)<template v-if="c.updated_at"> · mis à jour le {{ formatDate(c.updated_at, { day: 'numeric', month: 'short' }) }}</template></span>
                                <span v-if="c.review_note" class="block text-[12px] text-err">Refus : {{ c.review_note }}</span>
                            </td>
                            <td>{{ c.students_count }}</td>
                            <td>{{ c.price_label }}</td>
                            <td>{{ c.rating ? c.rating.toString().replace('.', ',') : '—' }}</td>
                            <td><span class="chip" :class="c.status_tone">{{ c.status_label }}</span></td>
                            <td>
                                <span class="flex justify-end gap-1.5">
                                    <Link :href="route('formateur.courses.edit', c.ulid)" class="icon-btn" :aria-label="`Modifier ${c.title}`"><Pencil class="size-4" aria-hidden="true" /></Link>
                                    <Link :href="route('formateur.courses.curriculum', c.ulid)" class="icon-btn" :aria-label="`Curriculum de ${c.title}`"><ListTree class="size-4" aria-hidden="true" /></Link>
                                    <a :href="c.url" target="_blank" rel="noopener" class="icon-btn" :aria-label="`Prévisualiser ${c.title}`"><Eye class="size-4" aria-hidden="true" /></a>
                                    <button type="button" class="icon-btn" :aria-label="`Dupliquer ${c.title}`" @click="duplicate(c.ulid)"><Copy class="size-4" aria-hidden="true" /></button>
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <Pager :page="pager.page.value" :pages="pager.pages.value" :total="pager.total.value" label="cours" @go="pager.go" />
            </div>
        </div>
    </AppLayout>
</template>
