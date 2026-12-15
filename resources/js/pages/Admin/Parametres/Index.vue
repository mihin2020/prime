<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { useForm } from '@inertiajs/vue3';
import { ImageUp, RotateCcw, Save } from 'lucide-vue-next';
import { computed, onUnmounted, ref } from 'vue';

/** Paramètres généraux (maquette AdminParametres). Les secrets ne sont jamais renvoyés : champ vide = inchangé. */
interface Field {
    label: string;
    type: string;
    secret?: boolean;
}
const props = defineProps<{
    groups: Record<string, { label: string; fields: Record<string, Field> }>;
    values: Record<string, string | number | boolean>;
    secrets_set: string[];
    logo_url: string;
    logo_custom: boolean;
}>();

const tab = ref(Object.keys(props.groups)[0]);
const form = useForm<Record<string, string | number | boolean | File | null>>({ ...props.values, logo: null, remove_logo: false });

// ---- Logo : aperçu immédiat du fichier choisi, appliqué partout à l'enregistrement ----
const picked = ref('');
const drop = () => picked.value && URL.revokeObjectURL(picked.value);
const preview = computed(() => picked.value || (form.remove_logo ? '/images/logo.png' : props.logo_url));
function pick(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0];
    if (!file) return;
    drop();
    picked.value = URL.createObjectURL(file);
    form.logo = file;
    form.remove_logo = false;
}
function resetLogo() {
    drop();
    picked.value = '';
    form.logo = null;
    form.remove_logo = true;
}
onUnmounted(drop);
const submit = () =>
    form.transform((d) => ({ ...d, _method: 'put' })).post(route('admin.settings.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            drop();
            picked.value = '';
            form.logo = null;
            form.remove_logo = false;
        },
    });
</script>

<template>
    <AppLayout space="admin" title="Paramètres" active="settings">
        <form class="flex flex-col gap-5" @submit.prevent="submit">
            <nav class="tabs" aria-label="Sections des paramètres">
                <button v-for="(g, key) in groups" :key="key" type="button" :class="{ on: tab === key }" :aria-current="tab === key ? 'true' : undefined" @click="tab = String(key)">{{ g.label }}</button>
            </nav>
            <section v-for="(g, key) in groups" v-show="tab === key" :key="key" class="card grid gap-4 p-6 sm:grid-cols-2" :aria-label="g.label">
                <div v-if="key === 'identity'" class="soft flex flex-wrap items-center gap-5 rounded-2xl p-5 sm:col-span-2">
                    <span class="flex h-24 w-32 flex-none items-center justify-center rounded-xl border border-line bg-white p-3"><img :src="preview" alt="Logo du site" class="max-h-full max-w-full object-contain" /></span>
                    <div class="flex min-w-0 flex-1 flex-col gap-2">
                        <b>Logo du site</b>
                        <p class="text-sm muted">Affiché sur le site, la connexion, les espaces, les attestations, les factures et les devis. PNG, JPG, WebP ou SVG, 2 Mo maximum.</p>
                        <div class="flex flex-wrap gap-2">
                            <label class="btn btn-navy btn-sm cursor-pointer"><ImageUp class="size-4" aria-hidden="true" /> Changer le logo<input type="file" class="sr-only" accept=".png,.jpg,.jpeg,.webp,.svg" @change="pick" /></label>
                            <button v-if="logo_custom || picked" type="button" class="btn btn-ghost btn-sm" @click="resetLogo"><RotateCcw class="size-4" aria-hidden="true" /> Remettre le logo d’origine</button>
                        </div>
                        <p v-if="picked || form.remove_logo" class="text-[12px] text-gold-700" role="status">Enregistrez pour appliquer ce logo partout.</p>
                        <p v-if="form.errors.logo" class="err-t">{{ form.errors.logo }}</p>
                    </div>
                </div>
                <template v-for="(field, name) in g.fields" :key="name">
                    <label v-if="field.type === 'boolean'" class="check sm:col-span-2"><input v-model="form[name]" type="checkbox" /> {{ field.label }}</label>
                    <div v-else class="field" :class="{ 'sm:col-span-2': field.type === 'textarea' }">
                        <label :for="`p-${name}`">{{ field.label }}</label>
                        <textarea v-if="field.type === 'textarea'" :id="`p-${name}`" v-model="form[name] as string" class="textarea" rows="4" />
                        <input v-else :id="`p-${name}`" v-model="form[name] as string" :type="field.type === 'password' ? 'password' : field.type" class="input" :autocomplete="field.secret ? 'new-password' : 'off'" :placeholder="field.secret && secrets_set.includes(String(name)) ? '•••••••• (défini, laisser vide pour conserver)' : ''" />
                        <p v-if="form.errors[name]" class="err-t">{{ form.errors[name] }}</p>
                    </div>
                </template>
            </section>
            <button type="submit" class="btn btn-navy self-start" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer les paramètres</button>
        </form>
    </AppLayout>
</template>
