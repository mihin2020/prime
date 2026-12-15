<script setup lang="ts">
import Placeholder from '@/components/site/Placeholder.vue';
import PageHero from '@/components/site/PageHero.vue';
import LessonIcon from '@/components/cours/LessonIcon.vue';
import type { CourseCard, CurriculumChapter } from '@/components/cours/types';
import { minutesLabel } from '@/components/cours/types';
import { useShared } from '@/composables/useShared';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { formatFcfa } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Award, BookOpen, CheckCircle2, ChevronDown, Clock, Globe, Heart, Lock, PlayCircle, ShoppingCart, Star, Users } from 'lucide-vue-next';
import { ref } from 'vue';

/** Fiche publique d'un cours (CDC §8.5, maquette FicheFormation version cours). */
interface Instructor {
    name: string;
    initials: string;
    job_title: string | null;
}
const props = defineProps<{
    course: CourseCard & {
        description: string | null;
        objectives: string[];
        prerequisites: string | null;
        audience: string | null;
        faq: { question: string; answer: string }[];
        language: string;
        intro_embed: string | null;
        access_days: number | null;
        recognition: string;
        updated_at: string | null;
        is_published: boolean;
        cohort_name: string | null;
        instructors: Instructor[];
        add_to_cart: boolean;
    };
    curriculum: CurriculumChapter[];
    enrollment: { progress: number; learn_url: string } | null;
    reviews: { ulid: string; rating: number; comment: string | null; author: string; initials: string; date: string | null }[];
    distribution: { stars: number; count: number }[];
    myReview: { rating: number; comment: string | null; status_label: string } | null;
    inWishlist: boolean;
}>();

const { user } = useShared();
const open = ref<string | null>(props.curriculum[0]?.ulid ?? null);
const tab = ref<'apercu' | 'programme' | 'formateur' | 'avis'>('apercu');
const canCart = route().has('cart.add');
const totalLessons = props.curriculum.reduce((n, c) => n + c.lessons.length, 0);
const reviewsTotal = props.distribution.reduce((n, d) => n + d.count, 0);

const review = useForm({ rating: props.myReview?.rating ?? 5, comment: props.myReview?.comment ?? '' });

function addToCart() {
    router.post(route('cart.add'), { type: 'course', ulid: props.course.ulid, quantity: 1 });
}
function start() {
    if (!user.value) return router.visit(route('login'));
    router.post(route('cours.start', props.course.ulid));
}
function toggleWishlist() {
    if (!user.value) return router.visit(route('login'));
    router.post(route('cours.wishlist.toggle', props.course.ulid), {}, { preserveScroll: true });
}
function sendReview() {
    review.post(route('cours.reviews.store', props.course.ulid), { preserveScroll: true });
}
</script>

<template>
    <Head :title="course.title">
        <meta name="description" :content="course.subtitle ?? course.title" />
    </Head>
    <PublicLayout active="courses" :whatsapp-message="`Bonjour PRIME RISE ACADEMY, je souhaite des informations sur la formation « ${course.title} ».`">
        <PageHero tag="p" title="Formation en ligne" :crumbs="[{ label: 'Accueil', href: route('home') }, { label: 'Formations', href: route('cours.index') }, { label: course.category ?? 'Cours' }]" />

        <section class="sec pt-16">
            <div class="wrap flex flex-wrap items-start gap-10">
                <div class="flex min-w-0 flex-[999_1_600px] flex-col gap-6">
                    <p v-if="!course.is_published" class="goldsoft p-4 text-sm">Prévisualisation : ce cours n’est pas encore publié.</p>
                    <h1 class="text-[27px] leading-[1.2] font-bold md:text-[33px]">{{ course.title }}</h1>
                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <span v-for="i in course.instructors" :key="i.name" class="flex items-center gap-2.5"><span class="av">{{ i.initials }}</span><b class="font-medium">{{ i.name }}</b></span>
                        <span class="lvl">{{ course.level_label }}</span>
                        <span v-if="course.category" class="tag">{{ course.category }}</span>
                        <span v-if="course.rating" class="flex items-center gap-1"><Star class="size-4 fill-gold text-gold" aria-hidden="true" /> {{ course.rating.toString().replace('.', ',') }} ({{ course.reviews_count }})</span>
                        <span class="flex items-center gap-1 muted"><Users class="size-4" aria-hidden="true" /> {{ course.students_count }} inscrits</span>
                    </div>
                    <Placeholder :label="course.title" eager class="aspect-[3/2] rounded-3xl" />

                    <nav class="tabs self-start" aria-label="Sections du cours">
                        <button type="button" :class="{ on: tab === 'apercu' }" @click="tab = 'apercu'">Aperçu</button>
                        <button type="button" :class="{ on: tab === 'programme' }" @click="tab = 'programme'">Programme</button>
                        <button type="button" :class="{ on: tab === 'formateur' }" @click="tab = 'formateur'">Formatrice</button>
                        <button type="button" :class="{ on: tab === 'avis' }" @click="tab = 'avis'">Avis ({{ reviewsTotal }})</button>
                    </nav>

                    <template v-if="tab === 'apercu'">
                        <template v-if="course.objectives.length">
                            <h2 class="text-[22px]">À la fin, vous saurez</h2>
                            <ul class="m-0 flex list-none flex-col gap-3 p-0 text-[15px]">
                                <li v-for="o in course.objectives" :key="o" class="flex gap-2.5"><CheckCircle2 class="mt-0.5 size-5 flex-none text-ok" aria-hidden="true" /> {{ o }}</li>
                            </ul>
                        </template>
                        <!-- Description filtrée par Purify côté serveur -->
                        <div v-if="course.description" class="prose-cours text-[15px] leading-relaxed" v-html="course.description" />
                        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                            <div v-if="course.prerequisites" class="card p-5 text-sm"><b class="mb-1 block">Prérequis</b>{{ course.prerequisites }}</div>
                            <div v-if="course.audience" class="card p-5 text-sm"><b class="mb-1 block">Public</b>{{ course.audience }}</div>
                        </div>
                        <template v-if="course.faq.length">
                            <h2 class="text-[22px]">Questions fréquentes</h2>
                            <div class="flex flex-col gap-2.5">
                                <details v-for="f in course.faq" :key="f.question" class="card p-4 text-sm"><summary class="cursor-pointer font-semibold">{{ f.question }}</summary><p class="mt-2 mb-0 whitespace-pre-line muted">{{ f.answer }}</p></details>
                            </div>
                        </template>
                    </template>

                    <template v-if="tab === 'programme'">
                        <h2 class="sr-only">Programme du cours</h2>
                        <div class="flex flex-col gap-3">
                            <div v-for="c in curriculum" :key="c.ulid" class="card overflow-hidden">
                                <button type="button" class="flex w-full items-center justify-between gap-3 bg-transparent px-4 py-3.5 text-left" :aria-expanded="open === c.ulid" @click="open = open === c.ulid ? null : c.ulid">
                                    <span><b class="text-sm">{{ c.number }}. {{ c.title }}</b><br /><span class="text-[12px] muted">{{ c.lessons.length }} leçon(s){{ c.minutes ? ` · ${minutesLabel(c.minutes)}` : '' }}</span></span>
                                    <ChevronDown class="size-4 transition-transform" :class="{ 'rotate-180': open === c.ulid }" aria-hidden="true" />
                                </button>
                                <ul v-if="open === c.ulid" class="m-0 list-none p-0 text-[13px]">
                                    <li v-for="l in c.lessons" :key="l.ulid" class="flex items-center gap-2.5 border-t border-line px-4 py-3">
                                        <LessonIcon :type="l.type" class="text-navy" />
                                        <span class="flex-1">{{ l.title }}</span>
                                        <Link v-if="l.is_preview" :href="route('cours.preview', [course.slug, l.ulid])" class="chip c-gold no-underline">Aperçu gratuit</Link>
                                        <Lock v-else class="size-3.5 text-muted" aria-label="Réservé aux inscrits" />
                                        <span v-if="l.duration" class="muted">{{ l.duration }}</span>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </template>

                    <template v-if="tab === 'formateur'">
                        <div v-for="i in course.instructors" :key="i.name" class="card flex items-center gap-4 p-5">
                            <span class="av size-14 text-base">{{ i.initials }}</span>
                            <span><b class="block">{{ i.name }}</b><span class="text-sm muted">{{ i.job_title ?? 'Formatrice PRIME RISE ACADEMY' }}</span></span>
                        </div>
                    </template>

                    <template v-if="tab === 'avis'">
                        <div class="flex flex-wrap gap-6">
                            <div class="soft flex flex-col items-center justify-center gap-1 p-6">
                                <b class="text-[33px] text-navy">{{ course.rating?.toString().replace('.', ',') ?? '—' }}</b>
                                <span class="text-[12px] muted">{{ reviewsTotal }} avis</span>
                            </div>
                            <ul class="m-0 flex min-w-[220px] flex-1 list-none flex-col gap-1.5 p-0 text-[12px]">
                                <li v-for="d in distribution" :key="d.stars" class="flex items-center gap-2">
                                    <span class="w-10">{{ d.stars }} ★</span>
                                    <span class="bar flex-1"><span :style="{ width: reviewsTotal ? `${(100 * d.count) / reviewsTotal}%` : '0%' }" /></span>
                                    <span class="w-6 text-right muted">{{ d.count }}</span>
                                </li>
                            </ul>
                        </div>
                        <p v-if="!reviews.length" class="text-sm muted">Aucun avis publié pour le moment.</p>
                        <article v-for="r in reviews" :key="r.ulid" class="card flex gap-3.5 p-[18px]">
                            <span class="av">{{ r.initials }}</span>
                            <div class="flex flex-col gap-1 text-sm">
                                <span><b>{{ r.author }}</b> <span class="stars" :aria-label="`${r.rating} sur 5`">{{ '★'.repeat(r.rating) }}</span></span>
                                <p v-if="r.comment">{{ r.comment }}</p>
                            </div>
                        </article>
                        <form v-if="enrollment" class="card flex flex-col gap-3 p-5" @submit.prevent="sendReview">
                            <b>{{ myReview ? 'Modifier mon avis' : 'Donner mon avis' }}</b>
                            <p v-if="myReview" class="text-[12px] muted">Statut actuel : {{ myReview.status_label }}</p>
                            <fieldset class="flex gap-1">
                                <legend class="lbl mb-1">Note</legend>
                                <label v-for="n in 5" :key="n" class="cursor-pointer" :aria-label="`${n} sur 5`">
                                    <input v-model="review.rating" type="radio" name="rating" :value="n" class="sr-only" />
                                    <Star class="size-6" :class="n <= review.rating ? 'fill-gold text-gold' : 'text-line'" aria-hidden="true" />
                                </label>
                            </fieldset>
                            <div class="field"><label for="rv-comment">Commentaire</label><textarea id="rv-comment" v-model="review.comment" class="textarea" maxlength="2000" /></div>
                            <span v-if="review.errors.rating" class="err-t">{{ review.errors.rating }}</span>
                            <button type="submit" class="btn btn-navy btn-sm self-start" :disabled="review.processing">Envoyer mon avis</button>
                        </form>
                    </template>
                </div>

                <aside class="relative flex-[1_1_340px]">
                    <div class="soft sticky top-6 flex flex-col gap-4 p-[22px]">
                        <div v-if="course.intro_embed" class="aspect-video overflow-hidden rounded-[14px] bg-navy-900">
                            <iframe :src="course.intro_embed" :title="`Présentation : ${course.title}`" class="size-full" allow="accelerometer; encrypted-media; picture-in-picture" allowfullscreen loading="lazy" />
                        </div>
                        <Placeholder v-else :label="`Présentation en ligne : ${course.title}`" class="aspect-[16/10] rounded-[14px]" />
                        <span>
                            <span class="text-[12px] muted">Tarif</span><br />
                            <b class="text-[27px] text-navy">{{ course.is_free ? 'Gratuit' : formatFcfa(course.price) }}</b>
                            <s v-if="course.compare_at_price" class="ml-2 text-sm muted">{{ formatFcfa(course.compare_at_price) }}</s>
                        </span>

                        <template v-if="enrollment">
                            <span class="text-sm">Vous suivez ce cours · {{ enrollment.progress }} %</span>
                            <span class="bar"><span :style="{ width: `${enrollment.progress}%` }" /></span>
                            <Link :href="enrollment.learn_url" class="btn btn-gold"><PlayCircle class="size-4" aria-hidden="true" /> Continuer le cours</Link>
                        </template>
                        <p v-else-if="course.cohort_only" class="goldsoft p-3.5 text-sm">
                            Réservé aux inscrits de la cohorte{{ course.cohort_name ? ` « ${course.cohort_name} »` : '' }}.
                            <Link v-if="route().has('programmes.index')" :href="route('programmes.index')">Voir les programmes certifiants</Link>
                        </p>
                        <button v-else-if="course.is_free" type="button" class="btn btn-gold" @click="start"><PlayCircle class="size-4" aria-hidden="true" /> Commencer gratuitement</button>
                        <button v-else-if="canCart && course.add_to_cart" type="button" class="btn btn-gold" @click="addToCart"><ShoppingCart class="size-4" aria-hidden="true" /> Ajouter au panier</button>
                        <p v-else class="text-sm muted">L’achat en ligne sera bientôt disponible. Contactez-nous sur WhatsApp.</p>

                        <button type="button" class="btn btn-ghost btn-sm" :aria-pressed="inWishlist" @click="toggleWishlist">
                            <Heart class="size-4" :class="{ 'fill-gold text-gold': inWishlist }" aria-hidden="true" /> {{ inWishlist ? 'Dans ma liste de souhaits' : 'Ajouter à ma liste de souhaits' }}
                        </button>
                        <b class="text-[15px]">Ce cours comprend</b>
                        <ul class="m-0 list-none p-0 text-sm">
                            <li class="flex justify-between border-b border-navy-100 py-2.5"><span class="flex items-center gap-2"><Clock class="size-4" aria-hidden="true" /> Durée</span><b class="font-medium">{{ course.duration ?? '—' }}</b></li>
                            <li class="flex justify-between border-b border-navy-100 py-2.5"><span class="flex items-center gap-2"><BookOpen class="size-4" aria-hidden="true" /> Leçons</span><b class="font-medium">{{ totalLessons }}</b></li>
                            <li class="flex justify-between border-b border-navy-100 py-2.5"><span class="flex items-center gap-2"><Globe class="size-4" aria-hidden="true" /> Langue</span><b class="font-medium">{{ course.language }}</b></li>
                            <li class="flex justify-between border-b border-navy-100 py-2.5"><span class="flex items-center gap-2"><PlayCircle class="size-4" aria-hidden="true" /> Accès</span><b class="font-medium">{{ course.access_days ? `${course.access_days} jours` : 'Illimité' }}</b></li>
                            <li class="flex justify-between py-2.5"><span class="flex items-center gap-2"><Award class="size-4" aria-hidden="true" /> Reconnaissance</span><b class="font-medium">{{ course.recognition }}</b></li>
                        </ul>
                    </div>
                </aside>
            </div>
        </section>
    </PublicLayout>
</template>
