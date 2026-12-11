<script setup lang="ts">
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LogIn } from 'lucide-vue-next';
import { ref } from 'vue';

defineProps<{ status?: string | null }>();

const form = useForm({ email: '', password: '', remember: false });
const show = ref(false);

function submit() {
    form.post(route('login.store'), { onFinish: () => form.reset('password') });
}
</script>

<template>
    <Head title="Connexion" />
    <AuthLayout title="Connexion à votre espace" subtitle="Apprenants, formateurs, organisations et équipe PRIME RISE.">
        <p v-if="status" class="chip c-ok self-start">{{ status }}</p>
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
                <div class="relative">
                    <input id="password" v-model="form.password" :type="show ? 'text' : 'password'" class="input pr-12" :class="{ 'is-err': form.errors.password }" autocomplete="current-password" required />
                    <button type="button" class="absolute top-1/2 right-3 -translate-y-1/2 text-muted" :aria-label="show ? 'Masquer le mot de passe' : 'Afficher le mot de passe'" @click="show = !show">
                        <EyeOff v-if="show" class="size-5" aria-hidden="true" /><Eye v-else class="size-5" aria-hidden="true" />
                    </button>
                </div>
                <span v-if="form.errors.password" class="err-t">{{ form.errors.password }}</span>
            </div>
            <label class="check"><input v-model="form.remember" type="checkbox" /> Rester connecté sur cet appareil</label>
            <button type="submit" class="btn btn-navy w-full" :disabled="form.processing"><LogIn class="size-4" aria-hidden="true" /> {{ form.processing ? 'Connexion…' : 'Se connecter' }}</button>
        </form>
        <p class="text-center text-sm muted">Pas encore de compte ? <Link :href="route('register')" class="font-semibold">Créer un compte apprenant</Link></p>
    </AuthLayout>
</template>
