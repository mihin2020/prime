<script setup lang="ts">
import Pagination from '@/components/admin/Pagination.vue';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link, router } from '@inertiajs/vue3';
import { Download, Plus, Search } from 'lucide-vue-next';
import { reactive } from 'vue';

/** Liste des utilisateurs (maquette AdminUtilisateurs). */
interface Row {
    ulid: string;
    name: string;
    email: string;
    status: string;
    roles: string[];
    last_login_at: string | null;
}
const props = defineProps<{
    users: { data: Row[]; links: { url: string | null; label: string; active: boolean }[] };
    filters: { q?: string; role?: string; status?: string };
    roles: Record<string, string>;
    instructors_only: boolean;
}>();
const { can, hasRole } = useShared();
const canManage = hasRole('super-admin') || can('core.user.manage');
const f = reactive({ q: props.filters.q ?? '', role: props.filters.role ?? '', status: props.filters.status ?? '' });
const query = () => Object.fromEntries(Object.entries(f).filter(([, v]) => v));
const search = () => router.get(route(props.instructors_only ? 'admin.instructors.index' : 'admin.users.index'), query(), { preserveState: true, preserveScroll: true });
const tone = (s: string) => ({ active: 'c-ok', suspended: 'c-err', anonymized: 'c-mute' })[s] ?? 'c-mute';
const label = (s: string) => ({ active: 'Actif', suspended: 'Suspendu', anonymized: 'Anonymisé' })[s] ?? s;
</script>

<template>
    <AppLayout space="admin" :title="instructors_only ? 'Formateurs' : 'Utilisateurs'" :active="instructors_only ? 'instructors' : 'users'">
        <div class="flex flex-col gap-5">
            <form class="flex flex-wrap items-end gap-3" role="search" @submit.prevent="search">
                <div class="field"><label for="u-q">Recherche</label><input id="u-q" v-model="f.q" class="input" placeholder="Nom, e-mail, téléphone" /></div>
                <div v-if="!instructors_only" class="field"><label for="u-role">Rôle</label><select id="u-role" v-model="f.role" class="select"><option value="">Tous</option><option v-for="(l, k) in roles" :key="k" :value="k">{{ l }}</option></select></div>
                <div class="field"><label for="u-st">Statut</label><select id="u-st" v-model="f.status" class="select"><option value="">Tous</option><option value="active">Actif</option><option value="suspended">Suspendu</option><option value="anonymized">Anonymisé</option></select></div>
                <button type="submit" class="btn btn-navy"><Search class="size-4" aria-hidden="true" /> Filtrer</button>
                <span class="flex-1" />
                <a :href="route('admin.users.export', query())" class="btn btn-ghost"><Download class="size-4" aria-hidden="true" /> Export CSV</a>
                <Link v-if="canManage" :href="route('admin.users.create', instructors_only ? { role: 'instructor' } : {})" class="btn btn-gold"><Plus class="size-4" aria-hidden="true" /> {{ instructors_only ? 'Ajouter un formateur' : 'Nouvel utilisateur' }}</Link>
            </form>
            <div class="card overflow-x-auto">
                <table class="tbl">
                    <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Dernière connexion</th></tr></thead>
                    <tbody>
                        <tr v-for="u in users.data" :key="u.ulid">
                            <td><Link :href="route('admin.users.show', u.ulid)" class="font-medium">{{ u.name }}</Link></td>
                            <td>{{ u.email }}</td>
                            <td>{{ u.roles.map((r) => roles[r] ?? r).join(', ') }}</td>
                            <td><span class="chip" :class="tone(u.status)">{{ label(u.status) }}</span></td>
                            <td>{{ u.last_login_at ? formatDate(u.last_login_at, { dateStyle: 'medium', timeStyle: 'short' }) : '—' }}</td>
                        </tr>
                        <tr v-if="!users.data.length"><td colspan="5" class="muted">Aucun utilisateur ne correspond.</td></tr>
                    </tbody>
                </table>
            </div>
            <Pagination :links="users.links" />
        </div>
    </AppLayout>
</template>
