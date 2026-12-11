<script setup lang="ts">
import { formatTimeGmt, formatTimeLocal } from '@/lib/format';
import { computed, onMounted, ref } from 'vue';
import { differsFromGmt } from './types';

/**
 * Heure de référence GMT et, côté navigateur, heure dans le fuseau du visiteur (COH-04).
 * L'heure locale n'est calculée qu'après le montage pour éviter un écart entre serveur et client.
 */
const props = defineProps<{ start: string; end?: string }>();
const mounted = ref(false);
onMounted(() => (mounted.value = true));

const gmt = computed(() => (props.end ? `${formatTimeGmt(props.start).replace(' GMT', '')} – ${formatTimeGmt(props.end)}` : formatTimeGmt(props.start)));
const local = computed(() => (props.end ? `${formatTimeLocal(props.start)} – ${formatTimeLocal(props.end)}` : formatTimeLocal(props.start)));
</script>

<template>
    <span>
        <span>{{ gmt }}</span>
        <span v-if="mounted && differsFromGmt(start)" class="muted"> · {{ local }} chez vous</span>
    </span>
</template>
