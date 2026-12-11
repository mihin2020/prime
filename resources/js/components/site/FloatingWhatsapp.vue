<script setup lang="ts">
import { useShared } from '@/composables/useShared';
import { whatsappLink } from '@/lib/format';
import { MessageCircle } from 'lucide-vue-next';
import { computed } from 'vue';

/** Bouton WhatsApp flottant avec message prérempli selon la page (SV-COM-04). */
const props = defineProps<{ message?: string }>();
const { site } = useShared();
const href = computed(() => whatsappLink(site.value.whatsapp, props.message ?? 'Bonjour PRIME RISE ACADEMY, je souhaite avoir des informations.'));
</script>

<template>
    <a :href="href" target="_blank" rel="noopener" class="fixed right-5 bottom-5 z-40 inline-flex size-14 items-center justify-center rounded-full bg-[#1f8f4e] text-white shadow-[0_12px_30px_rgba(6,30,58,.25)] hover:bg-[#17703f] hover:text-white" aria-label="Écrire sur WhatsApp">
        <MessageCircle class="size-7" aria-hidden="true" />
    </a>
</template>
