<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import FieldError from '@/components/site/admin/FieldError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';

/** Édition d'une page légale. Le HTML est purifié à l'enregistrement. */
interface PageData { id: string; title: string; slug: string; summary: string | null; body: string; needs_legal_review: boolean; public_url: string | null }
const props = defineProps<{ page: PageData | null }>();
const p = props.page;
const form = useForm({ title: p?.title ?? '', slug: p?.slug ?? '', summary: p?.summary ?? '', body: p?.body ?? '', needs_legal_review: p?.needs_legal_review ?? true });

function submit() {
    if (p) form.put(route('admin.pages.legal.update', p.id), { preserveScroll: true });
    else form.post(route('admin.pages.legal.store'));
}
function destroy() {
    if (p && confirm('Placer cette page dans la corbeille ?')) router.delete(route('admin.pages.legal.destroy', p.id));
}
</script>

<template>
    <AppLayout space="admin" :title="p ? `Modifier : ${p.title}` : 'Nouvelle page'" active="pages">
        <template #actions><a v-if="p?.public_url" :href="p.public_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><ExternalLink class="size-4" aria-hidden="true" /> Voir</a></template>
        <ContentTabs current="legal" />
        <form class="card flex max-w-[960px] flex-col gap-4 p-6" @submit.prevent="submit">
            <div class="field"><label for="pg-title">Titre *</label><input id="pg-title" v-model="form.title" class="input" required /><FieldError :message="form.errors.title" /></div>
            <div class="field">
                <label for="pg-slug">Adresse (slug)</label><input id="pg-slug" v-model="form.slug" class="input" :disabled="!!p" />
                <span v-if="p" class="help">L’adresse d’une page existante ne peut pas être modifiée.</span><FieldError :message="form.errors.slug" />
            </div>
            <div class="field"><label for="pg-sum">Résumé (description SEO)</label><input id="pg-sum" v-model="form.summary" class="input" maxlength="300" /></div>
            <div class="field">
                <label for="pg-body">Contenu (HTML) *</label>
                <textarea id="pg-body" v-model="form.body" class="textarea !min-h-[460px] font-mono text-[12px]" aria-describedby="pg-body-help" />
                <span id="pg-body-help" class="help">Balises autorisées : h2, h3, p, strong, em, ul, ol, li, a. Le reste est retiré à l’enregistrement.</span>
                <FieldError :message="form.errors.body" />
            </div>
            <label class="check"><input v-model="form.needs_legal_review" type="checkbox" /> Texte à faire valider par un juriste (un avertissement s’affiche sur la page)</label>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-navy" :disabled="form.processing">Enregistrer</button>
                <button v-if="p && !p.public_url" type="button" class="btn btn-ghost" @click="destroy">Supprimer</button>
            </div>
        </form>
    </AppLayout>
</template>
