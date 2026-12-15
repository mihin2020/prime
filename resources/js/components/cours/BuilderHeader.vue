<script setup lang="ts">
import type { Space } from '@/lib/navigation';
import { Link, router } from '@inertiajs/vue3';
import { ArrowLeft, Check, Eye, Save, Send } from 'lucide-vue-next';
import { computed } from 'vue';

/** En-tête du constructeur de cours : trois étapes, enregistrement, aperçu et publication. */
const props = defineProps<{
    space: Space;
    active: 'infos' | 'programme' | 'reglages';
    canPublish: boolean;
    course: { ulid: string; title: string; status: string; status_label: string; status_tone: string; public_url: string };
    /** Étapes avec formulaire : enregistre puis exécute la suite (changer d'étape, publier). */
    save?: (then?: () => void) => void;
    dirty?: boolean;
    saving?: boolean;
}>();

const back = computed(() => (props.space === 'admin' ? route('admin.courses.index') : route('formateur.courses.index')));
const steps = computed(() => [
    { key: 'infos', label: 'Informations', href: route('formateur.courses.edit', props.course.ulid) },
    { key: 'programme', label: 'Programme', href: route('formateur.courses.curriculum', props.course.ulid) },
    { key: 'reglages', label: 'Compléments', href: route('formateur.courses.edit', { course: props.course.ulid, onglet: 'reglages' }) },
]);
/** Rien n'est perdu : une saisie non enregistrée l'est avant de quitter l'étape. */
function guard(then: () => void) {
    if (props.dirty && props.save) props.save(then);
    else then();
}
function go(e: MouseEvent, href: string) {
    if (e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    guard(() => router.visit(href));
}
const publish = () => guard(() => router.post(route('admin.courses.status', props.course.ulid), { status: 'published' }, { preserveScroll: true }));
const submit = () => guard(() => router.post(route('formateur.courses.submit', props.course.ulid), {}, { preserveScroll: true }));
</script>

<template>
    <div class="card flex flex-wrap items-center gap-x-4 gap-y-3 p-3.5">
        <Link :href="back" class="icon-btn" aria-label="Retour à la liste des cours"><ArrowLeft class="size-4" aria-hidden="true" /></Link>
        <span class="min-w-0 flex-1 basis-40">
            <b class="block truncate text-[15px]">{{ course.title }}</b>
            <span class="chip mt-0.5" :class="course.status_tone">{{ course.status_label }}</span>
        </span>
        <nav class="order-last flex basis-full items-center gap-1 overflow-x-auto xl:order-none xl:basis-auto" aria-label="Étapes du cours">
            <template v-for="(s, i) in steps" :key="s.key">
                <span v-if="i" class="h-px w-4 flex-none bg-line" aria-hidden="true" />
                <a :href="s.href" class="flex flex-none items-center gap-2 rounded-full px-2 py-1.5 text-sm text-ink no-underline" :class="{ 'bg-navy-50 font-semibold': active === s.key }" :aria-current="active === s.key ? 'step' : undefined" @click="go($event, s.href)">
                    <span class="grid size-6 place-items-center rounded-full text-[12px] font-semibold" :class="active === s.key ? 'bg-navy text-white' : 'bg-soft'">{{ i + 1 }}</span>{{ s.label }}
                </a>
            </template>
        </nav>
        <span class="flex flex-wrap gap-2">
            <a :href="course.public_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><Eye class="size-3.5" aria-hidden="true" /> Aperçu</a>
            <button v-if="save" type="button" class="btn btn-navy btn-sm" :disabled="saving" @click="save()"><Save class="size-3.5" aria-hidden="true" /> {{ saving ? 'Enregistrement…' : 'Enregistrer' }}</button>
            <button v-if="canPublish && course.status !== 'published'" type="button" class="btn btn-gold btn-sm" @click="publish"><Check class="size-3.5" aria-hidden="true" /> Publier</button>
            <button v-else-if="!canPublish && course.status === 'draft'" type="button" class="btn btn-gold btn-sm" @click="submit"><Send class="size-3.5" aria-hidden="true" /> Soumettre</button>
        </span>
    </div>
</template>
