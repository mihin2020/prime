<script setup lang="ts">
import { postAi } from '@/components/ia/aiFetch';
import AppLayout from '@/layouts/AppLayout.vue';
import { Compass, MessageCircleQuestion } from 'lucide-vue-next';
import { ref } from 'vue';

/** Assistant de l'apprenant : questions sur un cours auquel il est inscrit, parcours conseillé. Réponses affichées en texte échappé. */
const props = defineProps<{
    enabled: boolean;
    qa: boolean;
    path: boolean;
    courses: { ulid: string; title: string }[];
    remaining: number;
}>();

const course = ref(props.courses[0]?.ulid ?? '');
const question = ref('');
const asking = ref(false);
const answer = ref<{ text: string; course: string } | null>(null);
const pathText = ref<string | null>(null);
const pathLoading = ref(false);
const error = ref<string | null>(null);
const remaining = ref(props.remaining);

async function ask() {
    asking.value = true;
    error.value = null;
    answer.value = null;
    const r = await postAi<{ answer: string; course: string; remaining: number }>(route('apprenant.ai.ask'), { course: course.value, question: question.value });
    asking.value = false;
    if (r.ok && r.data) {
        answer.value = { text: r.data.answer, course: r.data.course };
        remaining.value = r.data.remaining;
    } else {
        error.value = r.message;
    }
}

async function suggest() {
    pathLoading.value = true;
    error.value = null;
    const r = await postAi<{ text: string; remaining: number }>(route('apprenant.ai.path'));
    pathLoading.value = false;
    if (r.ok && r.data) {
        pathText.value = r.data.text;
        remaining.value = r.data.remaining;
    } else {
        error.value = r.message;
    }
}
</script>

<template>
    <AppLayout space="apprenant" title="Assistant IA" active="ai">
        <div class="mx-auto flex max-w-3xl flex-col gap-5">
            <p v-if="!enabled" class="card goldsoft p-4" role="status">L’assistant IA est désactivé pour le moment.</p>
            <template v-else>
                <p class="text-xs muted">Les réponses de l’IA peuvent contenir des erreurs : vérifiez-les dans vos leçons. {{ remaining }} requête(s) restante(s) aujourd’hui.</p>
                <p v-if="error" class="err-t" role="alert">{{ error }}</p>

                <form v-if="qa" class="card flex flex-col gap-4 p-5" @submit.prevent="ask">
                    <h2 class="h2 !m-0 flex items-center gap-2 text-lg"><MessageCircleQuestion class="size-5 text-gold-700" aria-hidden="true" /> Poser une question sur un cours</h2>
                    <p v-if="!courses.length" class="muted">Inscrivez-vous à un cours en ligne pour poser des questions sur son contenu.</p>
                    <template v-else>
                        <div class="field">
                            <label for="course">Cours</label>
                            <select id="course" v-model="course" class="select"><option v-for="c in courses" :key="c.ulid" :value="c.ulid">{{ c.title }}</option></select>
                        </div>
                        <div class="field">
                            <label for="question">Votre question</label>
                            <textarea id="question" v-model="question" class="textarea" rows="3" maxlength="1000" required></textarea>
                            <p class="help">L’assistant répond uniquement à partir du contenu de ce cours.</p>
                        </div>
                        <div><button type="submit" class="btn btn-navy btn-sm" :disabled="asking">{{ asking ? 'Réflexion…' : 'Poser la question' }}</button></div>
                    </template>
                    <div v-if="answer" class="soft rounded-lg p-4" aria-live="polite">
                        <p class="eyebrow">Réponse · {{ answer.course }}</p>
                        <p class="mt-1 whitespace-pre-wrap text-sm leading-relaxed">{{ answer.text }}</p>
                    </div>
                </form>

                <section v-if="path" class="card flex flex-col gap-3 p-5">
                    <h2 class="h2 !m-0 flex items-center gap-2 text-lg"><Compass class="size-5 text-gold-700" aria-hidden="true" /> Mon parcours conseillé</h2>
                    <p class="help">Suggestion établie à partir des titres de vos cours terminés et du catalogue. Aucune donnée personnelle n’est transmise.</p>
                    <div><button type="button" class="btn btn-gold btn-sm" :disabled="pathLoading" @click="suggest">{{ pathLoading ? 'Recherche…' : 'Proposer un parcours' }}</button></div>
                    <div v-if="pathText" class="soft rounded-lg p-4" aria-live="polite"><p class="whitespace-pre-wrap text-sm leading-relaxed">{{ pathText }}</p></div>
                </section>
            </template>
        </div>
    </AppLayout>
</template>
