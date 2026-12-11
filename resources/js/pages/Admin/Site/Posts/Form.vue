<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import FieldError from '@/components/site/admin/FieldError.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { ExternalLink, Trash2 } from 'lucide-vue-next';

/** Création et modification d'un article (BLG-01). Le HTML est purifié côté serveur. */
interface PostData {
    id: string; title: string; slug: string; post_category_id: number | null; excerpt: string | null; body: string; tags: string;
    status: string; published_at: string | null; is_featured: boolean; seo_title: string | null; seo_description: string | null;
    cta_label: string | null; cta_url: string | null; public_url: string;
}
const props = defineProps<{ post: PostData | null; categories: { id: number; name: string }[]; statuses: { value: string; label: string }[] }>();
const p = props.post;
const form = useForm({
    title: p?.title ?? '', slug: p?.slug ?? '', post_category_id: p?.post_category_id ?? (null as number | null), excerpt: p?.excerpt ?? '',
    body: p?.body ?? '<h2>Premier titre</h2>\n<p>Votre texte…</p>', tags: p?.tags ?? '', status: p?.status ?? 'draft',
    published_at: p?.published_at ?? '', is_featured: p?.is_featured ?? false, seo_title: p?.seo_title ?? '', seo_description: p?.seo_description ?? '',
    cta_label: p?.cta_label ?? '', cta_url: p?.cta_url ?? '',
});

function submit() {
    if (p) form.put(route('admin.pages.posts.update', p.id), { preserveScroll: true });
    else form.post(route('admin.pages.posts.store'));
}
function destroy() {
    if (p && confirm('Placer cet article dans la corbeille ?')) router.delete(route('admin.pages.posts.destroy', p.id));
}
</script>

<template>
    <AppLayout space="admin" :title="p ? 'Modifier l’article' : 'Nouvel article'" active="pages">
        <template #actions>
            <a v-if="p" :href="p.public_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><ExternalLink class="size-4" aria-hidden="true" /> Voir</a>
        </template>
        <ContentTabs current="posts" />
        <form class="grid gap-6 lg:grid-cols-[1fr_320px]" @submit.prevent="submit">
            <div class="card flex flex-col gap-4 p-6">
                <div class="field"><label for="f-title">Titre *</label><input id="f-title" v-model="form.title" class="input" required /><FieldError :message="form.errors.title" /></div>
                <div class="field"><label for="f-slug">Adresse (slug)</label><input id="f-slug" v-model="form.slug" class="input" placeholder="générée depuis le titre si vide" /><FieldError :message="form.errors.slug" /></div>
                <div class="field"><label for="f-excerpt">Extrait</label><textarea id="f-excerpt" v-model="form.excerpt" class="textarea !min-h-[80px]" maxlength="500" /><FieldError :message="form.errors.excerpt" /></div>
                <div class="field">
                    <label for="f-body">Contenu (HTML) *</label>
                    <textarea id="f-body" v-model="form.body" class="textarea !min-h-[420px] font-mono text-[12px]" aria-describedby="f-body-help" />
                    <span id="f-body-help" class="help">Balises autorisées : h2, h3, p, strong, em, ul, ol, li, a, blockquote, img. Les titres h2 et h3 forment le sommaire automatique. Tout le reste est retiré à l’enregistrement.</span>
                    <FieldError :message="form.errors.body" />
                </div>
            </div>
            <div class="flex flex-col gap-4">
                <div class="card flex flex-col gap-4 p-5">
                    <div class="field"><label for="f-status">Statut</label><select id="f-status" v-model="form.status" class="select"><option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option></select></div>
                    <div class="field"><label for="f-date">Date de publication</label><input id="f-date" v-model="form.published_at" type="datetime-local" class="input" /><span class="help">Heure de Ouagadougou (GMT). Une date future programme la publication.</span><FieldError :message="form.errors.published_at" /></div>
                    <div class="field"><label for="f-cat">Catégorie</label><select id="f-cat" v-model="form.post_category_id" class="select"><option :value="null">Sans catégorie</option><option v-for="c in categories" :key="c.id" :value="c.id">{{ c.name }}</option></select></div>
                    <div class="field"><label for="f-tags">Étiquettes</label><input id="f-tags" v-model="form.tags" class="input" placeholder="mutualité, PCMS" /><span class="help">Séparées par des virgules.</span></div>
                    <label class="check"><input v-model="form.is_featured" type="checkbox" /> Mettre à la une</label>
                </div>
                <div class="card flex flex-col gap-4 p-5">
                    <b>Référencement</b>
                    <div class="field"><label for="f-seo-t">Titre SEO</label><input id="f-seo-t" v-model="form.seo_title" class="input" maxlength="200" /></div>
                    <div class="field"><label for="f-seo-d">Description SEO</label><textarea id="f-seo-d" v-model="form.seo_description" class="textarea !min-h-[80px]" maxlength="300" /></div>
                </div>
                <div class="card flex flex-col gap-4 p-5">
                    <b>Appel à l’action de fin d’article</b>
                    <div class="field"><label for="f-cta-l">Texte</label><input id="f-cta-l" v-model="form.cta_label" class="input" /></div>
                    <div class="field"><label for="f-cta-u">Lien</label><input id="f-cta-u" v-model="form.cta_url" class="input" placeholder="/devis ou https://…" /><FieldError :message="form.errors.cta_url" /></div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-navy" :disabled="form.processing">Enregistrer</button>
                    <button v-if="p" type="button" class="btn btn-ghost" @click="destroy"><Trash2 class="size-4" aria-hidden="true" /> Supprimer</button>
                </div>
            </div>
        </form>
    </AppLayout>
</template>
