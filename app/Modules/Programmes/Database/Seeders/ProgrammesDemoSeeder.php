<?php

declare(strict_types=1);

namespace App\Modules\Programmes\Database\Seeders;

use App\Models\User;
use App\Modules\Programmes\Enums\CohortStatus;
use App\Modules\Programmes\Enums\EnrollmentSource;
use App\Modules\Programmes\Enums\FinalValidation;
use App\Modules\Programmes\Enums\ProgrammeStatus;
use App\Modules\Programmes\Models\Cohort;
use App\Modules\Programmes\Models\Programme;
use App\Modules\Programmes\Services\EnrollmentService;
use App\Modules\Programmes\Services\SessionGenerator;
use Illuminate\Database\Seeder;

/**
 * Les trois certificats en ligne 2027 (CDC §2.2) : 12 semaines, 2 séances d'1 h par semaine
 * sur Zoom, séances enregistrées. Formatrice : Aissata Aisha BELEM épouse SOULAMA.
 */
class ProgrammesDemoSeeder extends Seeder
{
    /** Prix de démonstration : à remplacer par le tarif réel (point ouvert n°13 du CDC). */
    private const DEMO_PRICE = 150000;

    public function run(SessionGenerator $generator, EnrollmentService $enrollments): void
    {
        $trainer = User::query()->where('email', 'formatrice@prime.test')->first();

        $common = [
            'tools' => ['Supports de chaque séance (PDF)', 'Enregistrements des 24 séances', 'Modèles et fiches pratiques', 'Groupe d’échange de la cohorte'],
            'prerequisites' => 'Aucun diplôme exigé. Une connexion Internet permettant de suivre une visioconférence Zoom et un ordinateur ou un téléphone.',
            'price' => self::DEMO_PRICE,
            'status' => ProgrammeStatus::Published,
            'is_featured' => true,
        ];

        $programmes = [
            [
                'programme' => [
                    'title' => 'Créer et faire agréer une mutuelle sociale',
                    'slug' => 'creer-et-faire-agreer-une-mutuelle-sociale',
                    'badge' => 'UEMOA',
                    'color' => '#6E5013',
                    'subtitle' => 'Repartez avec un dossier d’agrément complet, adossé à une étude de faisabilité et à des statuts conformes au règlement UEMOA.',
                    'sectors' => ['Mutualité sociale', 'Protection sociale'],
                    'compliance' => 'Conforme au règlement n°07/2009/CM/UEMOA',
                    'outcomes' => [
                        'Réaliser l’étude de faisabilité et calculer la cotisation d’équilibre',
                        'Rédiger des statuts et un règlement intérieur conformes UEMOA',
                        'Monter et déposer un dossier d’agrément complet',
                    ],
                    'weekly_content' => [
                        ['week' => '1', 'sessions' => 'Lun. 11 et mer. 13 janv.', 'theme' => 'La mutuelle sociale dans le règlement n°07/2009/CM/UEMOA'],
                        ['week' => '2', 'sessions' => 'Lun. 18 et mer. 20 janv.', 'theme' => 'Groupe cible, besoins et services couverts'],
                        ['week' => '3 à 5', 'sessions' => 'Janvier – février', 'theme' => 'Étude de faisabilité et cotisation d’équilibre'],
                        ['week' => '6 à 9', 'sessions' => 'Février – mars', 'theme' => 'Statuts, règlement intérieur et organes de gestion'],
                        ['week' => '10 à 12', 'sessions' => 'Mars – 2 avril', 'theme' => 'Dossier d’agrément, dépôt et validation finale'],
                    ],
                    'position' => 1,
                ],
                'cohort' => ['name' => 'Cohorte janvier 2027', 'starts_on' => '2027-01-11', 'ends_on' => '2027-04-02', 'enrollment_deadline' => '2027-01-08', 'short_code' => 'mutuelle-janv-2027', 'final_validation' => FinalValidation::Project],
                'slots' => [[1, '19:00', '20:00'], [3, '19:00', '20:00']],
            ],
            [
                'programme' => [
                    'title' => 'Comptabilité des mutuelles sociales : le Plan Comptable des Mutuelles Sociales (PCMS)',
                    'slug' => 'comptabilite-des-mutuelles-sociales-pcms',
                    'badge' => 'PCMS',
                    'color' => '#0A325D',
                    'subtitle' => 'Tenez une comptabilité conforme au PCMS et produisez des états financiers recevables par l’autorité de tutelle.',
                    'sectors' => ['Mutualité sociale'],
                    'compliance' => 'Plan Comptable des Mutuelles Sociales (PCMS) de l’UEMOA',
                    'outcomes' => [
                        'Tenir la comptabilité conformément au PCMS',
                        'Produire bilan, compte de résultat et annexe recevables par la tutelle',
                        'Repérer et corriger les erreurs d’imputation',
                    ],
                    'weekly_content' => [
                        ['week' => '1', 'sessions' => 'Lun. 22 et mer. 24 mars', 'theme' => 'Cadre comptable des mutuelles et structure du PCMS'],
                        ['week' => '2', 'sessions' => 'Lun. 29 et mer. 31 mars', 'theme' => 'Plan de comptes et règles d’imputation'],
                        ['week' => '3 à 9', 'sessions' => 'Avril – mai', 'theme' => 'Opérations courantes, cotisations, prestations, clôture'],
                        ['week' => '10 à 12', 'sessions' => 'Mai – 9 juin', 'theme' => 'États financiers, annexe, correction d’erreurs, validation finale'],
                    ],
                    'position' => 2,
                ],
                'cohort' => ['name' => 'Cohorte mars 2027', 'starts_on' => '2027-03-22', 'ends_on' => '2027-06-09', 'enrollment_deadline' => '2027-03-19', 'short_code' => 'pcms-mars-2027', 'final_validation' => FinalValidation::Assessment, 'final_min_score' => 60],
                'slots' => [[1, '19:00', '20:00'], [3, '19:00', '20:00']],
            ],
            [
                'programme' => [
                    'title' => 'Fondamentaux de la protection sociale et couverture sanitaire universelle',
                    'slug' => 'fondamentaux-protection-sociale-csu',
                    'badge' => 'UEMOA',
                    'color' => '#1F4E5F',
                    'subtitle' => 'Cartographiez le système de protection sociale de votre pays et dégagez ses priorités, avec 12 outils pratiques.',
                    'sectors' => ['Protection sociale et CSU'],
                    'compliance' => 'Conforme au règlement n°07/2009/CM/UEMOA',
                    'outcomes' => [
                        'Maîtriser le vocabulaire : assurance, assistance, services sociaux',
                        'Savoir qui est couvert et pourquoi',
                        'Cartographier le système de son pays et en dégager les priorités',
                    ],
                    'weekly_content' => [
                        ['week' => '1 à 3', 'sessions' => 'Mars – avril', 'theme' => 'Notions clés : assurance, assistance, services sociaux'],
                        ['week' => '4 à 7', 'sessions' => 'Avril – mai', 'theme' => 'Couverture sanitaire universelle : qui est couvert et pourquoi'],
                        ['week' => '8 à 12', 'sessions' => 'Mai – 10 juin', 'theme' => 'Cartographie nationale, priorités et validation finale'],
                    ],
                    'tools' => ['12 outils pratiques de diagnostic et de cartographie', 'Supports de chaque séance (PDF)', 'Enregistrements des 24 séances'],
                    'position' => 3,
                ],
                'cohort' => ['name' => 'Cohorte mars 2027', 'starts_on' => '2027-03-23', 'ends_on' => '2027-06-10', 'enrollment_deadline' => '2027-03-19', 'short_code' => 'csu-mars-2027', 'final_validation' => FinalValidation::Assessment, 'final_min_score' => 60],
                'slots' => [[2, '19:00', '20:00'], [4, '19:00', '20:00']],
            ],
        ];

        $pcms = null;
        foreach ($programmes as $def) {
            $programme = Programme::query()->updateOrCreate(
                ['slug' => $def['programme']['slug']],
                [...$common, ...$def['programme']],
            );
            if ($trainer) {
                $programme->instructors()->syncWithoutDetaching([$trainer->id]);
            }

            $cohort = Cohort::query()->firstOrNew(['short_code' => $def['cohort']['short_code']]);
            $cohort->fill([
                ...$def['cohort'],
                'programme_id' => $programme->id,
                'status' => CohortStatus::Open,
                'installment_plans' => ['full', 'half', 'three'],
                'min_attendance_percent' => 80, // règle annoncée : 80 % de présence + validation finale
                'recording_access_months' => 12,
                'allow_late_enrollment' => false,
                'meeting_url' => 'https://zoom.us/j/0000000000',
            ])->save();

            $cohort->slots()->delete();
            foreach ($def['slots'] as [$day, $start, $end]) {
                $cohort->slots()->create(['weekday' => $day, 'starts_at' => $start, 'ends_at' => $end]);
            }
            $generator->generate($cohort->fresh());

            if ($def['programme']['badge'] === 'PCMS') {
                $pcms = $cohort;
            }
        }

        $learner = User::query()->where('email', 'apprenant@prime.test')->first();
        if ($learner && $pcms) {
            $enrollments->enroll($pcms, $learner, EnrollmentSource::Qr);
        }
    }
}
