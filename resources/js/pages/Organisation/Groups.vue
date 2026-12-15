<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatFcfa } from '@/lib/format';
import { router } from '@inertiajs/vue3';
import { ShoppingCart } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Inscriptions de groupe : N places dans le panier, puis affectation aux collaborateurs. */
interface Item { ulid: string; title: string; starts_on: string | null; price: number }
const props = defineProps<{
    organization: string;
    catalogue: { cohorts: Item[]; courses: Item[] };
    members: { id: string; name: string; email: string }[];
    seats: { id: string; type: string; subject: string; status: string; holder: string | null }[];
}>();
const type = ref<'cohort' | 'course'>(props.catalogue.cohorts.length ? 'cohort' : 'course');
const items = computed(() => (type.value === 'cohort' ? props.catalogue.cohorts : props.catalogue.courses));
const ulid = ref('');
const chosen = ref<string[]>([]);
const error = ref('');
const busy = ref(false);
const selected = computed(() => items.value.find((i) => i.ulid === ulid.value));
const total = computed(() => (selected.value ? selected.value.price * chosen.value.length : 0));
const assignTo = ref<Record<string, string>>({});

function xsrf(): string {
    return decodeURIComponent(document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))?.split('=')[1] ?? '');
}
async function addToCart() {
    error.value = '';
    busy.value = true;
    try {
        const res = await fetch(route('organisation.groups.store'), {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
            body: JSON.stringify({ type: type.value, ulid: ulid.value, members: chosen.value }),
        });
        if (!res.ok) {
            error.value = (await res.json().catch(() => ({}))).message ?? 'Impossible de préparer la commande.';
            return;
        }
        router.post(route('cart.add'), await res.json());
    } finally {
        busy.value = false;
    }
}
const available = computed(() => props.seats.filter((s) => s.status === 'available'));
</script>

<template>
    <AppLayout space="organisation" title="Inscriptions de groupe" active="groups">
        <div class="flex flex-col gap-6">
            <section class="card flex flex-col gap-4 p-5" aria-labelledby="h-new">
                <h2 id="h-new" class="text-lg font-semibold">Inscrire des collaborateurs</h2>
                <p v-if="!catalogue.cohorts.length && !catalogue.courses.length" class="muted text-sm">Aucune cohorte ou aucun cours n’est ouvert aux inscriptions pour le moment.</p>
                <form v-else class="flex flex-col gap-4" @submit.prevent="addToCart">
                    <fieldset class="flex gap-4"><legend class="sr-only">Type de formation</legend>
                        <label class="check"><input v-model="type" type="radio" value="cohort" :disabled="!catalogue.cohorts.length" @change="ulid = ''" /> Cohorte</label>
                        <label class="check"><input v-model="type" type="radio" value="course" :disabled="!catalogue.courses.length" @change="ulid = ''" /> Cours en ligne</label>
                    </fieldset>
                    <div class="field"><label for="item">Formation</label>
                        <select id="item" v-model="ulid" class="select" required><option value="" disabled>Choisir…</option><option v-for="i in items" :key="i.ulid" :value="i.ulid">{{ i.title }}<template v-if="i.starts_on"> (début le {{ formatDate(i.starts_on, { dateStyle: 'medium' }) }})</template> : {{ formatFcfa(i.price) }} par place</option></select></div>
                    <fieldset class="flex flex-col gap-2"><legend class="mb-1 text-sm font-semibold">Collaborateurs à inscrire</legend>
                        <p v-if="!members.length" class="muted text-sm">Aucun collaborateur actif : invitez-les d’abord depuis la page Collaborateurs.</p>
                        <label v-for="m in members" :key="m.id" class="check"><input v-model="chosen" type="checkbox" :value="m.id" /> {{ m.name }} <span class="text-xs muted">{{ m.email }}</span></label></fieldset>
                    <p v-if="error" class="err-t" role="alert">{{ error }}</p>
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="btn btn-gold" :disabled="busy || !ulid || !chosen.length"><ShoppingCart class="size-4" aria-hidden="true" /> Ajouter {{ chosen.length }} place(s) au panier</button>
                        <span v-if="selected && chosen.length" class="text-sm">Total estimé : <b>{{ formatFcfa(total) }}</b></span>
                    </div>
                </form>
            </section>

            <section class="card flex flex-col gap-3 p-5" aria-labelledby="h-seats">
                <h2 id="h-seats" class="text-lg font-semibold">Places achetées</h2>
                <div class="overflow-x-auto">
                    <table class="tbl min-w-[560px]">
                        <thead><tr><th scope="col">Type</th><th scope="col">Statut</th><th scope="col">Affectée à</th></tr></thead>
                        <tbody>
                            <tr v-if="!seats.length"><td colspan="3" class="text-center muted">Aucune place achetée pour le moment.</td></tr>
                            <tr v-for="s in seats" :key="s.id">
                                <td>{{ s.type === 'cohort' ? 'Cohorte' : 'Cours' }}</td>
                                <td><span class="chip" :class="s.status === 'assigned' ? 'c-ok' : 'c-warn'">{{ s.status === 'assigned' ? 'Affectée' : 'Disponible' }}</span></td>
                                <td>
                                    <template v-if="s.holder">{{ s.holder }}</template>
                                    <form v-else class="flex items-center gap-2" @submit.prevent="router.post(route('organisation.seats.assign', s.id), { member: assignTo[s.id] }, { preserveScroll: true })">
                                        <label :for="`a-${s.id}`" class="sr-only">Collaborateur</label>
                                        <select :id="`a-${s.id}`" v-model="assignTo[s.id]" class="select min-h-9 w-56 text-[12px]" required><option value="" disabled>Choisir…</option><option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option></select>
                                        <button type="submit" class="btn btn-ghost btn-sm" :disabled="!assignTo[s.id]">Affecter</button>
                                    </form>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p v-if="available.length" class="help">{{ available.length }} place(s) disponible(s) à affecter.</p>
            </section>
        </div>
    </AppLayout>
</template>