<script setup lang="ts">
import CopyLink from '@/components/metier/CopyLink.vue';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Pencil } from 'lucide-vue-next';

/** Charte : contenu, versions, diffusions (lien signé) et accusés de lecture horodatés. */
defineProps<{
    charter: { ulid: string; title: string; sector: string | null; version: number; blocks: { title: string; body: string }[] };
    versions: { version: number; note: string | null; date: string }[];
    distributions: { ulid: string; organization_name: string | null; version: number; link: string; acknowledgements: { name: string; email: string; at: string }[] }[];
}>();
const { can, hasRole } = useShared();
const manage = hasRole('super-admin') || can('metier.charter.manage');
const form = useForm({ organization_name: '', organization_id: '' as number | '' });
</script>

<template>
    <AppLayout space="admin" :title="`${charter.title} (v${charter.version})`" active="metier">
        <div class="flex flex-col gap-6">
            <section class="card p-5"><div class="mb-3 flex justify-between"><h2 class="h2">Engagements</h2><Link v-if="manage" :href="route('admin.metier.charters.edit', charter.ulid)" class="btn btn-ghost btn-sm"><Pencil class="size-3.5" aria-hidden="true" /> Modifier</Link></div>
                <ol class="m-0 flex list-decimal flex-col gap-3 pl-5"><li v-for="b in charter.blocks" :key="b.title"><b>{{ b.title }}</b><br />{{ b.body }}</li></ol>
                <p class="help mt-3">Versions : <span v-for="v in versions" :key="v.version" class="mr-2">v{{ v.version }} ({{ v.date }}){{ v.note ? ' — ' + v.note : '' }}</span></p></section>
            <section class="card flex flex-col gap-4 p-5" aria-labelledby="h-d"><h2 id="h-d" class="h2">Diffusions et accusés de lecture</h2>
                <form v-if="manage" class="grid items-end gap-3 md:grid-cols-3" @submit.prevent="form.transform((d) => ({ ...d, organization_id: d.organization_id === '' ? null : d.organization_id })).post(route('admin.metier.charters.distribute', charter.ulid), { preserveScroll: true, onSuccess: () => form.reset() })">
                    <div class="field"><label for="o-n">Organisation destinataire</label><input id="o-n" v-model="form.organization_name" class="input" required /></div>
                    <div class="field"><label for="o-i">N° organisation (facultatif)</label><input id="o-i" v-model.number="form.organization_id" type="number" min="1" class="input" /></div>
                    <div><button class="btn btn-navy btn-sm" :disabled="form.processing">Diffuser (version {{ charter.version }})</button></div>
                </form>
                <article v-for="d in distributions" :key="d.ulid" class="border-t border-line pt-3"><h3 class="font-bold">{{ d.organization_name }} <span class="muted text-xs">v{{ d.version }}</span></h3>
                    <CopyLink :href="d.link" :label="`le lien de ${d.organization_name}`" />
                    <ul class="m-0 mt-2 list-none p-0 text-sm"><li v-for="a in d.acknowledgements" :key="a.email">{{ a.name }} ({{ a.email }}) — adhésion le {{ a.at }}</li><li v-if="!d.acknowledgements.length" class="muted">Aucun accusé pour le moment.</li></ul></article>
            </section>
        </div>
    </AppLayout>
</template>
