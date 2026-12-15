<script setup lang="ts">
import NameFields from '@/components/ui/NameFields.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { useForm } from '@inertiajs/vue3';

/** Création du compte d'un collaborateur invité (lien signé). */
const props = defineProps<{ member: { name: string; email: string; organization: string; active: boolean }; has_account: boolean }>();
const form = useForm({ name: props.member.name, password: '', password_confirmation: '' });
</script>

<template>
    <AuthLayout title="Rejoindre votre organisation" :subtitle="`${member.organization} vous invite sur la plateforme.`">
        <p v-if="member.active" class="soft p-4 text-sm">Votre compte est déjà actif. <a :href="route('login')">Connectez-vous</a>.</p>
        <form v-else class="flex flex-col gap-4" @submit.prevent="form.post($page.url)">
            <div class="field"><label for="email">Adresse e-mail</label><input id="email" :value="member.email" class="input" disabled /></div>
            <NameFields id="name" v-model="form.name" :error="form.errors.name" />
            <template v-if="!has_account">
                <div class="field"><label for="pw">Mot de passe (8 caractères minimum)</label><input id="pw" v-model="form.password" type="password" class="input" required autocomplete="new-password" /><p v-if="form.errors.password" class="err-t">{{ form.errors.password }}</p></div>
                <div class="field"><label for="pw2">Confirmer le mot de passe</label><input id="pw2" v-model="form.password_confirmation" type="password" class="input" required autocomplete="new-password" /></div>
            </template>
            <p v-else class="help">Un compte existe déjà avec cette adresse : il sera rattaché à {{ member.organization }}.</p>
            <button type="submit" class="btn btn-navy" :disabled="form.processing">{{ has_account ? 'Rejoindre l’organisation' : 'Créer mon compte' }}</button>
        </form>
    </AuthLayout>
</template>