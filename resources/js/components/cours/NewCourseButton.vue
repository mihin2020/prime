<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed, nextTick, ref } from 'vue';

/** « Nouveau cours » : le titre suffit, le brouillon est créé et le constructeur s'ouvre. */
const dialog = ref<HTMLDialogElement | null>(null);
const input = ref<HTMLInputElement | null>(null);
const form = useForm({ title: '', level: 'beginner', language: 'fr', price: 0, recognition: 'certificate' });
const failed = ref(false);
const message = computed(() => Object.values(form.errors)[0] ?? (failed.value ? 'La création a échoué. Rechargez la page puis réessayez.' : ''));

function open() {
    form.reset();
    form.clearErrors();
    failed.value = false;
    dialog.value?.showModal();
    nextTick(() => input.value?.focus());
}
function create() {
    failed.value = false;
    let ok = false;
    form.post(route('formateur.courses.store'), {
        onSuccess: () => (ok = true),
        onError: () => input.value?.focus(),
        onFinish: () => (failed.value = !ok && !form.hasErrors),
    });
}
</script>

<template>
    <button type="button" class="btn btn-gold" @click="open"><Plus class="size-4" aria-hidden="true" /> Nouveau cours</button>
    <dialog ref="dialog" class="m-auto w-[min(460px,92vw)] rounded-2xl p-0 shadow-2xl backdrop:bg-navy-900/60">
        <form class="flex flex-col gap-4 p-6" novalidate @submit.prevent="create">
            <h2 class="text-[19px] font-semibold">Nouveau cours</h2>
            <div class="field">
                <label for="nc-title">Titre du cours</label>
                <input id="nc-title" ref="input" v-model="form.title" class="input" :class="{ 'is-err': message }" maxlength="150" autocomplete="off" placeholder="Ex. Gestion d’une mutuelle de santé" />
                <span v-if="message" class="err-t" role="alert">{{ message }}</span>
                <span v-else class="help">Vous pourrez tout modifier ensuite.</span>
            </div>
            <div class="flex justify-end gap-2.5">
                <button type="button" class="btn btn-ghost btn-sm" @click="dialog?.close()">Annuler</button>
                <button type="submit" class="btn btn-navy btn-sm" :disabled="form.processing">{{ form.processing ? 'Création…' : 'Créer le cours' }}</button>
            </div>
        </form>
    </dialog>
</template>
