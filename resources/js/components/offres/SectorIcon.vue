<script setup lang="ts">
import { Briefcase, Building2, GraduationCap, HandHeart, HeartPulse, Landmark, Layers, Shield, Stethoscope, Target, User, Users } from 'lucide-vue-next';
import { computed, type Component } from 'vue';

/** Icône Lucide d'un secteur, choisie dans l'administration par son nom (liste fermée). */
const props = defineProps<{ name?: string | null }>();

const icons: Record<string, Component> = {
    users: Users,
    user: User,
    shield: Shield,
    'heart-pulse': HeartPulse,
    briefcase: Briefcase,
    'building-2': Building2,
    'graduation-cap': GraduationCap,
    'hand-heart': HandHeart,
    landmark: Landmark,
    stethoscope: Stethoscope,
    target: Target,
    layers: Layers,
};

const icon = computed(() => icons[props.name ?? ''] ?? Layers);
</script>

<template>
    <component :is="icon" aria-hidden="true" />
</template>
