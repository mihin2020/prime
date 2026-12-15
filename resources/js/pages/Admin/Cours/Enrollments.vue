<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, UserPlus } from 'lucide-vue-next';

/** Inscrits d'un cours : inscription manuelle et désinscription (CDC §8.6). */
const props = defineProps<{
    course: { ulid: string; title: string; url: string };
    enrollments: {
        ulid: string;
        name: string;
        email: string;
        source_label: string;
        source_tone: string;
        status: string;
        status_label: string;
        progress: number;
        completed_at: string | null;
        enrolled_at: string;
        expires_at: string | null;
    }[];
}>();
const form = useForm({ email: '' });
const enroll = () => form.post(route('admin.courses.enroll', props.course.ulid), { preserveScroll: true, onSuccess: () => form.reset() });
const unenroll = (ulid: string, name: string) => confirm(`Désinscrire ${name} ? L’accès au cours sera retiré (la progression est conservée).`) && router.delete(route('admin.courses.unenroll', ulid), { preserveScroll: true });
</script>

<template>
    <AppLayout space="admin" :title="`Inscrits · ${course.title}`" active="courses">
        <div class="flex flex-col gap-5">
            <Link :href="route('admin.courses.index')" class="flex items-center gap-1.5 self-start text-sm no-underline"><ArrowLeft class="size-4" aria-hidden="true" /> Cours et packs</Link>
            <form class="card flex flex-wrap items-end gap-3 p-5" @submit.prevent="enroll">
                <div class="field min-w-[280px] flex-1">
                    <label for="en-mail">Inscrire manuellement (adresse e-mail d’un compte existant)</label>
                    <input id="en-mail" v-model="form.email" type="email" class="input" autocomplete="off" />
                    <span v-if="form.errors.email" class="err-t">{{ form.errors.email }}</span>
                </div>
                <button type="submit" class="btn btn-navy" :disabled="form.processing"><UserPlus class="size-4" aria-hidden="true" /> Inscrire</button>
            </form>
            <div class="overflow-x-auto">
                <table class="tbl min-w-[860px] bg-white">
                    <thead><tr><th scope="col">Apprenant</th><th scope="col">Inscrit le</th><th scope="col">Source</th><th scope="col">Progression</th><th scope="col">Accès</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-if="!enrollments.length"><td colspan="7" class="text-center muted">Aucun inscrit.</td></tr>
                        <tr v-for="e in enrollments" :key="e.ulid">
                            <td><b>{{ e.name }}</b><br /><span class="text-[12px] muted">{{ e.email }}</span></td>
                            <td>{{ formatDate(e.enrolled_at) }}</td>
                            <td><span class="chip" :class="e.source_tone">{{ e.source_label }}</span></td>
                            <td>{{ e.progress }} %<template v-if="e.completed_at"> · terminé le {{ formatDate(e.completed_at) }}</template></td>
                            <td>{{ e.expires_at ? formatDate(e.expires_at) : 'Illimité' }}</td>
                            <td>{{ e.status_label }}</td>
                            <td class="text-right"><button v-if="e.status === 'active'" type="button" class="btn btn-ghost btn-sm" @click="unenroll(e.ulid, e.name)">Désinscrire</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
