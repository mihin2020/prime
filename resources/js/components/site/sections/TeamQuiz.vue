<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, RotateCcw } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { routeOr } from '../types';

/**
 * Quiz ludique « Quel est le style d'accueil de votre équipe ? » (CDC §6.5) :
 * 5 questions, résultat immédiat calculé dans le navigateur (aucune donnée envoyée),
 * puis invitation à demander un diagnostic.
 */
const questions = [
    { q: 'Un adhérent s’impatiente au guichet. Que fait l’équipe le plus souvent ?', a: ['Elle continue sans rien dire', 'On lui demande de patienter sans explication', 'Un collègue le salue et l’informe du temps d’attente'] },
    { q: 'Un patient ne comprend pas le reste à payer de sa facture.', a: ['On lui répond que c’est la règle', 'On lui donne le numéro de sa mutuelle', 'On lui explique le calcul avec des mots simples'] },
    { q: 'Comment l’équipe partage-t-elle les informations importantes ?', a: ['Chacun se débrouille', 'Par messages au fil de l’eau', 'Par un point régulier et court'] },
    { q: 'Une réclamation arrive. Que se passe-t-il ensuite ?', a: ['Elle est oubliée', 'Elle est traitée si quelqu’un a le temps', 'Elle est notée, suivie et on rappelle la personne'] },
    { q: 'Comment les nouveaux collègues apprennent-ils les bons gestes d’accueil ?', a: ['Sur le tas', 'En observant les anciens', 'Avec une charte d’accueil et un accompagnement'] },
];
const step = ref(0);
const answers = ref<(number | null)[]>(questions.map(() => null));
const done = ref(false);
const score = computed(() => answers.value.reduce<number>((s, a) => s + (a ?? 0), 0));
const result = computed(() => {
    if (score.value >= 8) return { title: 'Équipe accueillante et structurée', text: 'Vos bases sont solides. Un atelier de perfectionnement et une visite mystère permettraient de mesurer et de consolider ces bonnes pratiques.' };
    if (score.value >= 5) return { title: 'Équipe bienveillante, à mieux outiller', text: 'La volonté est là, mais les pratiques varient d’une personne à l’autre. Une charte d’accueil et un atelier de cohésion harmoniseraient le service.' };
    return { title: 'Accueil à reconstruire ensemble', text: 'Les usagers ressentent probablement des tensions. Un diagnostic de l’accueil et un team building aideraient l’équipe à repartir sur de bonnes bases.' };
});
const progress = computed(() => Math.round(((step.value + 1) / questions.length) * 100));

function next() {
    if (step.value < questions.length - 1) step.value++;
    else done.value = true;
}
function restart() {
    answers.value = questions.map(() => null);
    step.value = 0;
    done.value = false;
}
</script>

<template>
    <section id="quiz" class="sec bg-navy">
        <div class="wrap flex flex-wrap items-center gap-12 text-white">
            <div class="flex flex-[1_1_380px] flex-col gap-3.5">
                <span class="eyebrow !text-[#e9d3a3]">Quiz ludique · 2 minutes</span>
                <h2 class="h2 !text-white">Quel est le style d’accueil de votre équipe ?</h2>
                <p class="text-[#c9d5e6]">5 questions, un résultat immédiat et des conseils. Pour aller plus loin, demandez un diagnostic.</p>
            </div>
            <div class="flex flex-[1_1_460px] flex-col gap-3.5 rounded-3xl bg-white p-7 text-ink">
                <template v-if="!done">
                    <div class="flex justify-between text-[13px] muted"><span>Question {{ step + 1 }} sur {{ questions.length }}</span><span>{{ progress }} %</span></div>
                    <div class="bar" role="progressbar" :aria-valuenow="progress" aria-valuemin="0" aria-valuemax="100" aria-label="Progression du quiz"><span class="!bg-gold" :style="{ width: `${progress}%` }" /></div>
                    <fieldset class="m-0 flex flex-col gap-2.5 border-0 p-0">
                        <legend class="mb-2.5 text-[17px] font-semibold">{{ questions[step].q }}</legend>
                        <label
                            v-for="(a, i) in questions[step].a"
                            :key="a"
                            class="check cursor-pointer rounded-[14px] px-4 py-3.5"
                            :class="answers[step] === i ? 'border-2 border-navy bg-navy-50' : 'soft border-2 border-transparent'"
                        >
                            <input v-model="answers[step]" type="radio" :name="`quiz-${step}`" :value="i" /> {{ a }}
                        </label>
                    </fieldset>
                    <div class="flex justify-between">
                        <button type="button" class="btn btn-ghost btn-sm" :disabled="step === 0" @click="step--"><ArrowLeft class="size-4" aria-hidden="true" /> Précédent</button>
                        <button type="button" class="btn btn-gold btn-sm" :disabled="answers[step] === null" @click="next">{{ step === questions.length - 1 ? 'Voir le résultat' : 'Suivant' }} <ArrowRight class="size-4" aria-hidden="true" /></button>
                    </div>
                </template>
                <div v-else class="flex flex-col gap-3.5" aria-live="polite">
                    <span class="eyebrow">Votre résultat</span>
                    <b class="text-xl">{{ result.title }}</b>
                    <p class="muted">{{ result.text }}</p>
                    <div class="flex flex-wrap gap-2.5">
                        <Link :href="routeOr('devis')" class="btn btn-navy btn-sm">Demander un diagnostic <ArrowRight class="size-4" aria-hidden="true" /></Link>
                        <button type="button" class="btn btn-ghost btn-sm" @click="restart"><RotateCcw class="size-4" aria-hidden="true" /> Recommencer</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
