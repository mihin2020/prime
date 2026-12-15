<script setup lang="ts">
import { ClipboardCheck, FileText, Link2, PenLine, PlayCircle, Radio, BookOpen } from 'lucide-vue-next';
import { computed } from 'vue';

/** Icône d'un type de leçon (vidéo, lecture, document, lien, quiz, devoir, direct). */
const props = defineProps<{ type: string }>();
const icon = computed(
    () =>
        ({ video: PlayCircle, text: BookOpen, document: FileText, link: Link2, quiz: ClipboardCheck, assignment: PenLine, live: Radio })[props.type] ??
        BookOpen,
);
</script>

<template>
    <component :is="icon" class="size-4 flex-none" aria-hidden="true" />
</template>
