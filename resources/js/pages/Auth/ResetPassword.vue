<script setup lang="ts">
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{ email: string; token: string }>();
const form = useForm({ token: props.token, email: props.email, password: '', password_confirmation: '' });
</script>

<template>
    <Head title="Nouveau mot de passe" />
    <AuthLayout title="Choisir un nouveau mot de passe">
        <form class="flex flex-col gap-4" @submit.prevent="form.post(route('password.update'), { onFinish: () => form.reset('password', 'password_confirmation') })">
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="input" :class="{ 'is-err': form.errors.email }" autocomplete="email" required />
                <span v-if="form.errors.email" class="err-t">{{ form.errors.email }}</span>
            </div>
            <div class="field">
                <label for="password">Nouveau mot de passe</label>
                <input id="password" v-model="form.password" type="password" class="input" :class="{ 'is-err': form.errors.password }" autocomplete="new-password" required />
                <span v-if="form.errors.password" class="err-t">{{ form.errors.password }}</span>
                <span v-else class="help">12 caractères minimum, avec des lettres et des chiffres.</span>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmer</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" required />
            </div>
            <button type="submit" class="btn btn-navy w-full" :disabled="form.processing">Enregistrer</button>
        </form>
    </AuthLayout>
</template>
