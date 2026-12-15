<script setup lang="ts">
import MediaDialog, { type Media } from '@/components/ui/MediaDialog.vue';
import GraphPad from './GraphPad.vue';
import ImagePad from './ImagePad.vue';
import type { QuestionData } from './questionData';
import { ImagePlus, Plus, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

/** Champs propres à un type de question (les types classiques sont saisis dans l'éditeur du quiz). */
const props = defineProps<{ type: string; errors: Record<string, string>; uploadUrl: string; listUrl: string }>();
const data = defineModel<QuestionData>({ required: true });

const error = computed(() => Object.entries(props.errors).find(([k]) => k.startsWith('details'))?.[1]);
const picking = ref(false);
function insert(media: Media) {
    if (media.kind !== 'image') return;
    if (props.type === 'image_answer') data.value.images.push({ url: media.url, answer: '' });
    else {
        data.value.image = media.url;
        data.value.zones = [];
    }
}
</script>

<template>
    <div class="flex flex-col gap-3">
        <fieldset v-if="type === 'matching'" class="flex flex-col gap-2">
            <legend class="lbl mb-1.5">Paires : chaque élément avec sa correspondance</legend>
            <div v-for="(p, i) in data.pairs" :key="i" class="flex items-center gap-2">
                <input v-model="p.left" class="input" :aria-label="`Élément ${i + 1}`" :placeholder="`Élément ${i + 1}`" maxlength="300" />
                <span aria-hidden="true">→</span>
                <input v-model="p.right" class="input" :aria-label="`Correspondance ${i + 1}`" placeholder="Correspondance" maxlength="300" />
                <button v-if="data.pairs.length > 2" type="button" class="icon-btn size-8" :aria-label="`Retirer la paire ${i + 1}`" @click="data.pairs.splice(i, 1)"><X class="size-3.5" aria-hidden="true" /></button>
            </div>
            <button v-if="data.pairs.length < 10" type="button" class="btn btn-ghost btn-sm self-start" @click="data.pairs.push({ left: '', right: '' })"><Plus class="size-3.5" aria-hidden="true" /> Ajouter une paire</button>
        </fieldset>

        <fieldset v-else-if="type === 'ordering'" class="flex flex-col gap-2">
            <legend class="lbl mb-1.5">Éléments, écrits dans le bon ordre (ils seront mélangés pour l’apprenant)</legend>
            <div v-for="(_, i) in data.items" :key="i" class="flex items-center gap-2">
                <b class="w-6 text-sm">{{ i + 1 }}.</b>
                <input v-model="data.items[i]" class="input" :aria-label="`Élément ${i + 1}`" maxlength="300" />
                <button v-if="data.items.length > 2" type="button" class="icon-btn size-8" :aria-label="`Retirer l’élément ${i + 1}`" @click="data.items.splice(i, 1)"><X class="size-3.5" aria-hidden="true" /></button>
            </div>
            <button v-if="data.items.length < 10" type="button" class="btn btn-ghost btn-sm self-start" @click="data.items.push('')"><Plus class="size-3.5" aria-hidden="true" /> Ajouter un élément</button>
        </fieldset>

        <div v-else-if="type === 'fill_blank'" class="field">
            <label for="q-blank">Texte à trous</label>
            <textarea id="q-blank" v-model="data.text" class="textarea min-h-24" placeholder="La [cotisation] des adhérents finance la [mutuelle|caisse]." />
            <span class="text-[12px] muted">Placez chaque mot à trouver entre crochets. Plusieurs réponses acceptées : [mot|synonyme].</span>
        </div>

        <p v-else-if="type === 'essay'" class="soft p-3.5 text-sm">L’apprenant rédige sa réponse ; vous la notez ensuite dans « Devoirs à corriger ». Les indications de correction se saisissent dans « Explication ».</p>

        <fieldset v-else-if="type === 'image_answer'" class="flex flex-col gap-2">
            <legend class="lbl mb-1.5">Images et réponse attendue pour chacune (variantes séparées par |)</legend>
            <div v-for="(image, i) in data.images" :key="image.url + i" class="flex items-center gap-2">
                <img :src="image.url" alt="" class="size-14 flex-none rounded-lg border border-line object-cover" />
                <input v-model="image.answer" class="input" :aria-label="`Réponse de l’image ${i + 1}`" placeholder="Réponse attendue" maxlength="255" />
                <button type="button" class="icon-btn size-8" :aria-label="`Retirer l’image ${i + 1}`" @click="data.images.splice(i, 1)"><X class="size-3.5" aria-hidden="true" /></button>
            </div>
            <button v-if="data.images.length < 8" type="button" class="btn btn-ghost btn-sm self-start" @click="picking = true"><ImagePlus class="size-3.5" aria-hidden="true" /> Ajouter une image</button>
        </fieldset>

        <div v-else-if="type === 'pin' || type === 'image_marking'" class="flex flex-col gap-2">
            <button type="button" class="btn btn-ghost btn-sm self-start" @click="picking = true"><ImagePlus class="size-3.5" aria-hidden="true" /> {{ data.image ? 'Changer l’image' : 'Choisir l’image' }}</button>
            <template v-if="data.image">
                <p class="text-[12px] muted">{{ type === 'pin' ? 'Dessinez la zone où l’épingle doit être placée.' : 'Dessinez une ou plusieurs zones à marquer (un clic sur une zone la retire).' }}</p>
                <ImagePad v-model:zones="data.zones" :src="data.image" mode="zones" />
            </template>
        </div>

        <div v-else-if="type === 'range'" class="grid gap-3 sm:grid-cols-3">
            <div class="field"><label for="r-min">Minimum</label><input id="r-min" v-model.number="data.min" type="number" step="any" class="input" /></div>
            <div class="field"><label for="r-max">Maximum</label><input id="r-max" v-model.number="data.max" type="number" step="any" class="input" /></div>
            <div class="field"><label for="r-step">Pas</label><input id="r-step" v-model.number="data.step" type="number" step="any" min="0" class="input" /></div>
            <div class="field"><label for="r-from">Bonne valeur (à partir de)</label><input id="r-from" v-model.number="data.from" type="number" step="any" class="input" /></div>
            <div class="field"><label for="r-to">Jusqu’à (facultatif)</label><input id="r-to" v-model.number="data.to" type="number" step="any" class="input" /></div>
            <div class="field"><label for="r-unit">Unité</label><input id="r-unit" v-model="data.unit" class="input" maxlength="20" placeholder="%, FCFA…" /></div>
        </div>

        <div v-else-if="type === 'graph'" class="flex flex-col gap-3">
            <div class="grid max-w-[440px] grid-cols-2 gap-3">
                <div class="field"><label for="g-min">Axes : de</label><input id="g-min" v-model.number="data.min" type="number" class="input" /></div>
                <div class="field"><label for="g-max">à</label><input id="g-max" v-model.number="data.max" type="number" class="input" /></div>
            </div>
            <p class="text-[12px] muted">Cliquez sur le repère pour indiquer le ou les points attendus.</p>
            <GraphPad v-if="data.max > data.min && data.max - data.min <= 100" v-model="data.points" :min="Number(data.min)" :max="Number(data.max)" :count="10" />
        </div>

        <div v-else-if="type === 'puzzle'" class="flex flex-col gap-2">
            <button type="button" class="btn btn-ghost btn-sm self-start" @click="picking = true"><ImagePlus class="size-3.5" aria-hidden="true" /> {{ data.image ? 'Changer l’image' : 'Choisir l’image' }}</button>
            <img v-if="data.image" :src="data.image" alt="Image du puzzle" class="max-w-[280px] rounded-xl border border-line" />
            <div class="field max-w-[220px]"><label for="p-size">Découpage</label><select id="p-size" v-model.number="data.size" class="select"><option :value="2">4 pièces</option><option :value="3">9 pièces</option><option :value="4">16 pièces</option></select></div>
            <span class="text-[12px] muted">Une image carrée donne le meilleur résultat.</span>
        </div>

        <span v-if="error" class="err-t" role="alert">{{ error }}</span>
        <MediaDialog v-model:open="picking" :upload-url="uploadUrl" :list-url="listUrl" accept="image/*" help="Images JPG, PNG, WEBP ou GIF, 5 Mo au maximum." @insert="insert" />
    </div>
</template>
