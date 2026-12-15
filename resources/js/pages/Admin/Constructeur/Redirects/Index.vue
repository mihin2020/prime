<script setup lang="ts">
import ConstructeurTabs from '@/components/constructeur/ConstructeurTabs.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';

interface Row { id: number; from_path: string; to_path: string; status_code: number; hits: number }
defineProps<{ redirects: Row[] }>();
const form = useForm({ from_path: '/', to_path: '/', status_code: 301 });
const err = (k: string) => (form.errors as Record<string, string>)[k];
const add = () => form.post(route('admin.builder.redirects.store'), { preserveScroll: true, onSuccess: () => form.reset() });
const remove = (r: Row) => confirm(`Supprimer la redirection de ${r.from_path} ?`) && router.delete(route('admin.builder.redirects.destroy', r.id), { preserveScroll: true });
</script>

<template>
    <AppLayout space="admin" title="Redirections" active="builder">
        <ConstructeurTabs current="redirects" />
        <form class="card mb-6 grid gap-3 p-4 md:grid-cols-[1fr_1fr_8rem_auto]" novalidate @submit.prevent="add">
            <div class="field"><label for="r-from">Ancienne adresse</label><input id="r-from" v-model="form.from_path" class="input" placeholder="/ancienne-page" /><span v-if="err('from_path')" class="err-t" role="alert">{{ err('from_path') }}</span></div>
            <div class="field"><label for="r-to">Nouvelle adresse</label><input id="r-to" v-model="form.to_path" class="input" placeholder="/p/nouvelle-page ou https://…" /><span v-if="err('to_path')" class="err-t" role="alert">{{ err('to_path') }}</span></div>
            <div class="field"><label for="r-code">Type</label><select id="r-code" v-model.number="form.status_code" class="select"><option :value="301">301 définitive</option><option :value="302">302 temporaire</option></select></div>
            <button type="submit" class="btn btn-navy self-end" :disabled="form.processing">Ajouter</button>
        </form>
        <div class="overflow-x-auto">
            <table class="tbl min-w-[560px]">
                <thead><tr><th scope="col">De</th><th scope="col">Vers</th><th scope="col">Type</th><th scope="col">Usages</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                    <tr v-for="r in redirects" :key="r.id">
                        <td><code>{{ r.from_path }}</code></td><td class="break-all"><code>{{ r.to_path }}</code></td><td>{{ r.status_code }}</td><td>{{ r.hits }}</td>
                        <td class="text-right"><button type="button" class="btn btn-ghost btn-sm !text-err" @click="remove(r)">Supprimer</button></td>
                    </tr>
                    <tr v-if="!redirects.length"><td colspan="5" class="py-8 text-center muted">Aucune redirection.</td></tr>
                </tbody>
            </table>
        </div>
        <p class="mt-3 text-[13px] muted">Les redirections s’appliquent lorsqu’aucune page ne correspond à l’adresse demandée, avant l’erreur 404. Les boucles sont refusées.</p>
    </AppLayout>
</template>
