<script setup lang="ts">
import ContentTabs from '@/components/site/admin/ContentTabs.vue';
import { statusChip } from '@/components/site/admin/status';
import { useCanManage } from '@/components/site/admin/useCanManage';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, whatsappLink } from '@/lib/format';
import { Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Mail, MessageCircle } from 'lucide-vue-next';

interface Msg { id: string; name: string; email: string; phone: string | null; subject: string; message: string; status: string; status_label: string; created_at: string | null; consented_at: string | null; handled_at: string | null }
const props = defineProps<{ message: Msg; statuses: { value: string; label: string }[] }>();
const canManage = useCanManage();
const form = useForm({ status: props.message.status });
const save = () => form.put(route('admin.pages.messages.update', props.message.id), { preserveScroll: true });
</script>

<template>
    <AppLayout space="admin" :title="`Message : ${message.subject}`" active="pages">
        <ContentTabs current="messages" />
        <Link :href="route('admin.pages.messages.index')" class="mb-4 inline-flex items-center gap-1.5 text-sm"><ArrowLeft class="size-4" aria-hidden="true" /> Tous les messages</Link>
        <div class="grid gap-6 lg:grid-cols-[1fr_320px]">
            <article class="card flex flex-col gap-4 p-6">
                <div class="flex flex-wrap items-center gap-2"><b class="text-lg">{{ message.name }}</b><span class="chip" :class="statusChip(message.status)">{{ message.status_label }}</span></div>
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="muted">E-mail</dt><dd>{{ message.email }}</dd></div>
                    <div><dt class="muted">Téléphone</dt><dd>{{ message.phone ?? '—' }}</dd></div>
                    <div><dt class="muted">Reçu le</dt><dd>{{ formatDate(message.created_at, { dateStyle: 'long', timeStyle: 'short' }) }}</dd></div>
                    <div><dt class="muted">Consentement</dt><dd>{{ message.consented_at ? 'Donné le ' + formatDate(message.consented_at, { dateStyle: 'medium' }) : '—' }}</dd></div>
                </dl>
                <p class="soft p-4 whitespace-pre-line">{{ message.message }}</p>
                <div class="flex flex-wrap gap-2">
                    <a :href="`mailto:${message.email}?subject=${encodeURIComponent('Re : ' + message.subject)}`" class="btn btn-navy btn-sm"><Mail class="size-4" aria-hidden="true" /> Répondre par e-mail</a>
                    <a v-if="message.phone" :href="whatsappLink(message.phone, `Bonjour ${message.name}, `)" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><MessageCircle class="size-4" aria-hidden="true" /> WhatsApp</a>
                </div>
            </article>
            <form v-if="canManage" class="card flex flex-col gap-4 self-start p-5" @submit.prevent="save">
                <div class="field"><label for="m-status">Statut</label><select id="m-status" v-model="form.status" class="select"><option v-for="s in statuses" :key="s.value" :value="s.value">{{ s.label }}</option></select></div>
                <button type="submit" class="btn btn-navy" :disabled="form.processing">Mettre à jour</button>
            </form>
        </div>
    </AppLayout>
</template>
