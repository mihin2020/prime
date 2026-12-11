<script setup lang="ts">
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const recovery = ref(false);
const form = useForm({ code: '', recovery_code: '' });
</script>

<template>
    <Head title="Double authentification" />
    <AuthLayout title="Double authentification" :subtitle="recovery ? 'Saisissez l’un de vos codes de secours.' : 'Saisissez le code à 6 chiffres de votre application d’authentification.'">
        <form class="flex flex-col gap-4" @submit.prevent="form.post(route('two-factor.login.store'))">
            <div v-if="!recovery" class="field">
                <label for="code">Code</label>
                <input id="code" v-model="form.code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="input text-center text-xl tracking-[.5em]" :class="{ 'is-err': form.errors.code }" autofocus />
                <span v-if="form.errors.code" class="err-t">{{ form.errors.code }}</span>
            </div>
            <div v-else class="field">
                <label for="recovery_code">Code de secours</label>
                <input id="recovery_code" v-model="form.recovery_code" class="input" autocomplete="one-time-code" />
                <span v-if="form.errors.recovery_code" class="err-t">{{ form.errors.recovery_code }}</span>
            </div>
            <button type="submit" class="btn btn-navy w-full" :disabled="form.processing">Valider</button>
            <button type="button" class="text-sm text-navy underline" @click="recovery = !recovery">{{ recovery ? 'Utiliser le code de l’application' : 'Utiliser un code de secours' }}</button>
        </form>
    </AuthLayout>
</template>
