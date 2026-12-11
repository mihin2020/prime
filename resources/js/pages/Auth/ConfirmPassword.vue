<script setup lang="ts">
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({ password: '' });
</script>

<template>
    <Head title="Confirmer le mot de passe" />
    <AuthLayout title="Confirmez votre mot de passe" subtitle="Cette action sensible demande une nouvelle saisie de votre mot de passe.">
        <form class="flex flex-col gap-4" @submit.prevent="form.post(route('password.confirm.store'), { onFinish: () => form.reset() })">
            <div class="field">
                <label for="password">Mot de passe</label>
                <input id="password" v-model="form.password" type="password" class="input" :class="{ 'is-err': form.errors.password }" autocomplete="current-password" required autofocus />
                <span v-if="form.errors.password" class="err-t">{{ form.errors.password }}</span>
            </div>
            <button type="submit" class="btn btn-navy w-full" :disabled="form.processing">Confirmer</button>
        </form>
    </AuthLayout>
</template>
