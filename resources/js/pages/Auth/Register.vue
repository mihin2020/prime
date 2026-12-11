<script setup lang="ts">
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
    first_name: '',
    last_name: '',
    email: '',
    phone: '+226 ',
    password: '',
    password_confirmation: '',
    terms: false,
});

function submit() {
    form.post(route('register.store'), { onFinish: () => form.reset('password', 'password_confirmation') });
}
</script>

<template>
    <Head title="Inscription" />
    <AuthLayout title="Créer votre compte" subtitle="Pour vous inscrire à un certificat, suivre vos formations et obtenir vos attestations.">
        <form class="flex flex-col gap-4" novalidate @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="field">
                    <label for="first_name">Prénom</label>
                    <input id="first_name" v-model="form.first_name" class="input" :class="{ 'is-err': form.errors.first_name }" autocomplete="given-name" required />
                    <span v-if="form.errors.first_name" class="err-t">{{ form.errors.first_name }}</span>
                </div>
                <div class="field">
                    <label for="last_name">Nom</label>
                    <input id="last_name" v-model="form.last_name" class="input" :class="{ 'is-err': form.errors.last_name }" autocomplete="family-name" required />
                    <span v-if="form.errors.last_name" class="err-t">{{ form.errors.last_name }}</span>
                </div>
            </div>
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="input" :class="{ 'is-err': form.errors.email }" autocomplete="email" required />
                <span v-if="form.errors.email" class="err-t">{{ form.errors.email }}</span>
            </div>
            <div class="field">
                <label for="phone">Téléphone WhatsApp <span class="muted">(facultatif)</span></label>
                <input id="phone" v-model="form.phone" type="tel" class="input" :class="{ 'is-err': form.errors.phone }" autocomplete="tel" />
                <span v-if="form.errors.phone" class="err-t">{{ form.errors.phone }}</span>
                <span v-else class="help">Pour recevoir les rappels de séance.</span>
            </div>
            <div class="field">
                <label for="password">Mot de passe</label>
                <input id="password" v-model="form.password" type="password" class="input" :class="{ 'is-err': form.errors.password }" autocomplete="new-password" required />
                <span v-if="form.errors.password" class="err-t">{{ form.errors.password }}</span>
                <span v-else class="help">12 caractères minimum, avec des lettres et des chiffres.</span>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmer le mot de passe</label>
                <input id="password_confirmation" v-model="form.password_confirmation" type="password" class="input" autocomplete="new-password" required />
            </div>
            <label class="check items-start"><input v-model="form.terms" type="checkbox" class="mt-0.5" /> <span>J’accepte les conditions générales de vente et la politique de confidentialité.</span></label>
            <span v-if="form.errors.terms" class="err-t">{{ form.errors.terms }}</span>
            <button type="submit" class="btn btn-gold w-full" :disabled="form.processing">{{ form.processing ? 'Création…' : 'Créer mon compte' }}</button>
        </form>
        <p class="text-center text-sm muted">Déjà inscrit ? <Link :href="route('login')" class="font-semibold">Se connecter</Link></p>
    </AuthLayout>
</template>
