<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Archive, Pencil, Plus, Trash2, X } from 'lucide-vue-next';
import { ref } from 'vue';

interface CouponRow {
    ulid: string;
    code: string;
    description: string | null;
    scope: 'global' | 'types';
    scope_types: string[];
    discount_type: 'percent' | 'fixed';
    value: number;
    value_label: string;
    max_uses_per_user: number | null;
    max_uses_total: number | null;
    min_order_amount: number | null;
    starts_at: string | null;
    expires_at: string | null;
    expired: boolean;
    is_active: boolean;
    archived: boolean;
    uses: number;
}

const props = defineProps<{ coupons: CouponRow[]; archived: boolean; types: string[]; suggestedCode: string; canManage: boolean }>();

const editing = ref<CouponRow | null>(null);
const open = ref(false);
const empty = () => ({
    code: '',
    description: '',
    scope: 'global' as 'global' | 'types',
    scope_types: [] as string[],
    discount_type: 'percent' as 'percent' | 'fixed',
    value: 10 as number | null,
    max_uses_per_user: 1 as number | null,
    max_uses_total: null as number | null,
    min_order_amount: null as number | null,
    starts_at: '' as string | null,
    expires_at: '' as string | null,
    is_active: true,
});
const form = useForm(empty());

function create() {
    editing.value = null;
    form.defaults(empty());
    form.reset();
    form.clearErrors();
    open.value = true;
}
function edit(c: CouponRow) {
    editing.value = c;
    form.clearErrors();
    Object.assign(form, {
        code: c.code,
        description: c.description ?? '',
        scope: c.scope,
        scope_types: [...c.scope_types],
        discount_type: c.discount_type,
        value: c.value,
        max_uses_per_user: c.max_uses_per_user,
        max_uses_total: c.max_uses_total,
        min_order_amount: c.min_order_amount,
        starts_at: c.starts_at ?? '',
        expires_at: c.expires_at ?? '',
        is_active: c.is_active,
    });
    open.value = true;
}
function generate() {
    form.code = props.suggestedCode;
}
function save() {
    const options = { preserveScroll: true, onSuccess: () => (open.value = false) };
    if (editing.value) form.put(route('admin.coupons.update', editing.value.ulid), options);
    else form.post(route('admin.coupons.store'), options);
}
function destroy(c: CouponRow) {
    const msg = c.uses > 0 ? `Le coupon ${c.code} a déjà servi : il sera archivé pour conserver l’historique. Continuer ?` : `Supprimer définitivement le coupon ${c.code} ?`;
    if (confirm(msg)) router.delete(route('admin.coupons.destroy', c.ulid), { preserveScroll: true });
}
function scopeLabel(c: CouponRow) {
    return c.scope === 'global' ? 'Global' : `Type · ${c.scope_types.join(', ')}`;
}
</script>

<template>
    <AppLayout space="admin" title="Coupons et remises" active="coupons">
        <div class="flex flex-wrap items-start gap-6">
            <section class="flex min-w-0 flex-[2_1_600px] flex-col gap-3.5">
                <div class="flex flex-wrap items-center justify-between gap-2.5">
                    <nav class="tabs p-1" aria-label="Vue">
                        <Link :href="route('admin.coupons.index')" :class="{ on: !archived }">Codes promo</Link>
                        <Link :href="route('admin.coupons.index', { vue: 'archives' })" :class="{ on: archived }">Archivés</Link>
                    </nav>
                    <button v-if="canManage && !archived" type="button" class="btn btn-gold btn-sm" @click="create"><Plus class="size-4" aria-hidden="true" /> Nouveau coupon</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[720px] bg-white">
                        <thead>
                            <tr>
                                <th scope="col" class="w-[18%]">Code</th>
                                <th scope="col" class="w-[20%]">Portée</th>
                                <th scope="col" class="w-[14%]">Remise</th>
                                <th scope="col" class="w-[16%]">Utilisations</th>
                                <th scope="col" class="w-[14%]">Expire</th>
                                <th scope="col" class="w-[10%]">Actif</th>
                                <th scope="col" class="w-[8%]"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="c in coupons" :key="c.ulid" :class="{ 'bg-navy-50': editing?.ulid === c.ulid && open }">
                                <td><b class="font-mono text-sm">{{ c.code }}</b><br v-if="c.description" /><span v-if="c.description" class="text-xs muted">{{ c.description }}</span></td>
                                <td>{{ scopeLabel(c) }}</td>
                                <td>{{ c.value_label }}<br v-if="c.min_order_amount" /><span v-if="c.min_order_amount" class="text-xs muted">dès {{ formatFcfa(c.min_order_amount) }}</span></td>
                                <td>{{ c.uses }} / {{ c.max_uses_total ?? '∞' }}<br /><span class="text-xs muted">{{ c.max_uses_per_user ?? '∞' }} par personne</span></td>
                                <td><span v-if="c.expired" class="chip c-mute">Expiré</span><template v-else>{{ c.expires_at ? formatDate(c.expires_at, { dateStyle: 'medium' }) : '—' }}</template></td>
                                <td><span class="chip" :class="c.archived ? 'c-mute' : c.is_active ? 'c-ok' : 'c-mute'">{{ c.archived ? 'Archivé' : c.is_active ? 'Actif' : 'Inactif' }}</span></td>
                                <td>
                                    <span v-if="canManage && !c.archived" class="flex gap-1">
                                        <button type="button" class="icon-btn size-8" :aria-label="`Modifier ${c.code}`" @click="edit(c)"><Pencil class="size-4" aria-hidden="true" /></button>
                                        <button type="button" class="icon-btn size-8" :aria-label="c.uses > 0 ? `Archiver ${c.code}` : `Supprimer ${c.code}`" @click="destroy(c)">
                                            <Archive v-if="c.uses > 0" class="size-4" aria-hidden="true" /><Trash2 v-else class="size-4" aria-hidden="true" />
                                        </button>
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="!coupons.length"><td colspan="7" class="py-8 text-center muted">{{ archived ? 'Aucun coupon archivé.' : 'Aucun coupon. Créez votre premier code promo.' }}</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="soft m-0 px-[18px] py-4 text-sm">Les remises automatiques (volume, tarif de groupe, tarif anticipé) sont gérées par le module Offres et formules.</p>
            </section>

            <form v-if="open && canManage" class="card flex flex-[1_1_400px] flex-col gap-3.5 border-navy p-6 shadow-[0_18px_40px_rgba(6,30,58,.12)]" @submit.prevent="save">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-semibold">{{ editing ? 'Modifier le coupon' : 'Nouveau coupon' }}</h2>
                    <button type="button" class="icon-btn size-[34px]" aria-label="Fermer" @click="open = false"><X class="size-4" aria-hidden="true" /></button>
                </div>
                <div class="field">
                    <label for="c-code">Code</label>
                    <div class="flex gap-2">
                        <input id="c-code" v-model="form.code" class="input font-mono font-semibold uppercase" :class="{ 'is-err': form.errors.code }" required />
                        <button type="button" class="btn btn-ghost btn-sm" @click="generate">Générer</button>
                    </div>
                    <span v-if="form.errors.code" class="err-t">{{ form.errors.code }}</span>
                </div>
                <div class="field">
                    <label for="c-desc">Description (facultatif)</label>
                    <input id="c-desc" v-model="form.description" class="input" />
                </div>
                <fieldset class="m-0 border-0 p-0">
                    <legend class="lbl mb-2">Portée</legend>
                    <div class="tabs p-1">
                        <button type="button" :class="{ on: form.scope === 'global' }" :aria-pressed="form.scope === 'global'" @click="form.scope = 'global'">Global</button>
                        <button type="button" :class="{ on: form.scope === 'types' }" :aria-pressed="form.scope === 'types'" :disabled="!types.length" @click="form.scope = 'types'">Par type d’élément</button>
                    </div>
                </fieldset>
                <fieldset v-if="form.scope === 'types'" class="m-0 flex flex-wrap gap-3 border-0 p-0">
                    <legend class="sr-only">Types d’éléments concernés</legend>
                    <label v-for="t in types" :key="t" class="check text-sm"><input v-model="form.scope_types" type="checkbox" :value="t" /> {{ t }}</label>
                    <span v-if="form.errors.scope_types" class="err-t w-full">{{ form.errors.scope_types }}</span>
                </fieldset>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="field">
                        <label for="c-type">Type de remise</label>
                        <select id="c-type" v-model="form.discount_type" class="select"><option value="percent">Pourcentage</option><option value="fixed">Montant fixe (FCFA)</option></select>
                    </div>
                    <div class="field">
                        <label for="c-value">Valeur {{ form.discount_type === 'percent' ? '(%)' : '(FCFA)' }}</label>
                        <input id="c-value" v-model.number="form.value" type="number" min="1" class="input" :class="{ 'is-err': form.errors.value }" required />
                        <span v-if="form.errors.value" class="err-t">{{ form.errors.value }}</span>
                    </div>
                    <div class="field">
                        <label for="c-user">Max. par apprenant</label>
                        <input id="c-user" v-model.number="form.max_uses_per_user" type="number" min="1" class="input" placeholder="Illimité" />
                    </div>
                    <div class="field">
                        <label for="c-total">Plafond global</label>
                        <input id="c-total" v-model.number="form.max_uses_total" type="number" min="1" class="input" placeholder="Illimité" />
                    </div>
                    <div class="field">
                        <label for="c-min">Commande minimale (FCFA)</label>
                        <input id="c-min" v-model.number="form.min_order_amount" type="number" min="0" class="input" placeholder="Aucune" />
                    </div>
                    <div class="field">
                        <label for="c-start">Valable à partir du</label>
                        <input id="c-start" v-model="form.starts_at" type="date" class="input" />
                    </div>
                    <div class="field">
                        <label for="c-exp">Expire le</label>
                        <input id="c-exp" v-model="form.expires_at" type="date" class="input" :class="{ 'is-err': form.errors.expires_at }" />
                        <span v-if="form.errors.expires_at" class="err-t">{{ form.errors.expires_at }}</span>
                    </div>
                </div>
                <div class="flex flex-wrap justify-between gap-2.5 border-t border-line pt-3.5">
                    <label class="check text-[12px]"><input v-model="form.is_active" type="checkbox" /> Actif</label>
                    <span class="flex gap-2.5">
                        <button type="button" class="btn btn-ghost btn-sm" @click="open = false">Annuler</button>
                        <button type="submit" class="btn btn-navy btn-sm" :disabled="form.processing">{{ editing ? 'Mettre à jour' : 'Créer le coupon' }}</button>
                    </span>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
