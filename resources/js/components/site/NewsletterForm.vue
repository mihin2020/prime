<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import HoneypotField from './HoneypotField.vue';

/**
 * Inscription à la lettre d'information (SV-COM-09) avec double confirmation
 * par e-mail. Variante `dark` (pied de page) ou `card` (barre latérale du blog).
 */
withDefaults(defineProps<{ variant?: 'footer' | 'card' }>(), { variant: 'footer' });
const page = usePage();
const form = useForm({ email: '', website: '', _t: String(page.props.formGuard ?? '') });
const sent = ref(false);
const errors = computed(() => ((page.props.errors as Record<string, unknown>)?.newsletter ?? {}) as Record<string, string>);
const uid = `nl-${Math.random().toString(36).slice(2, 8)}`;

function submit() {
    form._t = String(page.props.formGuard ?? form._t);
    form.post(route('newsletter.subscribe'), {
        preserveScroll: true,
        errorBag: 'newsletter',
        onSuccess: () => {
            sent.value = true;
            form.reset('email');
        },
        onFinish: () => {
            form._t = String(page.props.formGuard ?? '');
        },
    });
}
</script>

<template>
    <form class="relative flex flex-col gap-2" novalidate @submit.prevent="submit">
        <HoneypotField v-model="form.website" />
        <div class="flex gap-1 rounded-full bg-white p-1" :class="variant === 'card' ? 'border border-line' : ''">
            <label :for="uid" class="sr-only">Adresse e-mail</label>
            <input :id="uid" v-model="form.email" type="email" required autocomplete="email" placeholder="Votre adresse e-mail" class="min-w-0 flex-1 rounded-full border-0 px-4 text-sm text-ink outline-none" :aria-invalid="!!(errors.email || errors.form)" :aria-describedby="`${uid}-msg`" />
            <button type="submit" class="btn btn-gold btn-sm" :disabled="form.processing">S’inscrire</button>
        </div>
        <p :id="`${uid}-msg`" class="text-xs" aria-live="polite">
            <span v-if="errors.email || errors.form" class="text-[#ffb4ab]" :class="{ '!text-err': variant === 'card' }">{{ errors.email || errors.form }}</span>
            <span v-else-if="sent">Vérifiez votre boîte : un lien de confirmation vous a été envoyé.</span>
            <span v-else class="opacity-80">Désinscription en un clic. Voir la politique de confidentialité.</span>
        </p>
    </form>
</template>
