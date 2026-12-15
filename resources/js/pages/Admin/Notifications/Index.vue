<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { useForm } from '@inertiajs/vue3';
import { Eye, Save } from 'lucide-vue-next';
import { ref } from 'vue';

/** Modèles d'e-mails éditables et journal des envois (CDC §12.2, maquette AdminModelesEmail). */
interface Tpl {
    id: number;
    key: string;
    name: string;
    subject: string;
    body: string;
    active: boolean;
    variables: string[];
}
interface Log {
    id: number;
    to: string;
    template_key: string | null;
    subject: string;
    status: string;
    created_at: string;
}
const props = defineProps<{ templates: Tpl[]; variables: Record<string, string>; logs: Log[] }>();

/** Affiche une variable de modèle sous la forme {{nom}} (écrit hors gabarit pour éviter l'interpolation Vue). */
const varLabel = (v: string) => `${'{'.repeat(2)}${v}${'}'.repeat(2)}`;

const tab = ref<'templates' | 'logs'>('templates');
const current = ref(props.templates[0]?.id ?? 0);
const tpl = () => props.templates.find((t) => t.id === current.value);
const form = useForm({ subject: tpl()?.subject ?? '', body: tpl()?.body ?? '', active: tpl()?.active ?? true });
const preview = ref<{ subject: string; body: string } | null>(null);

function select(id: number) {
    current.value = id;
    const t = tpl();
    if (t) form.defaults({ subject: t.subject, body: t.body, active: t.active }).reset();
    preview.value = null;
}
const save = () => form.put(route('admin.notifications.templates.update', current.value), { preserveScroll: true });
async function showPreview() {
    const token = decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
    const res = await fetch(route('admin.notifications.templates.preview', current.value), {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': token },
        credentials: 'same-origin',
        body: JSON.stringify({ subject: form.subject, body: form.body }),
    });
    if (res.ok) preview.value = await res.json();
}
</script>

<template>
    <AppLayout space="admin" title="Notifications et e-mails" active="notifications">
        <nav class="tabs mb-5" aria-label="Sections">
            <button type="button" :class="{ on: tab === 'templates' }" @click="tab = 'templates'">Modèles d’e-mails</button>
            <button type="button" :class="{ on: tab === 'logs' }" @click="tab = 'logs'">Journal des envois</button>
        </nav>

        <div v-if="tab === 'templates'" class="grid gap-6 lg:grid-cols-[260px_1fr]">
            <ul class="flex flex-col gap-1" aria-label="Modèles">
                <li v-for="t in templates" :key="t.id">
                    <button type="button" class="side-link w-full text-left" :class="{ on: current === t.id }" style="color: inherit" @click="select(t.id)">
                        {{ t.name }} <span v-if="!t.active" class="chip c-mute">Inactif</span>
                    </button>
                </li>
            </ul>
            <form class="card flex flex-col gap-4 p-5" @submit.prevent="save">
                <div class="field">
                    <label for="t-subject">Objet</label>
                    <input id="t-subject" v-model="form.subject" class="input" required maxlength="200" />
                    <p v-if="form.errors.subject" class="err-t">{{ form.errors.subject }}</p>
                </div>
                <div class="field">
                    <label for="t-body">Corps du message</label>
                    <textarea id="t-body" v-model="form.body" class="textarea" rows="10" required />
                    <p class="help">Variables disponibles : <code v-for="v in tpl()?.variables" :key="v" class="mr-1">{{ varLabel(v) }}</code>. Le lien de visioconférence n’est jamais inclus dans les e-mails.</p>
                </div>
                <label class="check"><input v-model="form.active" type="checkbox" /> Modèle actif (envoyé)</label>
                <div class="flex gap-2">
                    <button type="submit" class="btn btn-navy" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer</button>
                    <button type="button" class="btn btn-ghost" @click="showPreview"><Eye class="size-4" aria-hidden="true" /> Aperçu</button>
                </div>
                <div v-if="preview" class="soft rounded-xl p-4" aria-live="polite">
                    <p class="text-sm font-semibold">{{ preview.subject }}</p>
                    <p class="mt-2 whitespace-pre-line text-sm">{{ preview.body }}</p>
                </div>
            </form>
        </div>

        <div v-else class="card overflow-x-auto">
            <table class="tbl">
                <thead><tr><th>Date</th><th>Destinataire</th><th>Modèle</th><th>Objet</th><th>Statut</th></tr></thead>
                <tbody>
                    <tr v-for="l in logs" :key="l.id">
                        <td>{{ formatDate(l.created_at, { dateStyle: 'short', timeStyle: 'short' }) }}</td><td>{{ l.to }}</td><td>{{ l.template_key }}</td><td>{{ l.subject }}</td><td><span class="chip c-info">{{ l.status }}</span></td>
                    </tr>
                    <tr v-if="!logs.length"><td colspan="5" class="muted">Aucun envoi enregistré.</td></tr>
                </tbody>
            </table>
        </div>
    </AppLayout>
</template>
