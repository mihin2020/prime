<script setup lang="ts">
import CountrySelect from '@/components/ui/CountrySelect.vue';
import PhoneInput from '@/components/ui/PhoneInput.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link, router, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Ban, KeyRound, LogOut, RotateCcw, Save, ShieldOff } from 'lucide-vue-next';
import { ref } from 'vue';

/** Fiche utilisateur : édition, rôle, suspension, déconnexion forcée, anonymisation. */
interface Target {
    ulid: string;
    name: string;
    first_name: string | null;
    last_name: string | null;
    email: string;
    phone: string | null;
    job_title: string | null;
    city: string | null;
    country: string | null;
    status: string;
    roles: string[];
    two_factor: boolean;
    email_verified: boolean;
    last_login_at: string | null;
    created_at: string | null;
}
const props = defineProps<{
    target: Target;
    assignable: string[];
    roles: Record<string, string>;
    is_self: boolean;
    can_edit: boolean;
    activity: { description: string; module: string; created_at: string }[];
}>();

const words = props.target.name.trim().split(/\s+/);
const form = useForm({
    last_name: props.target.last_name ?? words[words.length - 1] ?? '',
    first_name: props.target.first_name ?? words.slice(0, -1).join(' '),
    phone: props.target.phone ?? '',
    job_title: props.target.job_title ?? '',
    city: props.target.city ?? '',
    country: props.target.country ?? 'BF',
});
const STATUS: Record<string, string> = { active: 'Actif', suspended: 'Suspendu', anonymized: 'Anonymisé' };
const resend = () => confirm('Créer un nouveau mot de passe provisoire et l’envoyer par e-mail ?') && act('admin.users.credentials');
const role = useForm({ role: props.target.roles[0] ?? 'student' });
const confirmText = ref('');
const act = (name: string) => router.post(route(name, props.target.ulid), {}, { preserveScroll: true });
const suspend = () => confirm('Suspendre ce compte ? Ses sessions seront fermées.') && act('admin.users.suspend');
const anonymize = () => router.post(route('admin.users.anonymize', props.target.ulid), { confirm: confirmText.value }, { preserveScroll: true });
</script>

<template>
    <AppLayout space="admin" :title="target.name" active="users">
        <div class="flex flex-col gap-6">
            <Link :href="route('admin.users.index')" class="inline-flex items-center gap-1 text-sm no-underline"><ArrowLeft class="size-4" aria-hidden="true" /> Utilisateurs</Link>
            <div class="grid gap-6 lg:grid-cols-[1fr_340px]">
                <form class="card flex flex-col gap-4 p-5" @submit.prevent="form.put(route('admin.users.update', target.ulid), { preserveScroll: true })">
                    <h2 class="text-[16px] font-semibold">Informations</h2>
                    <p class="text-sm muted">{{ target.email }} · {{ target.email_verified ? 'e-mail vérifié' : 'e-mail non vérifié' }} · 2FA {{ target.two_factor ? 'activée' : 'inactive' }}</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="field"><label for="f-ln">Nom</label><input id="f-ln" v-model="form.last_name" class="input" :disabled="!can_edit" required /><p v-if="form.errors.last_name" class="err-t">{{ form.errors.last_name }}</p></div>
                        <div class="field"><label for="f-fn">Prénom</label><input id="f-fn" v-model="form.first_name" class="input" :disabled="!can_edit" required /><p v-if="form.errors.first_name" class="err-t">{{ form.errors.first_name }}</p></div>
                        <div class="field"><label for="f-phone">Téléphone</label><PhoneInput id="f-phone" v-model="form.phone" :country="form.country" :disabled="!can_edit" /></div>
                        <div class="field"><label for="f-job">Fonction</label><input id="f-job" v-model="form.job_title" class="input" :disabled="!can_edit" /></div>
                        <div class="field"><label for="f-city">Ville</label><input id="f-city" v-model="form.city" class="input" :disabled="!can_edit" /></div>
                        <div class="field"><label for="f-country">Pays</label><CountrySelect id="f-country" v-model="form.country" /></div>
                    </div>
                    <button v-if="can_edit" type="submit" class="btn btn-navy self-start" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer</button>
                </form>

                <aside class="flex flex-col gap-5">
                    <section class="card flex flex-col gap-3 p-5" aria-label="Rôle et statut">
                        <p class="text-sm">Statut : <span class="chip" :class="target.status === 'active' ? 'c-ok' : 'c-err'">{{ STATUS[target.status] ?? target.status }}</span></p>
                        <form v-if="can_edit && !is_self" class="field" @submit.prevent="role.put(route('admin.users.role', target.ulid), { preserveScroll: true })">
                            <label for="f-role">Rôle</label>
                            <select id="f-role" v-model="role.role" class="select"><option v-for="r in assignable" :key="r" :value="r">{{ roles[r] ?? r }}</option></select>
                            <p v-if="role.errors.role" class="err-t">{{ role.errors.role }}</p>
                            <button type="submit" class="btn btn-ghost btn-sm mt-2" :disabled="role.processing">Changer le rôle</button>
                        </form>
                        <p v-else class="text-sm">Rôle : {{ target.roles.map((r) => roles[r] ?? r).join(', ') || '—' }} <span v-if="is_self" class="help">(vous ne pouvez pas modifier votre propre rôle)</span></p>
                        <template v-if="can_edit && !is_self">
                            <button v-if="target.status === 'active'" type="button" class="btn btn-ghost" @click="resend"><KeyRound class="size-4" aria-hidden="true" /> Renvoyer les identifiants</button>
                            <button v-if="target.status === 'active'" type="button" class="btn btn-ghost" @click="suspend"><Ban class="size-4" aria-hidden="true" /> Suspendre</button>
                            <button v-else-if="target.status === 'suspended'" type="button" class="btn btn-ghost" @click="act('admin.users.reactivate')"><RotateCcw class="size-4" aria-hidden="true" /> Réactiver</button>
                            <button type="button" class="btn btn-ghost" @click="act('admin.users.logout')"><LogOut class="size-4" aria-hidden="true" /> Forcer la déconnexion</button>
                        </template>
                    </section>
                    <section v-if="can_edit && !is_self && target.status !== 'anonymized' && !target.roles.includes('super-admin')" class="card flex flex-col gap-2 p-5" aria-label="Droit à l’effacement">
                        <h3 class="text-sm font-semibold">Anonymisation (droit à l’effacement)</h3>
                        <p class="help">Efface les données personnelles de façon irréversible. Tapez ANONYMISER pour confirmer.</p>
                        <input v-model="confirmText" class="input" aria-label="Confirmation" autocomplete="off" />
                        <button type="button" class="btn btn-ghost" :disabled="confirmText !== 'ANONYMISER'" @click="anonymize"><ShieldOff class="size-4" aria-hidden="true" /> Anonymiser</button>
                    </section>
                </aside>
            </div>
            <section class="card p-5" aria-label="Activité récente">
                <h2 class="mb-3 text-[16px] font-semibold">Activité récente</h2>
                <p v-if="!activity.length" class="text-sm muted">Aucune activité enregistrée.</p>
                <ul v-else class="flex flex-col gap-1 text-sm"><li v-for="(a, i) in activity" :key="i">{{ formatDate(a.created_at, { dateStyle: 'short', timeStyle: 'short' }) }} · <b>{{ a.module }}</b> · {{ a.description }}</li></ul>
            </section>
        </div>
    </AppLayout>
</template>
