<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { useForm } from '@inertiajs/vue3';

/** Collecte publique d'une enquête (lien signé à usage unique). */
const props = defineProps<{
    title: string; description: string | null; anonymous: boolean; state: 'open' | 'used' | 'closed'; submit_url: string;
    questions: { key: string; type: 'rating' | 'choice' | 'text'; label: string; required?: boolean; options?: string[] }[];
}>();
const answers: Record<string, string | number | null> = {};
props.questions.forEach((q) => (answers[q.key] = null));
const form = useForm({ respondent: '', answers });
</script>

<template>
    <PublicLayout>
        <main class="wrap mx-auto max-w-2xl py-10">
            <h1 class="h2">{{ title }}</h1>
            <p v-if="description" class="muted mb-4">{{ description }}</p>
            <p v-if="state === 'used'" class="card p-5" role="status">Merci, votre réponse a déjà été enregistrée. Ce lien ne peut servir qu’une fois.</p>
            <p v-else-if="state === 'closed'" class="card p-5" role="status">Cette enquête n’est pas ouverte pour le moment.</p>
            <form v-else class="flex flex-col gap-5" @submit.prevent="form.post(submit_url)">
                <p class="help">{{ anonymous ? 'Cette enquête est anonyme.' : 'Cette enquête est nominative.' }}</p>
                <div v-if="!anonymous" class="field"><label for="r">Votre nom</label><input id="r" v-model="form.respondent" class="input" /></div>
                <fieldset v-for="q in questions" :key="q.key" class="card flex flex-col gap-2 p-4"><legend class="font-bold">{{ q.label }}<span v-if="q.required" aria-hidden="true"> *</span></legend>
                    <div v-if="q.type === 'rating'" class="flex flex-wrap gap-3"><label v-for="n in 5" :key="n" class="check"><input v-model="form.answers[q.key]" type="radio" :name="q.key" :value="n" :required="q.required" /> {{ n }}</label></div>
                    <div v-else-if="q.type === 'choice'" class="flex flex-col gap-1"><label v-for="o in q.options" :key="o" class="check"><input v-model="form.answers[q.key]" type="radio" :name="q.key" :value="o" :required="q.required" /> {{ o }}</label></div>
                    <textarea v-else v-model="form.answers[q.key] as string" class="textarea" rows="3" :aria-label="q.label" :required="q.required" />
                    <p v-if="(form.errors as any)['answers.' + q.key]" class="err-t">{{ (form.errors as any)['answers.' + q.key] }}</p></fieldset>
                <div><button class="btn btn-gold" :disabled="form.processing">Envoyer</button></div>
            </form>
        </main>
    </PublicLayout>
</template>
