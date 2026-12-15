<script setup lang="ts">
import type { CertificateRow } from '@/components/certificats/types';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, TriangleAlert } from 'lucide-vue-next';

/** Révocation d'un certificat avec motif journalisé (CRT-06) — accessible après nouvelle saisie du mot de passe. */
const props = defineProps<{ certificate: CertificateRow }>();
const form = useForm({ reason: '' });

function submit() {
    if (!confirm(`Révoquer le certificat ${props.certificate.number} ? La page de vérification affichera « révoqué ».`)) return;
    form.post(route('admin.certificates.revoke', props.certificate.ulid));
}
</script>

<template>
    <AppLayout space="admin" :title="`Révoquer ${certificate.number}`" active="certs">
        <div class="mx-auto flex max-w-2xl flex-col gap-5">
            <Link :href="route('admin.certificates.index')" class="flex items-center gap-1.5 text-sm"><ArrowLeft class="size-4" aria-hidden="true" /> Retour au registre</Link>
            <form class="card flex flex-col gap-4 p-6" novalidate @submit.prevent="submit">
                <dl class="m-0 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="muted">Titulaire</dt><dd class="m-0 font-medium">{{ certificate.holder_name }}</dd></div>
                    <div><dt class="muted">Intitulé</dt><dd class="m-0 font-medium">{{ certificate.title }}</dd></div>
                    <div><dt class="muted">Numéro</dt><dd class="m-0 font-medium">{{ certificate.number }}</dd></div>
                    <div><dt class="muted">Délivré le</dt><dd class="m-0 font-medium">{{ formatDate(certificate.issued_at) }}</dd></div>
                </dl>
                <div class="field">
                    <label for="reason">Motif de la révocation (journalisé, non public)</label>
                    <textarea id="reason" v-model="form.reason" class="textarea" rows="3" :class="{ 'is-err': form.errors.reason }" required />
                    <span v-if="form.errors.reason" class="err-t">{{ form.errors.reason }}</span>
                </div>
                <p class="goldsoft m-0 flex items-start gap-2.5 p-3.5 text-[12px]">
                    <TriangleAlert class="size-4 shrink-0 text-gold-700" aria-hidden="true" />
                    Le titulaire ne pourra plus télécharger ce document. Pour une réémission, délivrez un nouveau certificat depuis le registre.
                </p>
                <div class="flex justify-end gap-2.5">
                    <Link :href="route('admin.certificates.index')" class="btn btn-ghost btn-sm">Annuler</Link>
                    <button type="submit" class="btn btn-navy btn-sm" :disabled="form.processing">Révoquer le certificat</button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
