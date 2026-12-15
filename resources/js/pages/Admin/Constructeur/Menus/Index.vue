<script setup lang="ts">
import ConstructeurTabs from '@/components/constructeur/ConstructeurTabs.vue';
import MenuEditor from '@/components/constructeur/MenuEditor.vue';
import AppLayout from '@/layouts/AppLayout.vue';

interface Child { label: string; url: string }
interface Item extends Child { children: Child[] }
defineProps<{ menus: { location: string; label: string; items: Item[] }[]; pages: { title: string; url: string }[] }>();
</script>

<template>
    <AppLayout space="admin" title="Menus du site" active="builder">
        <ConstructeurTabs current="menus" />
        <p class="mb-4 text-sm muted">Les menus sont exposés à toutes les pages dans la prop partagée <code>menus</code> (principal et pied de page), sur deux niveaux.</p>
        <div class="grid gap-6 xl:grid-cols-2">
            <MenuEditor v-for="m in menus" :key="m.location" :menu="m" :pages="pages" />
        </div>
    </AppLayout>
</template>
