<script setup lang="ts">
import PhoneInput from '@/components/ui/PhoneInput.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Link, useForm } from '@inertiajs/vue3';
import { Send } from 'lucide-vue-next';

/** Création d'un compte par l'administration : les identifiants partent par e-mail. */
const props = defineProps<{ assignable: string[]; roles: Record<string, string>; role?: string | null }>();
const initial = props.role && props.assignable.includes(props.role) ? props.role : 'student';
const isInstructor = initial === 'instructor';
const form = useForm({ last_name: '', first_name: '', email: '', phone: '', job_title: '', role: initial });
</script>

<template>
    <AppLayout space="admin" :title="isInstructor ? 'Nouveau formateur' : 'Nouvel utilisateur'" :active="isInstructor ? 'instructors' : 'users'">
        <form class="card mx-auto grid max-w-2xl gap-4 p-6 sm:grid-cols-2" @submit.prevent="form.post(route('admin.users.store'))">
            <div class="field"><label for="n-last">Nom</label><input id="n-last" v-model="form.last_name" class="input" required maxlength="80" /><p v-if="form.errors.last_name" class="err-t">{{ form.errors.last_name }}</p></div>
            <div class="field"><label for="n-first">Prénom</label><input id="n-first" v-model="form.first_name" class="input" required maxlength="80" /><p v-if="form.errors.first_name" class="err-t">{{ form.errors.first_name }}</p></div>
            <div class="field"><label for="n-mail">E-mail</label><input id="n-mail" v-model="form.email" type="email" class="input" required /><p v-if="form.errors.email" class="err-t">{{ form.errors.email }}</p></div>
            <div class="field"><label for="n-tel">Téléphone</label><PhoneInput id="n-tel" v-model="form.phone" /><p v-if="form.errors.phone" class="err-t">{{ form.errors.phone }}</p></div>
            <div class="field"><label for="n-job">Fonction ou spécialité</label><input id="n-job" v-model="form.job_title" class="input" maxlength="120" /></div>
            <div class="field"><label for="n-role">Rôle</label><select id="n-role" v-model="form.role" class="select"><option v-for="r in assignable" :key="r" :value="r">{{ roles[r] ?? r }}</option></select><p v-if="form.errors.role" class="err-t">{{ form.errors.role }}</p></div>
            <p class="soft rounded-xl p-4 text-sm sm:col-span-2">Un e-mail est envoyé avec l’adresse de connexion et un mot de passe provisoire. La personne choisit le sien à sa première connexion.</p>
            <div class="flex flex-wrap gap-2 sm:col-span-2">
                <button type="submit" class="btn btn-navy" :disabled="form.processing"><Send class="size-4" aria-hidden="true" /> {{ form.processing ? 'Envoi…' : 'Créer et envoyer les identifiants' }}</button>
                <Link :href="route(isInstructor ? 'admin.instructors.index' : 'admin.users.index')" class="btn btn-ghost">Annuler</Link>
            </div>
        </form>
    </AppLayout>
</template>
