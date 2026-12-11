<script setup lang="ts">
import AdminTabs from '@/components/offres/AdminTabs.vue';
import type { Option } from '@/components/offres/types';
import { useShared } from '@/composables/useShared';
import AppLayout from '@/layouts/AppLayout.vue';
import { router, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Remises automatiques sans code (CPN-05) : par volume ou tarif de groupe, portée secteur ou formule. */
interface Rule {
    ulid: string;
    name: string;
    scope: string;
    scope_label: string;
    target: string | null;
    sector: string | null;
    formula: string | null;
    type: string;
    threshold: number;
    percent: number;
    is_active: boolean;
    description: string;
}

defineProps<{ rules: Rule[]; sectors: { ulid: string; name: string }[]; formulas: { ulid: string; name: string }[]; options: { discountTypes: Option[] } }>();
const { can, hasRole } = useShared();
const canManage = computed(() => hasRole('super-admin') || can('offers.offer.manage'));

const editing = ref<string | null>(null);
const open = ref(false);
const form = useForm({ name: '', scope: 'sector', sector: '', formula: '', type: 'volume', threshold: 3, percent: 10, is_active: true });

function create() {
    editing.value = null;
    form.defaults({ name: '', scope: 'sector', sector: '', formula: '', type: 'volume', threshold: 3, percent: 10, is_active: true });
    form.reset();
    form.clearErrors();
    open.value = true;
}
function edit(r: Rule) {
    editing.value = r.ulid;
    form.defaults({ name: r.name, scope: r.scope, sector: r.sector ?? '', formula: r.formula ?? '', type: r.type, threshold: r.threshold, percent: r.percent, is_active: r.is_active });
    form.reset();
    form.clearErrors();
    open.value = true;
}
function save() {
    const opts = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (editing.value) form.put(route('admin.offers.discounts.update', editing.value), opts);
    else form.post(route('admin.offers.discounts.store'), opts);
}
function destroy(r: Rule) {
    if (confirm(`Supprimer la règle « ${r.name} » ? Les devis déjà émis ne sont pas modifiés.`)) router.delete(route('admin.offers.discounts.destroy', r.ulid), { preserveScroll: true });
}
</script>

<template>
    <AppLayout space="admin" title="Offres et formules" active="offers">
        <AdminTabs current="discounts" />

        <div class="flex flex-wrap items-start gap-6">
            <section class="flex min-w-0 flex-[2_1_520px] flex-col gap-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p class="max-w-xl text-sm muted">Les remises s’appliquent automatiquement au simulateur et aux estimations. Une seule remise s’applique : la plus avantageuse.</p>
                    <button v-if="canManage" type="button" class="btn btn-gold btn-sm" @click="create"><Plus class="size-4" aria-hidden="true" /> Nouvelle règle</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[640px] bg-white">
                        <thead><tr><th scope="col">Règle</th><th scope="col">Portée</th><th scope="col">Condition</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            <tr v-for="r in rules" :key="r.ulid">
                                <td><b>{{ r.name }}</b></td>
                                <td>{{ r.scope_label }} · {{ r.target ?? '—' }}</td>
                                <td>{{ r.description }}</td>
                                <td><span class="chip" :class="r.is_active ? 'c-ok' : 'c-mute'">{{ r.is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="whitespace-nowrap text-right">
                                    <template v-if="canManage">
                                        <button type="button" class="icon-btn size-8" :aria-label="`Modifier ${r.name}`" @click="edit(r)"><Pencil class="size-4" aria-hidden="true" /></button>
                                        <button type="button" class="icon-btn size-8" :aria-label="`Supprimer ${r.name}`" @click="destroy(r)"><Trash2 class="size-4" aria-hidden="true" /></button>
                                    </template>
                                </td>
                            </tr>
                            <tr v-if="!rules.length"><td colspan="5" class="muted">Aucune règle de remise.</td></tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <form v-if="open && canManage" class="card flex flex-[1_1_340px] flex-col gap-4 p-6" @submit.prevent="save">
                <h2 class="text-lg">{{ editing ? 'Modifier la règle' : 'Nouvelle règle' }}</h2>
                <div class="field"><label for="d-name">Nom *</label><input id="d-name" v-model="form.name" class="input" required maxlength="120" /><span v-if="form.errors.name" class="err-t">{{ form.errors.name }}</span></div>
                <div class="field"><label for="d-scope">Portée</label><select id="d-scope" v-model="form.scope" class="select"><option value="sector">Secteur</option><option value="formula">Formule</option></select></div>
                <div v-if="form.scope === 'sector'" class="field">
                    <label for="d-sector">Secteur *</label>
                    <select id="d-sector" v-model="form.sector" class="select"><option value="" disabled>Choisir</option><option v-for="s in sectors" :key="s.ulid" :value="s.ulid">{{ s.name }}</option></select>
                    <span v-if="form.errors.sector" class="err-t">{{ form.errors.sector }}</span>
                </div>
                <div v-else class="field">
                    <label for="d-formula">Formule *</label>
                    <select id="d-formula" v-model="form.formula" class="select"><option value="" disabled>Choisir</option><option v-for="f in formulas" :key="f.ulid" :value="f.ulid">{{ f.name }}</option></select>
                    <span v-if="form.errors.formula" class="err-t">{{ form.errors.formula }}</span>
                </div>
                <div class="field"><label for="d-type">Type</label><select id="d-type" v-model="form.type" class="select"><option v-for="t in options.discountTypes" :key="t.value" :value="t.value">{{ t.label }}</option></select></div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="field"><label for="d-th">Seuil (dès)</label><input id="d-th" v-model.number="form.threshold" class="input" type="number" min="2" /><span v-if="form.errors.threshold" class="err-t">{{ form.errors.threshold }}</span></div>
                    <div class="field"><label for="d-pc">Remise (%)</label><input id="d-pc" v-model.number="form.percent" class="input" type="number" min="1" max="90" /><span v-if="form.errors.percent" class="err-t">{{ form.errors.percent }}</span></div>
                </div>
                <label class="check"><input v-model="form.is_active" type="checkbox" /> Règle active</label>
                <div class="flex justify-end gap-2.5 border-t border-line pt-4">
                    <button type="button" class="btn btn-ghost" @click="open = false">Annuler</button>
                    <button type="submit" class="btn btn-navy" :disabled="form.processing">Enregistrer</button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
