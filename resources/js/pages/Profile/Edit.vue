<script setup lang="ts">
import CountrySelect from '@/components/ui/CountrySelect.vue';
import PhoneInput from '@/components/ui/PhoneInput.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { useShared } from '@/composables/useShared';
import type { Space } from '@/lib/navigation';
import { useForm } from '@inertiajs/vue3';
import { KeyRound, Save, ShieldCheck } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Profil de l'utilisateur connecté : identité, mot de passe, double authentification. */
const props = defineProps<{
    profile: { name: string; first_name: string | null; last_name: string | null; email: string; phone: string | null; job_title: string | null; city: string | null; country: string | null; locale: string };
    two_factor: { enabled: boolean; confirmed: boolean };
}>();
const { user } = useShared();
const space = computed<Space>(() => {
    const roles = user.value?.roles ?? [];
    if (roles.includes('super-admin') || roles.includes('staff')) return 'admin';
    if (roles.includes('organization')) return 'organisation';
    if (roles.includes('instructor')) return 'formateur';
    return 'apprenant';
});

const words = props.profile.name.trim().split(/\s+/);
const form = useForm({
    last_name: props.profile.last_name ?? words[words.length - 1] ?? '',
    first_name: props.profile.first_name ?? words.slice(0, -1).join(' '),
    phone: props.profile.phone ?? '',
    job_title: props.profile.job_title ?? '',
    city: props.profile.city ?? '',
    country: props.profile.country ?? 'BF',
    locale: props.profile.locale,
});
/** Changer de langue recharge la page pour l'afficher dans la langue choisie. */
const save = () => {
    const reload = form.locale !== props.profile.locale;
    form.put(route('profile.update'), { preserveScroll: true, onSuccess: () => reload && window.location.reload() });
};
const pwd = useForm({ current_password: '', password: '', password_confirmation: '' });

// ---- Double authentification (routes Fortify, avec confirmation du mot de passe) ----
const step = ref<'idle' | 'password' | 'scan'>('idle');
const confirmPassword = ref('');
const code = ref('');
const qr = ref('');
const secret = ref('');
const codes = ref<string[]>([]);
const message = ref('');
const enabled = ref(props.two_factor.confirmed);

function xsrf(): string {
    return decodeURIComponent(document.cookie.match(/XSRF-TOKEN=([^;]+)/)?.[1] ?? '');
}
async function call(method: string, name: string, body?: object): Promise<Response> {
    return fetch(route(name), {
        method,
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
        credentials: 'same-origin',
        body: body ? JSON.stringify(body) : undefined,
    });
}
async function startTwoFactor() {
    message.value = '';
    const status = await (await call('GET', 'password.confirmation')).json();
    if (!status.confirmed) {
        step.value = 'password';
        return;
    }
    await enable();
}
async function confirmThenEnable() {
    const res = await call('POST', 'password.confirm', { password: confirmPassword.value });
    if (!res.ok) {
        message.value = 'Mot de passe incorrect.';
        return;
    }
    confirmPassword.value = '';
    await enable();
}
async function enable() {
    const res = await call('POST', 'two-factor.enable');
    if (!res.ok) {
        message.value = 'Impossible d’activer la double authentification.';
        return;
    }
    qr.value = (await (await call('GET', 'two-factor.qr-code')).json()).svg;
    secret.value = (await (await call('GET', 'two-factor.secret-key')).json()).secretKey;
    codes.value = await (await call('GET', 'two-factor.recovery-codes')).json();
    step.value = 'scan';
}
async function confirmCode() {
    const res = await call('POST', 'two-factor.confirm', { code: code.value });
    if (!res.ok) {
        message.value = 'Code invalide, réessayez.';
        return;
    }
    enabled.value = true;
    step.value = 'idle';
    message.value = 'Double authentification activée. Conservez vos codes de secours.';
}
async function disable() {
    const res = await call('DELETE', 'two-factor.disable');
    if (res.ok) {
        enabled.value = false;
        codes.value = [];
        message.value = 'Double authentification désactivée.';
    } else {
        step.value = 'password';
        message.value = 'Confirmez votre mot de passe pour continuer.';
    }
}
async function showCodes() {
    const res = await call('GET', 'two-factor.recovery-codes');
    if (res.ok) codes.value = await res.json();
    else step.value = 'password';
}
</script>

<template>
    <AppLayout :space="space" title="Mon profil" active="profile">
        <div class="mx-auto flex max-w-3xl flex-col gap-6">
            <form class="card flex flex-col gap-4 p-6" @submit.prevent="save">
                <h2 class="text-[16px] font-semibold">Identité</h2>
                <p class="text-sm muted">{{ profile.email }}</p>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="field"><label for="p-ln">Nom</label><input id="p-ln" v-model="form.last_name" class="input" autocomplete="family-name" required /><p v-if="form.errors.last_name" class="err-t">{{ form.errors.last_name }}</p></div>
                    <div class="field"><label for="p-fn">Prénom</label><input id="p-fn" v-model="form.first_name" class="input" autocomplete="given-name" required /><p v-if="form.errors.first_name" class="err-t">{{ form.errors.first_name }}</p></div>
                    <div class="field"><label for="p-country">Pays</label><CountrySelect id="p-country" v-model="form.country" /></div>
                    <div class="field"><label for="p-phone">Téléphone</label><PhoneInput id="p-phone" v-model="form.phone" :country="form.country" :invalid="!!form.errors.phone" /><p v-if="form.errors.phone" class="err-t">{{ form.errors.phone }}</p></div>
                    <div class="field"><label for="p-city">Ville</label><input id="p-city" v-model="form.city" class="input" /></div>
                    <div class="field"><label for="p-job">Fonction</label><input id="p-job" v-model="form.job_title" class="input" /></div>
                    <div class="field"><label for="p-lang">Langue</label><select id="p-lang" v-model="form.locale" class="select" data-no-translate><option value="fr">Français</option><option value="en">English</option></select></div>
                </div>
                <button type="submit" class="btn btn-navy self-start" :disabled="form.processing"><Save class="size-4" aria-hidden="true" /> Enregistrer</button>
            </form>

            <form class="card flex flex-col gap-4 p-6" @submit.prevent="pwd.put(route('user-password.update'), { preserveScroll: true, onSuccess: () => pwd.reset() })">
                <h2 class="text-[16px] font-semibold"><KeyRound class="inline size-4" aria-hidden="true" /> Mot de passe</h2>
                <div class="field"><label for="w-cur">Mot de passe actuel</label><input id="w-cur" v-model="pwd.current_password" type="password" class="input" autocomplete="current-password" required /><p v-if="pwd.errors.current_password" class="err-t">{{ pwd.errors.current_password }}</p></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="field"><label for="w-new">Nouveau mot de passe</label><input id="w-new" v-model="pwd.password" type="password" class="input" autocomplete="new-password" required /><p v-if="pwd.errors.password" class="err-t">{{ pwd.errors.password }}</p></div>
                    <div class="field"><label for="w-conf">Confirmation</label><input id="w-conf" v-model="pwd.password_confirmation" type="password" class="input" autocomplete="new-password" required /></div>
                </div>
                <button type="submit" class="btn btn-navy self-start" :disabled="pwd.processing">Changer le mot de passe</button>
            </form>

            <section class="card flex flex-col gap-4 p-6" aria-label="Double authentification">
                <h2 class="text-[16px] font-semibold"><ShieldCheck class="inline size-4" aria-hidden="true" /> Double authentification</h2>
                <p class="text-sm">État : <span class="chip" :class="enabled ? 'c-ok' : 'c-mute'">{{ enabled ? 'Activée' : 'Désactivée' }}</span></p>
                <p v-if="message" class="text-sm" role="status">{{ message }}</p>

                <form v-if="step === 'password'" class="flex flex-wrap items-end gap-3" @submit.prevent="confirmThenEnable">
                    <div class="field"><label for="c-pwd">Confirmez votre mot de passe</label><input id="c-pwd" v-model="confirmPassword" type="password" class="input" autocomplete="current-password" required /></div>
                    <button type="submit" class="btn btn-navy">Confirmer</button>
                </form>
                <div v-if="step === 'scan'" class="flex flex-col gap-3">
                    <p class="text-sm">Scannez ce QR code avec votre application d’authentification, puis saisissez le code à 6 chiffres.</p>
                    <!-- eslint-disable-next-line vue/no-v-html : SVG généré par Fortify côté serveur -->
                    <div class="w-44" v-html="qr" />
                    <p class="text-[12px] muted">Clé de configuration : <code>{{ secret }}</code></p>
                    <form class="flex flex-wrap items-end gap-3" @submit.prevent="confirmCode">
                        <div class="field"><label for="c-code">Code</label><input id="c-code" v-model="code" class="input" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required /></div>
                        <button type="submit" class="btn btn-navy">Activer</button>
                    </form>
                </div>
                <div v-if="codes.length" class="soft rounded-xl p-4">
                    <p class="mb-2 text-sm font-semibold">Codes de secours (à conserver en lieu sûr)</p>
                    <ul class="grid grid-cols-2 gap-1 font-mono text-sm"><li v-for="c in codes" :key="c">{{ c }}</li></ul>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button v-if="!enabled && step === 'idle'" type="button" class="btn btn-navy" @click="startTwoFactor">Activer la double authentification</button>
                    <template v-if="enabled">
                        <button type="button" class="btn btn-ghost" @click="showCodes">Afficher les codes de secours</button>
                        <button type="button" class="btn btn-ghost" @click="disable">Désactiver</button>
                    </template>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
