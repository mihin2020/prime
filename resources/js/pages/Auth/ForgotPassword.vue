<script setup lang="ts">
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps<{ status?: string | null }>();
const form = useForm({ email: '' });
</script>

<template>
    <Head title="Mot de passe oublié" />
    <AuthLayout title="Mot de passe oublié" subtitle="Indiquez votre adresse e-mail : si un compte existe, vous recevrez un lien valable 60 minutes.">
        <p v-if="status" class="chip c-ok self-start">{{ status }}</p>
        <form class="flex flex-col gap-4" @submit.prevent="form.post(route('password.email'))">
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="input" :class="{ 'is-err': form.errors.email }" autocomplete="email" required autofocus />
                <span v-if="form.errors.email" class="err-t">{{ form.errors.email }}</span>
            </div>
            <button type="submit" class="btn btn-navy w-full" :disabled="form.processing">Envoyer le lien</button>
        </form>
        <Link :href="route('login')" class="text-center text-sm">Retour à la connexion</Link>
    </AuthLayout>
</template>
