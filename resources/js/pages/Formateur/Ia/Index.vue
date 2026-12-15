<script setup lang="ts">
import AiDraft from '@/components/ia/AiDraft.vue';
import { postAi } from '@/components/ia/aiFetch';
import AppLayout from '@/layouts/AppLayout.vue';
import { Sparkles } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Atelier IA du formateur : le résultat est un brouillon, jamais enregistré ni publié automatiquement (CDC §15.4). */
const props = defineProps<{
    enabled: boolean;
    features: { key: string; label: string }[];
    provider: string;
    remaining: number;
    maxInput: number;
}>();

const feature = ref(props.features[0]?.key ?? '');
const subject = ref('');
const audience = ref('');
const text = ref('');
const loading = ref(false);
const error = ref<string | null>(null);
const draft = ref<{ text: string; label: string } | null>(null);
const remaining = ref(props.remaining);

const needsSubject = computed(() => ['plan', 'lesson'].includes(feature.value));
const needsText = computed(() => ['quiz', 'summary', 'rephrase'].includes(feature.value));
const hints: Record<string, string> = {
    plan: 'Indiquez le titre du cours et le public visé : l’IA propose chapitres et leçons.',
    lesson: 'Indiquez le sujet de la leçon : l’IA rédige un texte structuré.',
    quiz: 'Collez le texte de la leçon : l’IA propose 5 questions à choix, avec la bonne réponse.',
    summary: 'Collez le texte de la leçon : l’IA en fait un résumé.',
    rephrase: 'Collez le passage à reformuler plus clairement.',
};

async function generate() {
    loading.value = true;
    error.value = null;
    draft.value = null;
    const r = await postAi<{ text: string; label: string; remaining: number }>(route('formateur.ai.generate'), {
        feature: feature.value,
        subject: needsSubject.value ? subject.value : null,
        audience: feature.value === 'plan' ? audience.value : null,
        text: needsText.value ? text.value : null,
    });
    loading.value = false;
    if (r.ok && r.data) {
        draft.value = { text: r.data.text, label: r.data.label };
        remaining.value = r.data.remaining;
    } else {
        error.value = r.message;
    }
}
</script>

<template>
    <AppLayout space="formateur" title="Atelier IA" active="ai">
        <div class="mx-auto flex max-w-4xl flex-col gap-5">
            <p v-if="!enabled" class="card goldsoft p-4" role="status">L’assistant IA est désactivé par l’administrateur.</p>
            <p v-else-if="!features.length" class="card goldsoft p-4" role="status">Aucune fonctionnalité d’assistance n’est activée pour le moment.</p>

            <form v-else class="card flex flex-col gap-4 p-5" @submit.prevent="generate">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="h2 !m-0 flex items-center gap-2 text-lg"><Sparkles class="size-5 text-gold-700" aria-hidden="true" /> Générer un brouillon</h2>
                    <span class="text-xs muted">Pilote : {{ provider }} · {{ remaining }} requête(s) restante(s) aujourd’hui</span>
                </div>
                <div class="field">
                    <label for="feature">Fonctionnalité</label>
                    <select id="feature" v-model="feature" class="select"><option v-for="f in features" :key="f.key" :value="f.key">{{ f.label }}</option></select>
                    <p class="help">{{ hints[feature] }}</p>
                </div>
                <div v-if="needsSubject" class="field">
                    <label for="subject">{{ feature === 'plan' ? 'Titre du cours' : 'Sujet de la leçon' }}</label>
                    <input id="subject" v-model="subject" class="input" maxlength="200" required />
                </div>
                <div v-if="feature === 'plan'" class="field">
                    <label for="audience">Public visé</label>
                    <input id="audience" v-model="audience" class="input" maxlength="200" placeholder="Gestionnaires de mutuelles de santé" />
                </div>
                <div v-if="needsText" class="field">
                    <label for="text">Texte de la leçon</label>
                    <textarea id="text" v-model="text" class="textarea" rows="9" required></textarea>
                    <p class="help">{{ text.length }} / {{ maxInput }} caractères. N’y mettez aucune donnée personnelle : les adresses e-mail et numéros sont retirés avant envoi.</p>
                </div>
                <p v-if="error" class="err-t" role="alert">{{ error }}</p>
                <div><button type="submit" class="btn btn-gold btn-sm" :disabled="loading">{{ loading ? 'Génération en cours…' : 'Générer le brouillon' }}</button></div>
            </form>

            <AiDraft v-if="draft" :text="draft.text" :label="draft.label" />
        </div>
    </AppLayout>
</template>
