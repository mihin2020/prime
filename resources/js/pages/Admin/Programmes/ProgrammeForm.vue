<script setup lang="ts">
import type { Option } from '@/components/programmes/types';
import { formatDay } from '@/components/programmes/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { ExternalLink, Plus, Save, Settings2, Trash2 } from 'lucide-vue-next';
import { computed } from 'vue';

/** Formulaire d'un programme certifiant (COH-01). */
interface WeekRow {
    week: string | null;
    sessions: string | null;
    theme: string;
}
interface ProgrammeData {
    ulid: string;
    title: string;
    slug: string;
    badge: string | null;
    color: string | null;
    subtitle: string | null;
    sectors: string[];
    outcomes: string[];
    weekly_content: WeekRow[];
    compliance: string | null;
    tools: string[];
    prerequisites: string | null;
    visual_url: string | null;
    price: number | null;
    status: string;
    is_featured: boolean;
    position: number;
    instructors: string[];
    public_url: string;
    cohorts: { ulid: string; name: string; starts_on: string; ends_on: string; slots_short: string; seats_taken: number; status_label: string; status_tone: string }[];
}

const props = defineProps<{ programme: ProgrammeData | null; instructorOptions: Option[]; statuses: Option[] }>();
const p = props.programme;
const lines = (a: string[] | undefined) => (a ?? []).join('\n');
const split = (s: string) => s.split('\n').map((l) => l.trim()).filter(Boolean);

const form = useForm({
    title: p?.title ?? '',
    slug: p?.slug ?? '',
    badge: p?.badge ?? '',
    color: p?.color ?? '#0A325D',
    subtitle: p?.subtitle ?? '',
    sectors: lines(p?.sectors),
    outcomes: lines(p?.outcomes),
    weekly_content: (p?.weekly_content ?? []).map((w) => ({ week: w.week ?? '', sessions: w.sessions ?? '', theme: w.theme })) as WeekRow[],
    compliance: p?.compliance ?? '',
    tools: lines(p?.tools),
    prerequisites: p?.prerequisites ?? '',
    visual: null as File | null,
    price: p?.price ?? (null as number | null),
    status: p?.status ?? 'draft',
    is_featured: p?.is_featured ?? false,
    position: p?.position ?? 0,
    instructors: [...(p?.instructors ?? [])],
});

const title = computed(() => (p ? `Modifier · ${p.title}` : 'Nouveau programme certifiant'));

function addWeek() {
    form.weekly_content.push({ week: String(form.weekly_content.length + 1), sessions: '', theme: '' });
}

function submit() {
    form.transform((d) => ({
        ...d,
        sectors: split(d.sectors),
        outcomes: split(d.outcomes),
        tools: split(d.tools),
        price: d.price === null || (d.price as unknown) === '' ? null : d.price,
        ...(p ? { _method: 'put' } : {}),
    })).post(p ? route('admin.programmes.update', p.ulid) : route('admin.programmes.store'), { preserveScroll: true, forceFormData: true });
}

function onFile(e: Event) {
    form.visual = (e.target as HTMLInputElement).files?.[0] ?? null;
}
const err = (k: string) => (form.errors as Record<string, string>)[k];
</script>

<template>
    <AppLayout space="admin" :title="title" active="programmes">
        <template #actions>
            <a v-if="p" :href="p.public_url" target="_blank" rel="noopener" class="btn btn-ghost btn-sm hidden sm:inline-flex"><ExternalLink class="size-3.5" aria-hidden="true" /> Voir la page</a>
        </template>
        <div class="flex flex-wrap items-start gap-6">
            <form class="card flex min-w-0 flex-[2_1_620px] flex-col gap-5 p-6" novalidate @submit.prevent="submit">
                <b class="text-sm text-navy">1. Présentation</b>
                <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                    <div class="field md:col-span-2">
                        <label for="p-title">Titre *</label>
                        <input id="p-title" v-model="form.title" class="input" :class="{ 'is-err': err('title') }" required />
                        <span v-if="err('title')" class="err-t">{{ err('title') }}</span>
                    </div>
                    <div class="field">
                        <label for="p-slug">Adresse de la page</label>
                        <input id="p-slug" v-model="form.slug" class="input" placeholder="générée depuis le titre" aria-describedby="p-slug-h" />
                        <span id="p-slug-h" class="help">/certificats/{{ form.slug || '…' }}</span>
                        <span v-if="err('slug')" class="err-t">{{ err('slug') }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3.5">
                        <div class="field"><label for="p-badge">Étiquette courte</label><input id="p-badge" v-model="form.badge" class="input" placeholder="PCMS" maxlength="40" /></div>
                        <div class="field"><label for="p-color">Couleur de la carte</label><input id="p-color" v-model="form.color" type="color" class="input p-1" /><span v-if="err('color')" class="err-t">{{ err('color') }}</span></div>
                    </div>
                    <div class="field md:col-span-2"><label for="p-sub">Sous-titre</label><textarea id="p-sub" v-model="form.subtitle" class="textarea min-h-20" maxlength="500" /></div>
                    <div class="field"><label for="p-sectors">Secteurs (un par ligne)</label><textarea id="p-sectors" v-model="form.sectors" class="textarea min-h-24" /></div>
                    <div class="field"><label for="p-compliance">Conformité réglementaire affichée</label><input id="p-compliance" v-model="form.compliance" class="input" placeholder="Conforme au règlement n°07/2009/CM/UEMOA" /></div>
                </div>

                <b class="text-sm text-navy">2. Contenu pédagogique</b>
                <div class="field"><label for="p-outcomes">Résultats attendus (un par ligne)</label><textarea id="p-outcomes" v-model="form.outcomes" class="textarea" /><span v-if="err('outcomes.0')" class="err-t">{{ err('outcomes.0') }}</span></div>
                <div class="flex flex-col gap-2.5">
                    <span class="lbl">Contenu par semaine</span>
                    <div v-for="(w, i) in form.weekly_content" :key="i" class="soft flex flex-wrap items-center gap-2.5 px-3.5 py-3">
                        <input v-model="w.week" class="input w-24" :aria-label="`Semaine, ligne ${i + 1}`" placeholder="Semaine" />
                        <input v-model="w.sessions" class="input w-48" :aria-label="`Séances, ligne ${i + 1}`" placeholder="Lun. 22 et mer. 24 mars" />
                        <input v-model="w.theme" class="input min-w-[200px] flex-1" :aria-label="`Thème, ligne ${i + 1}`" placeholder="Thème" />
                        <button type="button" class="icon-btn size-9" :aria-label="`Supprimer la ligne ${i + 1}`" @click="form.weekly_content.splice(i, 1)"><Trash2 class="size-4" aria-hidden="true" /></button>
                    </div>
                    <button type="button" class="btn btn-ghost btn-sm self-start" @click="addWeek"><Plus class="size-3.5" aria-hidden="true" /> Ajouter une semaine</button>
                </div>
                <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                    <div class="field"><label for="p-tools">Outils fournis (un par ligne)</label><textarea id="p-tools" v-model="form.tools" class="textarea" /></div>
                    <div class="field"><label for="p-pre">Prérequis</label><textarea id="p-pre" v-model="form.prerequisites" class="textarea" /></div>
                </div>

                <b class="text-sm text-navy">3. Formatrice(s), visuel et tarif</b>
                <fieldset class="flex flex-col gap-2">
                    <legend class="lbl mb-1.5">Formatrice(s) ou formateur(s)</legend>
                    <p v-if="!instructorOptions.length" class="help">Aucun compte avec le rôle formateur.</p>
                    <label v-for="o in instructorOptions" :key="o.value" class="check"><input v-model="form.instructors" type="checkbox" :value="o.value" /> {{ o.label }}</label>
                </fieldset>
                <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                    <div class="field">
                        <label for="p-visual">Visuel (image, 4 Mo max.)</label>
                        <input id="p-visual" type="file" accept="image/*" class="input py-2" @change="onFile" />
                        <img v-if="p?.visual_url" :src="p.visual_url" alt="Visuel actuel" class="mt-1 h-20 w-32 rounded-lg object-cover" />
                        <span v-if="err('visual')" class="err-t">{{ err('visual') }}</span>
                    </div>
                    <div class="field">
                        <label for="p-price">Tarif par défaut (FCFA)</label>
                        <input id="p-price" v-model.number="form.price" type="number" min="0" step="500" class="input" placeholder="Vide = tarif communiqué prochainement" />
                        <span class="help">Chaque cohorte peut avoir son propre tarif.</span>
                        <span v-if="err('price')" class="err-t">{{ err('price') }}</span>
                    </div>
                </div>

                <b class="text-sm text-navy">4. Publication</b>
                <div class="grid grid-cols-1 gap-3.5 md:grid-cols-3">
                    <div class="field"><label for="p-status">Statut</label><select id="p-status" v-model="form.status" class="select"><option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option></select></div>
                    <div class="field"><label for="p-pos">Ordre d’affichage</label><input id="p-pos" v-model.number="form.position" type="number" min="0" class="input" /></div>
                    <label class="check self-end pb-3"><input v-model="form.is_featured" type="checkbox" /> Mettre en avant sur l’accueil</label>
                </div>

                <div class="flex justify-end gap-2.5 border-t border-line pt-4">
                    <Link :href="route('admin.programmes.index')" class="btn btn-ghost">Annuler</Link>
                    <button type="submit" class="btn btn-navy" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer le programme</button>
                </div>
            </form>

            <aside v-if="p" class="flex flex-[1_1_320px] flex-col gap-4">
                <div class="card flex flex-col gap-3 p-5">
                    <div class="flex items-center justify-between gap-2">
                        <b>Cohortes</b>
                        <Link :href="route('admin.programmes.cohorts.create', p.ulid)" class="btn btn-gold btn-sm"><Plus class="size-3.5" aria-hidden="true" /> Nouvelle</Link>
                    </div>
                    <p v-if="!p.cohorts.length" class="text-sm muted">Aucune cohorte pour ce programme.</p>
                    <Link v-for="c in p.cohorts" :key="c.ulid" :href="route('admin.programmes.cohorts.show', c.ulid)" class="soft flex flex-col gap-1 p-3.5 text-sm text-ink no-underline">
                        <span class="flex items-center justify-between gap-2"><b>{{ c.name }}</b><span class="chip" :class="c.status_tone">{{ c.status_label }}</span></span>
                        <span class="muted">{{ formatDay(c.starts_on, { day: 'numeric', month: 'short' }) }} – {{ formatDay(c.ends_on, { day: 'numeric', month: 'short', year: 'numeric' }) }} · {{ c.slots_short }}</span>
                        <span class="flex items-center gap-1 text-xs muted"><Settings2 class="size-3" aria-hidden="true" /> {{ c.seats_taken }} inscrit(s)</span>
                    </Link>
                </div>
            </aside>
        </div>
    </AppLayout>
</template>
