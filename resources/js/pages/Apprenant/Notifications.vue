<script setup lang="ts">
import AnnouncementList, { type AnnouncementItem } from '@/components/notifications/AnnouncementList.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/format';
import { Link, router } from '@inertiajs/vue3';
import { Bell, CheckCheck } from 'lucide-vue-next';

/** Notifications internes et annonces (CDC §12.1, §12.3). */
interface Row {
    id: string;
    title: string;
    body: string;
    url: string | null;
    read: boolean;
    created_at: string;
}
defineProps<{ notifications: Row[]; unread: number; announcements: AnnouncementItem[] }>();

const markRead = (id: string) => router.post(route('apprenant.notifications.read', id), {}, { preserveScroll: true });
const markAll = () => router.post(route('apprenant.notifications.read-all'), {}, { preserveScroll: true });
</script>

<template>
    <AppLayout space="apprenant" title="Notifications" active="notifications">
        <div class="grid gap-6 lg:grid-cols-[1fr_380px]">
            <section class="flex flex-col gap-3" aria-label="Notifications">
                <div class="flex items-center justify-between">
                    <h2 class="text-[16px] font-semibold">Mes notifications <span v-if="unread" class="chip c-gold">{{ unread }} non lue(s)</span></h2>
                    <button v-if="unread" type="button" class="btn btn-ghost btn-sm" @click="markAll"><CheckCheck class="size-4" aria-hidden="true" /> Tout marquer comme lu</button>
                </div>
                <p v-if="!notifications.length" class="card p-5 text-sm muted">Vous n’avez aucune notification.</p>
                <ul v-else class="flex flex-col gap-2">
                    <li v-for="n in notifications" :key="n.id" class="card flex items-start gap-3 p-4" :class="{ goldsoft: !n.read }">
                        <Bell class="mt-0.5 size-4 shrink-0 text-gold-700" aria-hidden="true" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold">{{ n.title }}</p>
                            <p class="text-sm muted">{{ n.body }}</p>
                            <p class="mt-1 text-[12px] muted">{{ formatDate(n.created_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</p>
                            <Link v-if="n.url" :href="n.url" class="text-[13px] font-medium text-navy" @click="!n.read && markRead(n.id)">Ouvrir</Link>
                        </div>
                        <button v-if="!n.read" type="button" class="btn btn-ghost btn-sm" @click="markRead(n.id)">Marquer comme lue</button>
                    </li>
                </ul>
            </section>
            <aside class="flex flex-col gap-3">
                <h2 class="text-[16px] font-semibold">Tableau d’affichage</h2>
                <AnnouncementList :items="announcements" />
            </aside>
        </div>
    </AppLayout>
</template>
