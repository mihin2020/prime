<script setup lang="ts">
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { MailCheck } from 'lucide-vue-next';

defineProps<{ status?: string | null }>();
const form = useForm({});
</script>

<template>
    <Head title="Vérifiez votre adresse e-mail" />
    <AuthLayout title="Vérifiez votre adresse e-mail" subtitle="Nous vous avons envoyé un lien de confirmation. Il est nécessaire avant tout achat ou accès à votre espace.">
        <div class="soft flex items-center gap-3 p-4"><MailCheck class="size-6 text-navy" aria-hidden="true" /> <span class="text-sm">Pensez à vérifier vos courriers indésirables.</span></div>
        <p v-if="status === 'verification-link-sent'" class="chip c-ok self-start">Un nouveau lien vient d’être envoyé.</p>
        <button type="button" class="btn btn-navy" :disabled="form.processing" @click="form.post(route('verification.send'))">Renvoyer le lien</button>
        <button type="button" class="btn btn-ghost" @click="router.post(route('logout'))">Se déconnecter</button>
    </AuthLayout>
</template>
