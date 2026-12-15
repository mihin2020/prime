<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { ref } from 'vue';

/** Administration des abonnements : formules et abonnés. */
interface PlanRow {
    ulid: string; name: string; slug: string; description: string | null; price: number; period: string; period_label: string;
    trial_days: number; status: string; status_label: string; course_ulids: string[]; subscriptions_count: number;
}
interface Subscriber { ulid: string; user: string; email: string; plan: string; status_label: string; status_tone: string; period_end: string; auto_renew: boolean }

defineProps<{ tab: string; plans: PlanRow[]; courses: { ulid: string; title: string }[]; subscribers: Subscriber[]; canManage: boolean }>();

const editing = ref<string | null>(null);
const form = useForm({ name: '', slug: '', description: '', price: 15000, period: 'monthly', trial_days: 0, status: 'draft', course_ulids: [] as string[] });

function startNew() {
    editing.value = 'new';
    form.reset();
    form.clearErrors();
}
function startEdit(p: PlanRow) {
    editing.value = p.ulid;
    form.clearErrors();
    form.defaults({ name: p.name, slug: p.slug, description: p.description ?? '', price: p.price, period: p.period, trial_days: p.trial_days, status: p.status, course_ulids: [...p.course_ulids] }).reset();
}
function save() {
    const done = { preserveScroll: true, onSuccess: () => (editing.value = null) };
    if (editing.value === 'new') form.post(route('admin.subscriptions.plans.store'), done);
    else form.put(route('admin.subscriptions.plans.update', editing.value as string), done);
}
function remove(p: PlanRow) {
    if (confirm(`Supprimer la formule « ${p.name} » ? Si elle a des abonnés, elle sera archivée.`)) router.delete(route('admin.subscriptions.plans.destroy', p.ulid), { preserveScroll: true });
}
</script>

<template>
    <AppLayout space="admin" title="Abonnements" active="subscriptions">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="tabs" aria-label="Sections">
                    <Link :href="route('admin.subscriptions.index')" :class="{ on: tab === 'formules' }" preserve-scroll>Formules ({{ plans.length }})</Link>
                    <Link :href="route('admin.subscriptions.index', { onglet: 'abonnes' })" :class="{ on: tab === 'abonnes' }" preserve-scroll>Abonnés ({{ subscribers.length }})</Link>
                </nav>
                <button v-if="canManage && tab === 'formules'" type="button" class="btn btn-gold btn-sm" @click="startNew"><Plus class="size-3.5" aria-hidden="true" /> Nouvelle formule</button>
            </div>

            <form v-if="editing" class="card grid gap-4 p-5 md:grid-cols-2" @submit.prevent="save">
                <div class="field"><label for="p-name">Nom</label><input id="p-name" v-model="form.name" class="input" required /><p v-if="form.errors.name" class="err-t">{{ form.errors.name }}</p></div>
                <div class="field"><label for="p-price">Prix par période (FCFA)</label><input id="p-price" v-model.number="form.price" type="number" min="0" class="input" required /><p v-if="form.errors.price" class="err-t">{{ form.errors.price }}</p></div>
                <div class="field"><label for="p-period">Périodicité</label><select id="p-period" v-model="form.period" class="select"><option value="monthly">Mensuelle</option><option value="quarterly">Trimestrielle</option><option value="annual">Annuelle</option></select></div>
                <div class="field"><label for="p-trial">Essai gratuit (jours)</label><input id="p-trial" v-model.number="form.trial_days" type="number" min="0" max="90" class="input" /></div>
                <div class="field"><label for="p-status">Statut</label><select id="p-status" v-model="form.status" class="select"><option value="draft">Brouillon</option><option value="active">Actif</option><option value="archived">Archivé</option></select></div>
                <div class="field"><label for="p-desc">Description</label><textarea id="p-desc" v-model="form.description" class="textarea" rows="2" /></div>
                <fieldset class="md:col-span-2">
                    <legend class="mb-2 text-sm font-semibold">Cours inclus</legend>
                    <p v-if="!courses.length" class="help">Aucun cours disponible.</p>
                    <div class="grid gap-1 sm:grid-cols-2"><label v-for="c in courses" :key="c.ulid" class="check"><input v-model="form.course_ulids" type="checkbox" :value="c.ulid" /> {{ c.title }}</label></div>
                </fieldset>
                <div class="flex gap-2 md:col-span-2">
                    <button type="submit" class="btn btn-gold btn-sm" :disabled="form.processing">Enregistrer</button>
                    <button type="button" class="btn btn-ghost btn-sm" @click="editing = null">Annuler</button>
                </div>
            </form>

            <div v-if="tab === 'formules'" class="overflow-x-auto">
                <table class="tbl min-w-[760px] bg-white">
                    <thead><tr><th scope="col">Formule</th><th scope="col">Prix</th><th scope="col">Essai</th><th scope="col">Cours</th><th scope="col">Abonnés</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody>
                        <tr v-if="!plans.length"><td colspan="7" class="text-center muted">Aucune formule.</td></tr>
                        <tr v-for="p in plans" :key="p.ulid">
                            <td><b>{{ p.name }}</b><br /><span class="text-xs muted">{{ p.period_label }}</span></td>
                            <td>{{ formatFcfa(p.price) }}</td>
                            <td>{{ p.trial_days ? `${p.trial_days} j` : 'Aucun' }}</td>
                            <td>{{ p.course_ulids.length }}</td>
                            <td>{{ p.subscriptions_count }}</td>
                            <td><span class="chip" :class="p.status === 'active' ? 'c-ok' : 'c-mute'">{{ p.status_label }}</span></td>
                            <td v-if="canManage" class="flex justify-end gap-2">
                                <button type="button" class="btn btn-ghost btn-sm" :aria-label="`Modifier ${p.name}`" @click="startEdit(p)"><Pencil class="size-3.5" aria-hidden="true" /></button>
                                <button type="button" class="btn btn-ghost btn-sm" :aria-label="`Supprimer ${p.name}`" @click="remove(p)"><Trash2 class="size-3.5" aria-hidden="true" /></button>
                            </td>
                            <td v-else />
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="overflow-x-auto">
                <table class="tbl min-w-[720px] bg-white">
                    <thead><tr><th scope="col">Abonné</th><th scope="col">Formule</th><th scope="col">Statut</th><th scope="col">Fin de période</th><th scope="col">Reconduction</th></tr></thead>
                    <tbody>
                        <tr v-if="!subscribers.length"><td colspan="5" class="text-center muted">Aucun abonné.</td></tr>
                        <tr v-for="s in subscribers" :key="s.ulid">
                            <td><b>{{ s.user }}</b><br /><span class="text-xs muted">{{ s.email }}</span></td>
                            <td>{{ s.plan }}</td>
                            <td><span class="chip" :class="s.status_tone">{{ s.status_label }}</span></td>
                            <td>{{ formatDate(s.period_end, { dateStyle: 'medium' }) }}</td>
                            <td>{{ s.auto_renew ? 'Oui' : 'Non' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </AppLayout>
</template>
