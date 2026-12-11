<script setup lang="ts">
defineProps<{ message?: string }>();
</script>

<template>
    <span v-if="message" class="err-t" role="alert">{{ message }}</span>
</template>
