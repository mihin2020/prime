<script setup lang="ts">
import { routeOr } from '@/components/site/types';
import GoogleButton from '@/components/ui/GoogleButton.vue';
import CountrySelect from '@/components/ui/CountrySelect.vue';
import PasswordInput from '@/components/ui/PasswordInput.vue';
import PhoneInput from '@/components/ui/PhoneInput.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

defineProps<{ google?: boolean }>();

const form = useForm({ last_name: '', first_name: '', email: '', country: 'BF', phone: '', password: '', password_confirmation: '', terms: false });
const submit = () => form.post(route('register.store'), { onFinish: () => form.reset('password', 'password_confirmation') });
</script>

<template>
    <Head title="Inscription" />
    <AuthLayout wide title="Créer votre compte" subtitle="Inscrivez-vous à un certificat, suivez vos formations et obtenez vos attestations.">
        <div v-if="google" class="mb-5 flex flex-col gap-3">
            <GoogleButton from="inscription" />
            <p class="m-0 text-center text-[12px] muted">En continuant avec Google, vous acceptez les <a :href="routeOr('pages.terms')" target="_blank">conditions générales</a>.</p>
            <div class="flex items-center gap-3 text-[12px] muted" aria-hidden="true"><span class="h-px flex-1 bg-line"></span>ou avec votre adresse e-mail<span class="h-px flex-1 bg-line"></span></div>
        </div>
        <form class="grid gap-x-4 gap-y-5 sm:grid-cols-2" novalidate @submit.prevent="submit">
            <div class="field">
                <label for="last_name">Nom</label>
                <input id="last_name" v-model="form.last_name" class="input" :class="{ 'is-err': form.errors.last_name }" autocomplete="family-name" required autofocus />
                <span v-if="form.errors.last_name" class="err-t">{{ form.errors.last_name }}</span>
            </div>
            <div class="field">
                <label for="first_name">Prénom</label>
                <input id="first_name" v-model="form.first_name" class="input" :class="{ 'is-err': form.errors.first_name }" autocomplete="given-name" required />
                <span v-if="form.errors.first_name" class="err-t">{{ form.errors.first_name }}</span>
            </div>
            <div class="field sm:col-span-2">
                <label for="email">Adresse e-mail</label>
                <input id="email" v-model="form.email" type="email" class="input" :class="{ 'is-err': form.errors.email }" autocomplete="email" placeholder="vous@exemple.com" required />
                <span v-if="form.errors.email" class="err-t">{{ form.errors.email }}</span>
            </div>
            <div class="field">
                <label for="country">Pays</label>
                <CountrySelect id="country" v-model="form.country" :invalid="!!form.errors.country" />
                <span v-if="form.errors.country" class="err-t">{{ form.errors.country }}</span>
            </div>
            <div class="field">
                <label for="phone">Téléphone WhatsApp <span class="muted">(facultatif)</span></label>
                <PhoneInput id="phone" v-model="form.phone" :country="form.country" :invalid="!!form.errors.phone" />
                <span v-if="form.errors.phone" class="err-t">{{ form.errors.phone }}</span>
            </div>
            <div class="field">
                <label for="password">Mot de passe</label>
                <PasswordInput id="password" v-model="form.password" rules autocomplete="new-password" :invalid="!!form.errors.password" />
                <span v-if="form.errors.password" class="err-t">{{ form.errors.password }}</span>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirmer le mot de passe</label>
                <PasswordInput id="password_confirmation" v-model="form.password_confirmation" autocomplete="new-password" />
                <span v-if="form.password_confirmation && form.password_confirmation !== form.password" class="err-t">Les deux mots de passe sont différents.</span>
            </div>
            <div class="flex flex-col gap-1.5 sm:col-span-2">
                <label class="check items-start"><input v-model="form.terms" type="checkbox" class="mt-0.5" /> <span>J’accepte les <a :href="routeOr('pages.terms')" target="_blank">conditions générales de vente</a> et la <a :href="routeOr('pages.privacy')" target="_blank">politique de confidentialité</a>.</span></label>
                <span v-if="form.errors.terms" class="err-t">{{ form.errors.terms }}</span>
            </div>
            <button type="submit" class="btn btn-gold min-h-[50px] w-full sm:col-span-2" :disabled="form.processing">{{ form.processing ? 'Création…' : 'Créer mon compte' }} <ArrowRight class="size-4" aria-hidden="true" /></button>
        </form>
        <p class="m-0 border-t border-line pt-5 text-center text-sm muted">Déjà inscrit ? <Link :href="route('login')" class="font-semibold">Se connecter</Link></p>
    </AuthLayout>
</template>
