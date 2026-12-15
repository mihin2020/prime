<script setup lang="ts">
import NameFields from '@/components/ui/NameFields.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { router, useForm } from '@inertiajs/vue3';
import { RefreshCw, Trash2, Upload, UserPlus } from 'lucide-vue-next';

/** Collaborateurs : invitation par e-mail, import CSV (maquette OrgCollaborateurs). */
interface Member { id: string; name: string; email: string; phone: string | null; role: string; status: string; invited_at: string | null; joined_at: string | null }
defineProps<{
    organization: string;
    members: Member[];
    import_report: { imported: number; rows: number; errors: { line: number; message: string }[] } | null;
    max_rows: number;
}>();
const invite = useForm({ name: '', email: '', phone: '', role: 'member' });
const csv = useForm<{ file: File | null }>({ file: null });
const remove = (m: Member) => window.confirm(`Retirer ${m.name} de l’organisation ?`) && router.delete(route('organisation.members.destroy', m.id), { preserveScroll: true });
</script>

<template>
    <AppLayout space="organisation" title="Collaborateurs" active="members">
        <div class="flex flex-col gap-6">
            <div class="grid gap-6 lg:grid-cols-2">
                <form class="card grid gap-3 p-5 sm:grid-cols-2" @submit.prevent="invite.post(route('organisation.members.store'), { preserveScroll: true, onSuccess: () => invite.reset() })">
                    <h2 class="text-lg font-semibold sm:col-span-2">Inviter un collaborateur</h2>
                    <NameFields id="i-name" v-model="invite.name" :error="invite.errors.name" />
                    <div class="field"><label for="i-email">E-mail</label><input id="i-email" v-model="invite.email" type="email" class="input" required /><p v-if="invite.errors.email" class="err-t">{{ invite.errors.email }}</p></div>
                    <div class="field"><label for="i-phone">Téléphone</label><input id="i-phone" v-model="invite.phone" class="input" /></div>
                    <div class="field"><label for="i-role">Rôle</label><select id="i-role" v-model="invite.role" class="select"><option value="member">Membre</option><option value="admin">Administrateur</option></select></div>
                    <div class="sm:col-span-2"><button type="submit" class="btn btn-navy btn-sm" :disabled="invite.processing"><UserPlus class="size-3.5" aria-hidden="true" /> Envoyer l’invitation</button></div>
                </form>

                <form class="card flex flex-col gap-3 p-5" @submit.prevent="csv.post(route('organisation.members.import'), { forceFormData: true, preserveScroll: true, onSuccess: () => csv.reset() })">
                    <h2 class="text-lg font-semibold">Importer un fichier CSV</h2>
                    <p class="help">Colonnes : nom, e-mail, téléphone (séparateur virgule ou point-virgule). {{ max_rows }} lignes au maximum.</p>
                    <div class="field"><label for="csv">Fichier CSV</label><input id="csv" type="file" accept=".csv,.txt" class="input" @input="csv.file = ($event.target as HTMLInputElement).files?.[0] ?? null" /><p v-if="csv.errors.file" class="err-t">{{ csv.errors.file }}</p></div>
                    <button type="submit" class="btn btn-ghost btn-sm self-start" :disabled="csv.processing || !csv.file"><Upload class="size-3.5" aria-hidden="true" /> Importer</button>
                    <div v-if="import_report" class="soft p-3 text-sm" role="status">
                        <p><b>{{ import_report.imported }}</b> collaborateur(s) invité(s) sur {{ import_report.rows }} ligne(s).</p>
                        <ul v-if="import_report.errors.length" class="mt-2 list-disc pl-5">
                            <li v-for="(e, i) in import_report.errors" :key="i" class="text-err">{{ e.line ? `Ligne ${e.line} : ` : '' }}{{ e.message }}</li>
                        </ul>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="tbl min-w-[720px] bg-white">
                    <caption class="sr-only">Collaborateurs de {{ organization }}</caption>
                    <thead><tr><th scope="col">Collaborateur</th><th scope="col">Téléphone</th><th scope="col">Rôle</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-if="!members.length"><td colspan="5" class="text-center muted">Aucun collaborateur. Invitez le premier par e-mail ou importez un fichier CSV.</td></tr>
                        <tr v-for="m in members" :key="m.id">
                            <td><b>{{ m.name }}</b><br /><span class="text-xs muted">{{ m.email }}</span></td>
                            <td>{{ m.phone ?? '–' }}</td>
                            <td>{{ m.role === 'admin' ? 'Administrateur' : 'Membre' }}</td>
                            <td><span class="chip" :class="m.status === 'active' ? 'c-ok' : 'c-warn'">{{ m.status === 'active' ? 'Actif' : 'Invité' }}</span><span v-if="m.status === 'active' && m.joined_at" class="ml-2 text-xs muted">depuis le {{ formatDate(m.joined_at, { dateStyle: 'medium' }) }}</span></td>
                            <td class="text-right">
                                <button v-if="m.status === 'invited'" type="button" class="btn btn-ghost btn-sm" :aria-label="`Renvoyer l’invitation à ${m.name}`" @click="router.post(route('organisation.members.resend', m.id), {}, { preserveScroll: true })"><RefreshCw class="size-3.5" aria-hidden="true" /></button>
                                <button type="button" class="btn btn-ghost btn-sm" :aria-label="`Retirer ${m.name}`" @click="remove(m)"><Trash2 class="size-3.5" aria-hidden="true" /></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>