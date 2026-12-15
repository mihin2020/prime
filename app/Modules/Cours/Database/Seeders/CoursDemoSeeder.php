<?php

declare(strict_types=1);

namespace App\Modules\Cours\Database\Seeders;

use App\Models\User;
use App\Modules\Cours\Enums\CourseLevel;
use App\Modules\Cours\Enums\CourseStatus;
use App\Modules\Cours\Enums\EnrollmentSource;
use App\Modules\Cours\Enums\LessonType;
use App\Modules\Cours\Enums\QuestionType;
use App\Modules\Cours\Enums\VideoSource;
use App\Modules\Cours\Models\Course;
use App\Modules\Cours\Models\CourseCategory;
use App\Modules\Cours\Models\CourseChapter;
use App\Modules\Cours\Models\CourseLesson;
use App\Modules\Cours\Services\EnrollmentService;
use App\Modules\Cours\Services\ProgressService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Données de démonstration du module Cours (contenus tirés du CDC §2.2). Idempotent : peut être
 * relancé (`php artisan db:seed --class="App\Modules\Cours\Database\Seeders\CoursDemoSeeder"`),
 * par exemple après ProgrammesDemoSeeder pour rattacher le cours à la cohorte PCMS.
 */
class CoursDemoSeeder extends Seeder
{
    /** Vidéo publique générique : vidéo de démonstration à remplacer par la vraie vidéo du cours. */
    private const DEMO_VIDEO = 'https://www.youtube.com/watch?v=aqz-KE-bpKQ';

    public function run(EnrollmentService $enrollments, ProgressService $progress): void
    {
        $trainer = User::query()->where('email', 'formatrice@prime.test')->first();
        $student = User::query()->where('email', 'apprenant@prime.test')->first();

        $categories = [];
        foreach (['Mutualité sociale', 'Protection sociale et CSU', 'Gestion et comptabilité', 'Service client et accueil'] as $i => $name) {
            $categories[$name] = CourseCategory::query()->firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'position' => $i + 1]);
        }

        // ---- 1. Cours gratuit complet -------------------------------------------
        $free = $this->course('introduction-a-la-protection-sociale', [
            'title' => 'Introduction à la protection sociale',
            'subtitle' => 'Assurance, assistance, services sociaux : comprendre qui est couvert, par qui et pourquoi, en Afrique de l’Ouest.',
            'description' => '<p>Ce cours d’initiation pose le vocabulaire de la protection sociale et de la couverture sanitaire universelle (CSU). Il s’adresse aux agents de mutuelles, de caisses de sécurité sociale, d’ONG et aux étudiants.</p><p>Vous apprendrez à distinguer les grands mécanismes, à situer la mutualité sociale dans le cadre du règlement n°07/2009/CM/UEMOA et à repérer les priorités de votre pays.</p>',
            'objectives' => [
                'Maîtriser le vocabulaire : assurance, assistance, services sociaux',
                'Savoir qui est couvert et pourquoi',
                'Situer la mutuelle sociale dans le règlement n°07/2009/CM/UEMOA',
                'Cartographier le système de son pays et en dégager les priorités',
            ],
            'prerequisites' => 'Aucun prérequis. Une connexion Internet suffit.',
            'audience' => 'Agents et élus de mutuelles, personnels de caisses et d’organismes de gestion de l’AMU, ONG, étudiants.',
            'category_id' => $categories['Protection sociale et CSU']->id,
            'level' => CourseLevel::Beginner,
            'duration_minutes' => 150,
            'price' => 0,
            'is_featured' => true,
            'intro_video_url' => self::DEMO_VIDEO,
        ], $trainer);

        if (! $free->lessons()->exists()) {
            $c1 = $this->chapter($free, 1, 'Les fondamentaux de la protection sociale');
            $this->lesson($c1, 1, LessonType::Video, 'Qu’est-ce que la protection sociale ?', [
                'summary' => 'Vidéo de démonstration à remplacer : les risques sociaux et les réponses collectives.',
                'video_source' => VideoSource::Youtube, 'video_url' => self::DEMO_VIDEO, 'duration_minutes' => 12, 'is_preview' => true,
            ]);
            $this->lesson($c1, 2, LessonType::Text, 'Lecture : assurance, assistance et services sociaux', [
                'duration_minutes' => 10,
                'content' => '<h2>Trois mécanismes complémentaires</h2><ul><li><strong>L’assurance sociale</strong> repose sur des cotisations : on est couvert parce qu’on a cotisé (caisses de sécurité sociale, mutuelles).</li><li><strong>L’assistance sociale</strong> est financée par l’impôt ou l’aide extérieure et vise les personnes sans ressources (gratuité ciblée, filets sociaux).</li><li><strong>Les services sociaux</strong> accompagnent les personnes (orientation, action sociale).</li></ul><p>La couverture sanitaire universelle combine ces mécanismes pour que chacun accède aux soins sans difficulté financière.</p>',
            ]);
            $this->lesson($c1, 3, LessonType::Link, 'Ressource : le règlement n°07/2009/CM/UEMOA', [
                'summary' => 'Texte de référence de la mutualité sociale dans l’espace UEMOA (site officiel de l’UEMOA).',
                'external_url' => 'https://www.uemoa.int', 'duration_minutes' => 5, 'is_required' => false,
            ]);

            $c2 = $this->chapter($free, 2, 'La mutuelle sociale et la CSU');
            $this->lesson($c2, 1, LessonType::Video, 'Le rôle des mutuelles sociales dans la CSU', [
                'summary' => 'Vidéo de démonstration à remplacer : groupe cible, cotisation, services couverts.',
                'video_source' => VideoSource::Youtube, 'video_url' => self::DEMO_VIDEO, 'duration_minutes' => 15,
            ]);
            $this->lesson($c2, 2, LessonType::Text, 'Lecture : qui est couvert et pourquoi ?', [
                'duration_minutes' => 12, 'drip_days' => 0,
                'content' => '<p>Travailleurs du secteur formel, agents publics, travailleurs de l’économie informelle, ménages ruraux, personnes indigentes : chaque population relève d’un mécanisme différent.</p><p>La mutuelle sociale touche particulièrement l’économie informelle et le monde rural, là où les caisses de sécurité sociale n’interviennent pas.</p>',
            ]);
            $quizLesson = $this->lesson($c2, 3, LessonType::Quiz, 'Quiz : les bases de la protection sociale', ['duration_minutes' => 10]);

            $c3 = $this->chapter($free, 3, 'Cartographier le système de son pays');
            $this->lesson($c3, 1, LessonType::Text, 'Lecture : méthode de cartographie en 4 étapes', [
                'duration_minutes' => 15,
                'content' => '<ol><li>Recenser les régimes existants (sécurité sociale, AMU, mutuelles, gratuités).</li><li>Identifier les populations couvertes et non couvertes.</li><li>Repérer les financements et les acteurs de gestion.</li><li>Dégager trois priorités d’amélioration réalistes.</li></ol>',
            ]);
            $assignmentLesson = $this->lesson($c3, 2, LessonType::Assignment, 'Devoir : la carte de la protection sociale de mon pays', ['duration_minutes' => 45]);

            $quiz = $quizLesson->quiz()->create([
                'course_id' => $free->id, 'pass_percent' => 70, 'max_attempts' => 3, 'time_limit_minutes' => 15,
                'shuffle_answers' => true, 'show_answers' => 'after_submit',
                'instructions' => '<p>5 questions, 15 minutes, note de passage 70 %. Trois tentatives.</p>',
            ]);
            $questions = [
                [QuestionType::Single, 'Une caisse de sécurité sociale finance surtout ses prestations par :', [['a', 'Les cotisations de ses assurés'], ['b', 'L’impôt'], ['c', 'Les dons']], ['a'], 'L’assurance sociale repose sur la cotisation.'],
                [QuestionType::Multiple, 'Quels mécanismes font partie de la protection sociale ? (plusieurs réponses)', [['a', 'L’assurance sociale'], ['b', 'L’assistance sociale'], ['c', 'Les services sociaux'], ['d', 'Le crédit à la consommation']], ['a', 'b', 'c'], 'Le crédit n’est pas un mécanisme de protection sociale.'],
                [QuestionType::TrueFalse, 'Vrai ou faux : la CSU vise l’accès aux soins sans difficulté financière.', [['vrai', 'Vrai'], ['faux', 'Faux']], ['vrai'], null],
                [QuestionType::Single, 'Quel texte encadre la mutualité sociale dans l’espace UEMOA ?', [['a', 'Le règlement n°07/2009/CM/UEMOA'], ['b', 'Le code du travail'], ['c', 'L’Acte uniforme OHADA sur les sociétés']], ['a'], null],
                [QuestionType::Short, 'Quel sigle désigne la couverture sanitaire universelle ?', null, ['CSU'], 'CSU : couverture sanitaire universelle.'],
            ];
            foreach ($questions as $i => [$type, $prompt, $options, $correct, $explanation]) {
                $q = $free->questions()->create([
                    'type' => $type, 'prompt' => $prompt, 'points' => 2, 'explanation' => $explanation,
                    'options' => $options ? array_map(fn ($o) => ['key' => $o[0], 'text' => $o[1]], $options) : null,
                    'correct' => $correct,
                ]);
                $quiz->questions()->attach($q->id, ['position' => $i + 1]);
            }

            $assignmentLesson->assignment()->create([
                'course_id' => $free->id,
                'instructions' => '<p>Réalisez la carte de la protection sociale de votre pays : régimes existants, populations couvertes et non couvertes, puis trois priorités d’amélioration. Une page maximum, au format PDF, DOCX ou photo.</p>',
                'due_at' => now()->addDays(30), 'grading' => 'score', 'pass_score' => 10, 'allow_text' => true, 'max_files' => 3,
            ]);
        }

        // ---- 2. Cours payant --------------------------------------------------------
        $paid = $this->course('accueil-patient-en-officine', [
            'title' => 'Accueil patient en officine',
            'subtitle' => 'Accueillir, écouter et fidéliser le patient au comptoir : les gestes et les mots qui font la différence.',
            'description' => '<p>Formation en autonomie pour les titulaires, assistants, préparateurs, caissiers et personnels d’accueil des pharmacies (offre pharmacies, catalogue 2027).</p>',
            'objectives' => ['Saluer et prendre en charge chaque patient en moins de 5 secondes', 'Pratiquer l’écoute active et reformuler sans juger', 'Gérer une réclamation et fidéliser le patient'],
            'prerequisites' => 'Aucun.',
            'audience' => 'Personnel des officines et structures de santé.',
            'category_id' => $categories['Service client et accueil']->id,
            'level' => CourseLevel::Beginner,
            'duration_minutes' => 240,
            'price' => 25000, // Prix de démonstration, à remplacer par le tarif réel.
            'compare_at_price' => 35000,
            'access_days' => 365,
            'recognition' => 'attendance',
        ], $trainer);
        if (! $paid->lessons()->exists()) {
            $p1 = $this->chapter($paid, 1, 'Les fondamentaux de l’accueil');
            $this->lesson($p1, 1, LessonType::Video, 'Les 5 premières secondes au comptoir', ['video_source' => VideoSource::Youtube, 'video_url' => self::DEMO_VIDEO, 'duration_minutes' => 10, 'is_preview' => true, 'summary' => 'Vidéo de démonstration à remplacer.']);
            $this->lesson($p1, 2, LessonType::Text, 'Lecture : la charte d’accueil de l’officine', ['duration_minutes' => 8, 'content' => '<p>Une charte d’accueil fixe des engagements simples et observables : saluer, sourire, reformuler, orienter, remercier.</p>']);
            $p2 = $this->chapter($paid, 2, 'Communication et écoute active');
            $this->lesson($p2, 1, LessonType::Video, 'L’écoute active en 3 étapes', ['video_source' => VideoSource::Youtube, 'video_url' => self::DEMO_VIDEO, 'duration_minutes' => 15, 'drip_days' => 7, 'summary' => 'Vidéo de démonstration à remplacer.']);
        }

        // ---- 3. Cours réservé à la cohorte PCMS (si le module Programmes a créé la cohorte) ----
        $cohortUlid = $this->pcmsCohortUlid();
        if ($cohortUlid !== null) {
            $pcms = $this->course('ressources-de-la-cohorte-pcms', [
                'title' => 'Ressources de la cohorte PCMS : comptabilité des mutuelles sociales',
                'subtitle' => 'Supports, exercices et quiz d’entraînement réservés aux inscrits du certificat PCMS.',
                'description' => '<p>Espace de cours en autonomie qui accompagne les séances en direct du certificat PCMS.</p>',
                'objectives' => ['Tenir la comptabilité conformément au PCMS', 'Repérer et corriger les erreurs d’imputation'],
                'category_id' => $categories['Gestion et comptabilité']->id,
                'level' => CourseLevel::Intermediate,
                'duration_minutes' => 120,
                'price' => 0,
                'cohort_ulid' => $cohortUlid,
            ], $trainer);
            if (! $pcms->lessons()->exists()) {
                $k = $this->chapter($pcms, 1, 'Structure du Plan Comptable des Mutuelles Sociales');
                $this->lesson($k, 1, LessonType::Text, 'Lecture : les classes de comptes du PCMS', ['duration_minutes' => 20, 'content' => '<p>Le PCMS organise les comptes par classes, des capitaux propres aux produits, avec des comptes propres aux cotisations et aux prestations.</p>']);
            }
        }

        // ---- Apprenante inscrite au cours gratuit avec 3 leçons terminées --------------
        if ($student !== null) {
            $enrollment = $enrollments->enroll($free, $student, EnrollmentSource::Free);
            $ordered = $free->chapters()->with('lessons')->get()->flatMap(fn ($c) => $c->lessons)->reject(fn ($l) => $l->type->completesAutomatically());
            foreach ($ordered->take(3) as $lesson) {
                $progress->markComplete($enrollment, $lesson);
            }
        }
    }

    /** @param array<string, mixed> $attributes */
    private function course(string $slug, array $attributes, ?User $trainer): Course
    {
        $course = Course::withTrashed()->where('slug', $slug)->first() ?? new Course(['slug' => $slug]);
        $course->fill($attributes);
        $course->status = CourseStatus::Published;
        $course->published_at ??= now();
        if (isset($attributes['is_featured'])) {
            $course->is_featured = (bool) $attributes['is_featured'];
        }
        $course->save();
        if ($trainer !== null) {
            $course->instructors()->syncWithoutDetaching([$trainer->id => ['is_primary' => true]]);
        }

        return $course;
    }

    private function chapter(Course $course, int $position, string $title): CourseChapter
    {
        return $course->chapters()->create(['title' => $title, 'position' => $position]);
    }

    /** @param array<string, mixed> $attributes */
    private function lesson(CourseChapter $chapter, int $position, LessonType $type, string $title, array $attributes = []): CourseLesson
    {
        return CourseLesson::query()->create([
            'course_id' => $chapter->course_id, 'chapter_id' => $chapter->id, 'type' => $type,
            'title' => $title, 'position' => $position, ...$attributes,
        ]);
    }

    private function pcmsCohortUlid(): ?string
    {
        if (! Schema::hasTable('cohorts') || ! Schema::hasTable('programmes')) {
            return null;
        }
        $ulid = DB::table('cohorts')->join('programmes', 'programmes.id', '=', 'cohorts.programme_id')
            ->where('programmes.slug', 'like', '%pcms%')->whereNull('cohorts.deleted_at')->orderBy('cohorts.starts_on')->value('cohorts.ulid');

        return $ulid === null ? null : (string) $ulid;
    }
}
