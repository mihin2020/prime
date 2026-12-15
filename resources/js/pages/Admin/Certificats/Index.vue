<script setup lang="ts">
import AdminTabs from '@/components/certificats/AdminTabs.vue';
import type { CertificateRow, Option } from '@/components/certificats/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import type { Paginated } from '@/types';
import { Link, router, useForm } from '@inertiajs/vue3';
import { Ban, Download, ExternalLink, Plus, RefreshCw, Search, X } from 'lucide-vue-next';
import { computed, reactive, ref } from 'vue';

interface AdminCertificate extends CertificateRow {
    email: string | null;
    subject_type: string;
    revocation_reason: string | null;
}

/** Registre des certificats (CRT-04 à CRT-06) : filtres, délivrance manuelle, regénération, révocation. */
const props = defineProps<{
    certificates: Paginated<AdminCertificate>;
    filters: { q?: string; statut?: string; nature?: string; origine?: string };
    kpis: { total: number; valid: number; revoked: number };
    kinds: Option[];
    statuses: Option[];
    templates: (Option & { kind: string })[];
    canManage: boolean;
}>();

const filters = reactive({ q: props.filters.q ?? '', statut: props.filters.statut ?? '', nature: props.filters.nature ?? '', origine: props.filters.origine ?? '' });
const origins: Option[] = [
    { value: 'course', label: 'Cours' },
    { value: 'cohort', label: 'Cohorte' },
    { value: 'manual', label: 'Délivrance manuelle' },
];

function applyFilters() {
    const query = Object.fromEntries(Object.entries(filters).filter(([, v]) => v !== ''));
    router.get(route('admin.certificates.index'), query, { preserveState: true, replace: true });
}

const issuing = ref(false);
const form = useForm({ email: '', title: '', kind: 'certificate', template: '', hours: '' as string | number, score: '' as string | number, instructor: '' });
const kindTemplates = computed(() => props.templates.filter((t) => t.kind === form.kind));

function issue() {
    form.post(route('admin.certificates.store'), {
        preserveScroll: true,
        onSuccess: () => {
            issuing.value = false;
            form.reset();
        },
    });
}

function regenerate(c: AdminCertificate) {
    router.post(route('admin.certificates.regenerate', c.ulid), {}, { preserveScroll: true });
}
</script>

<template>
    <AppLayout space="admin" title="Certificats" active="certs">
        <div class="flex flex-col gap-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <AdminTabs active="registry" />
                <button v-if="canManage" type="button" class="btn btn-navy btn-sm" @click="issuing = true"><Plus class="size-3.5" aria-hidden="true" /> Délivrer un certificat</button>
            </div>

            <div class="grid grid-cols-[repeat(auto-fit,minmax(200px,1fr))] gap-[18px]">
                <div class="kpi"><span class="text-[12px] muted">Délivrés</span><b>{{ kpis.total }}</b></div>
                <div class="kpi"><span class="text-[12px] muted">Valides</span><b>{{ kpis.valid }}</b></div>
                <div class="kpi"><span class="text-[12px] muted">Révoqués</span><b>{{ kpis.revoked }}</b></div>
            </div>

            <section class="card flex flex-col gap-4 p-[22px]" aria-labelledby="reg-title">
                <h2 id="reg-title" class="text-lg font-semibold">Registre</h2>
                <form class="flex flex-wrap items-end gap-2.5" role="search" @submit.prevent="applyFilters">
                    <div class="field min-w-[220px] flex-[2_1_220px]">
                        <label for="f-q">Recherche</label>
                        <input id="f-q" v-model="filters.q" class="input" placeholder="Numéro, titulaire, e-mail, intitulé" />
                    </div>
                    <div class="field flex-[1_1_140px]">
                        <label for="f-s">Statut</label>
                        <select id="f-s" v-model="filters.statut" class="select"><option value="">Tous</option><option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option></select>
                    </div>
                    <div class="field flex-[1_1_160px]">
                        <label for="f-n">Nature</label>
                        <select id="f-n" v-model="filters.nature" class="select"><option value="">Toutes</option><option v-for="k in kinds" :key="k.value" :value="k.value">{{ k.label }}</option></select>
                    </div>
                    <div class="field flex-[1_1_160px]">
                        <label for="f-o">Origine</label>
                        <select id="f-o" v-model="filters.origine" class="select"><option value="">Toutes</option><option v-for="o in origins" :key="o.value" :value="o.value">{{ o.label }}</option></select>
                    </div>
                    <button type="submit" class="btn btn-ghost btn-sm"><Search class="size-3.5" aria-hidden="true" /> Filtrer</button>
                </form>

                <p v-if="!certificates.data.length" class="m-0 py-6 text-center text-sm muted">Aucun certificat ne correspond à ces critères.</p>
                <div v-else class="overflow-x-auto">
                    <table class="tbl min-w-[900px]">
                        <thead>
                            <tr>
                                <th scope="col">Numéro</th>
                                <th scope="col">Titulaire</th>
                                <th scope="col">Intitulé</th>
                                <th scope="col">Délivré le</th>
                                <th scope="col">Statut</th>
                                <th scope="col" class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="c in certificates.data" :key="c.ulid">
                                <td><b>{{ c.number }}</b><br /><span class="text-[12px] muted">{{ c.code }}</span></td>
                                <td>{{ c.holder_name }}<br /><span class="text-[12px] muted">{{ c.email ?? 'Compte supprimé' }}</span></td>
                                <td>{{ c.title }}<br /><span class="text-[12px] muted">{{ c.kind_label }}</span></td>
                                <td>{{ formatDate(c.issued_at, { dateStyle: 'medium' }) }}</td>
                                <td>
                                    <span class="chip" :class="c.status_tone">{{ c.status_label }}</span>
                                    <span v-if="c.revocation_reason" class="mt-1 block text-[12px] muted">{{ c.revocation_reason }}</span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <a :href="c.verify_url" class="btn btn-ghost btn-sm" target="_blank" rel="noopener" :aria-label="`Page de vérification de ${c.number}`"><ExternalLink class="size-3.5" aria-hidden="true" /></a>
                                    <a :href="route('admin.certificates.download', c.ulid)" class="btn btn-ghost btn-sm" :aria-label="`Télécharger ${c.number}`"><Download class="size-3.5" aria-hidden="true" /></a>
                                    <button v-if="canManage" type="button" class="btn btn-ghost btn-sm" :aria-label="`Régénérer le PDF de ${c.number}`" @click="regenerate(c)"><RefreshCw class="size-3.5" aria-hidden="true" /></button>
                                    <Link v-if="canManage && c.status === 'valid'" :href="route('admin.certificates.revoke.create', c.ulid)" class="btn btn-ghost btn-sm text-err"><Ban class="size-3.5" aria-hidden="true" /> Révoquer</Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <nav v-if="certificates.last_page > 1" class="mt-4 flex flex-wrap gap-1.5" aria-label="Pagination">
                        <template v-for="l in certificates.links" :key="l.label">
                            <Link v-if="l.url" :href="l.url" class="btn btn-sm" :class="l.active ? 'btn-navy' : 'btn-ghost'" preserve-scroll>{{ l.label.replace('&laquo;', '«').replace('&raquo;', '»') }}</Link>
                        </template>
                    </nav>
                </div>
            </section>
        </div>

        <div v-if="issuing" class="fixed inset-0 z-50 flex items-center justify-center bg-navy-900/40 p-4" role="dialog" aria-modal="true" aria-labelledby="issue-title">
            <form class="modal flex w-full max-w-lg flex-col gap-4" novalidate @submit.prevent="issue">
                <div class="flex items-center justify-between">
                    <h2 id="issue-title" class="text-lg font-semibold">Délivrer un certificat</h2>
                    <button type="button" class="icon-btn" aria-label="Fermer" @click="issuing = false"><X class="size-4" aria-hidden="true" /></button>
                </div>
                <div class="field">
                    <label for="i-email">E-mail du titulaire (compte existant)</label>
                    <input id="i-email" v-model="form.email" type="email" class="input" :class="{ 'is-err': form.errors.email }" required />
                    <span v-if="form.errors.email" class="err-t">{{ form.errors.email }}</span>
                </div>
                <div class="field">
                    <label for="i-title">Intitulé de la formation</label>
                    <input id="i-title" v-model="form.title" class="input" :class="{ 'is-err': form.errors.title }" required />
                    <span v-if="form.errors.title" class="err-t">{{ form.errors.title }}</span>
                </div>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div class="field">
                        <label for="i-kind">Nature</label>
                        <select id="i-kind" v-model="form.kind" class="select" @change="form.template = ''"><option v-for="k in kinds" :key="k.value" :value="k.value">{{ k.label }}</option></select>
                    </div>
                    <div class="field">
                        <label for="i-tpl">Modèle</label>
                        <select id="i-tpl" v-model="form.template" class="select"><option value="">Modèle par défaut</option><option v-for="t in kindTemplates" :key="t.value" :value="t.value">{{ t.label }}</option></select>
                    </div>
                    <div class="field">
                        <label for="i-hours">Durée (heures)</label>
                        <input id="i-hours" v-model="form.hours" type="number" min="0" step="0.5" class="input" :class="{ 'is-err': form.errors.hours }" />
                        <span v-if="form.errors.hours" class="err-t">{{ form.errors.hours }}</span>
                    </div>
                    <div class="field">
                        <label for="i-score">Note finale (%)</label>
                        <input id="i-score" v-model="form.score" type="number" min="0" max="100" step="0.5" class="input" :class="{ 'is-err': form.errors.score }" />
                        <span v-if="form.errors.score" class="err-t">{{ form.errors.score }}</span>
                    </div>
                </div>
                <div class="field">
                    <label for="i-inst">Formatrice ou formateur</label>
                    <input id="i-inst" v-model="form.instructor" class="input" />
                </div>
                <p class="m-0 text-[12px] muted">Le PDF est généré immédiatement et l’apprenant reçoit l’e-mail de délivrance.</p>
                <div class="flex justify-end gap-2.5">
                    <button type="button" class="btn btn-ghost btn-sm" @click="issuing = false">Annuler</button>
                    <button type="submit" class="btn btn-navy btn-sm" :disabled="form.processing">Délivrer</button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
