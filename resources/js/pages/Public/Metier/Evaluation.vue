<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { useForm } from '@inertiajs/vue3';

/** Réponse anonyme à un diagnostic 360° (lien signé). Notes de 1 à 5 par critère. */
const props = defineProps<{
    title: string; client_name: string | null; kind: string; already: boolean; submit_url: string;
    dimensions: { key: string; label: string; criteria: { key: string; label: string }[] }[]; open_questions: string[];
}>();
const scores: Record<string, number | null> = {};
props.dimensions.forEach((d) => d.criteria.forEach((c) => (scores[c.key] = null)));
const form = useForm({ scores, answers: props.open_questions.map(() => '') });
const labels = ['Très insuffisant', 'Insuffisant', 'Correct', 'Bon', 'Excellent'];
</script>

<template>
    <PublicLayout>
        <main class="wrap mx-auto max-w-3xl py-10">
            <h1 class="h2">{{ title }}</h1>
            <p class="muted mb-6">{{ client_name }} — évaluation {{ kind === 'internal' ? 'interne' : 'externe' }}. Vos réponses sont anonymes.</p>
            <p v-if="already" class="card p-5" role="status">Merci : votre évaluation a bien été enregistrée. Ce lien ne peut servir qu’une fois.</p>
            <form v-else class="flex flex-col gap-6" @submit.prevent="form.post(submit_url)">
                <fieldset v-for="d in dimensions" :key="d.key" class="card flex flex-col gap-4 p-5"><legend class="font-bold">{{ d.label }}</legend>
                    <div v-for="c in d.criteria" :key="c.key" role="radiogroup" :aria-labelledby="`l-${c.key}`"><p :id="`l-${c.key}`" class="mb-1 text-sm">{{ c.label }}</p>
                        <div class="flex flex-wrap gap-2"><label v-for="n in 5" :key="n" class="check text-xs"><input v-model="form.scores[c.key]" type="radio" :name="c.key" :value="n" required /> {{ n }} — {{ labels[n - 1] }}</label></div>
                        <p v-if="(form.errors as any)['scores.' + c.key]" class="err-t">Notez ce critère.</p></div>
                </fieldset>
                <div v-for="(q, i) in open_questions" :key="i" class="field"><label :for="`q-${i}`">{{ q }}</label><textarea :id="`q-${i}`" v-model="form.answers[i]" class="textarea" rows="2" /></div>
                <div><button class="btn btn-gold" :disabled="form.processing">Envoyer mon évaluation</button></div>
            </form>
        </main>
    </PublicLayout>
</template>
