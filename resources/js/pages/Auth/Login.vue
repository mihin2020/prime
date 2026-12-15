<script setup lang="ts">
import GoogleButton from '@/components/ui/GoogleButton.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { LogIn } from 'lucide-vue-next';

defineProps<{ status?: string | null; google?: boolean }>();

const form = useForm({ email: '', password: '', remember: false });

function submit() {
    form.post(route('login.store'), { onFinish: () => form.reset('password') });
}
</script>

<template>
    <Head title="Connexion" />
    <AuthLayout title="Connexion à votre espace" subtitle="Apprenants, formateurs, organisations et équipe PRIME RISE.">
        <p v-if="status" class="chip c-ok self-start">{{ status }}</p>
        <div v-if="google" class="flex flex-col gap-3">
            <GoogleButton from="connexion" />
            <p class="m-0 text-center text-[12px] muted">Réservé aux apprenants. Les autres comptes utilisent leur mot de passe.</p>
            <div class="flex items-center gap-3 text-[12px] muted" aria-hidden="true"><span class="h-px flex-1 bg-line"></span>ou<span class="h-px flex-1 bg-line"></span></div>
        </div>
        <form class="flex flex-col gap-4" novalidate @submit.prevent="submit">
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="input" :class="{ 'is-err': form.errors.email }" autocomplete="username" required autofocus :aria-invalid="!!form.errors.email" aria-describedby="email-err" />
                <span v-if="form.errors.email" id="email-err" class="err-t">{{ form.errors.email }}</span>
            </div>
            <div class="field">
                <div class="flex items-center justify-between">
                    <label for="password">Mot de passe</label>
                    <Link :href="route('password.request')" class="text-[12px]">Mot de passe oublié ?</Link>
                </div>
                <PasswordInput id="password" v-model="form.password" :invalid="!!form.errors.password" />
                <span v-if="form.errors.password" class="err-t">{{ form.errors.password }}</span>
            </div>
            <label class="check"><input v-model="form.remember" type="checkbox" /> Rester connecté sur cet appareil</label>
            <button type="submit" class="btn btn-navy w-full" :disabled="form.processing"><LogIn class="size-4" aria-hidden="true" /> {{ form.processing ? 'Connexion…' : 'Se connecter' }}</button>
        </form>
        <p class="text-center text-sm muted">Pas encore de compte ? <Link :href="route('register')" class="font-semibold">Créer un compte apprenant</Link></p>
    </AuthLayout>
</template>
