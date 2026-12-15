<script setup lang="ts">
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

/** Première connexion d'un compte créé par l'équipe : le mot de passe reçu par e-mail est remplacé. */
const form = useForm({ password: '', password_confirmation: '' });
</script>

<template>
    <Head title="Choisir votre mot de passe" />
    <AuthLayout title="Choisissez votre mot de passe" subtitle="Le mot de passe reçu par e-mail est provisoire. Remplacez-le pour accéder à votre espace.">
        <form class="flex flex-col gap-5" @submit.prevent="form.post(route('password.first.store'), { onFinish: () => form.reset() })">
            <div class="field">
                <label for="password">Nouveau mot de passe</label>
                <PasswordInput id="password" v-model="form.password" rules autocomplete="new-password" :invalid="!!form.errors.password" />
                <span v-if="form.errors.password" class="err-t">{{ form.errors.password }}</span>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmer le mot de passe</label>
                <PasswordInput id="password_confirmation" v-model="form.password_confirmation" autocomplete="new-password" />
            </div>
            <button type="submit" class="btn btn-navy w-full" :disabled="form.processing">Enregistrer et continuer</button>
            <button type="button" class="btn btn-ghost w-full" @click="router.post(route('logout'))">Se déconnecter</button>
        </form>
    </AuthLayout>
</template>
