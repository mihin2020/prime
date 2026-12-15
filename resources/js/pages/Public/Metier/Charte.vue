<script setup lang="ts">
import PublicLayout from '@/layouts/PublicLayout.vue';
import { useForm } from '@inertiajs/vue3';

/** Consultation publique d'une charte de service et accusé de lecture (lien signé). */
const props = defineProps<{ title: string; organization_name: string | null; version: number; blocks: { title: string; body: string }[]; acknowledged_count: number; submit_url: string }>();
const form = useForm({ name: '', email: '', accept: false });
</script>

<template>
    <PublicLayout>
        <main class="wrap mx-auto max-w-3xl py-10">
            <p class="eyebrow">{{ organization_name }} · version {{ version }}</p>
            <h1 class="h2 mb-6">{{ title }}</h1>
            <ol class="m-0 flex list-decimal flex-col gap-4 pl-5"><li v-for="b in blocks" :key="b.title"><b>{{ b.title }}</b><br />{{ b.body }}</li></ol>
            <p class="muted mt-6 text-sm">{{ acknowledged_count }} personne(s) ont déjà adhéré à cette charte.</p>
            <form class="card mt-4 grid gap-3 p-5 md:grid-cols-2" @submit.prevent="form.post(props.submit_url)">
                <h2 class="h2 md:col-span-2">J’ai lu et j’adhère à cette charte</h2>
                <div class="field"><label for="n">Nom et prénom</label><input id="n" v-model="form.name" class="input" required /></div>
                <div class="field"><label for="e">E-mail</label><input id="e" v-model="form.email" type="email" class="input" required /><p v-if="form.errors.email" class="err-t">{{ form.errors.email }}</p></div>
                <label class="check md:col-span-2"><input v-model="form.accept" type="checkbox" /> Je confirme avoir lu la charte et m’engage à la respecter.</label>
                <p v-if="form.errors.accept" class="err-t md:col-span-2">Cochez la case pour confirmer.</p>
                <div><button class="btn btn-gold" :disabled="form.processing">Valider mon adhésion</button></div>
            </form>
        </main>
    </PublicLayout>
</template>
