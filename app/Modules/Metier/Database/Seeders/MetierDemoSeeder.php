<?php

declare(strict_types=1);

namespace App\Modules\Metier\Database\Seeders;

use App\Models\User;
use App\Modules\Metier\Enums\DiagnosticStatus;
use App\Modules\Metier\Enums\ProgramKind;
use App\Modules\Metier\Enums\SurveyStatus;
use App\Modules\Metier\Enums\VisitStatus;
use App\Modules\Metier\Models\Charter;
use App\Modules\Metier\Models\CoachingProgram;
use App\Modules\Metier\Models\Diagnostic;
use App\Modules\Metier\Models\DiagnosticTemplate;
use App\Modules\Metier\Models\ImpactIndicator;
use App\Modules\Metier\Models\MysteryGrid;
use App\Modules\Metier\Models\MysteryVisit;
use App\Modules\Metier\Models\OnsiteSession;
use App\Modules\Metier\Models\Survey;
use App\Modules\Metier\Services\ScoreCalculator;
use Illuminate\Database\Seeder;

/** Données de démonstration : pharmacie fictive « Pharmacie du Faso » (diagnostic, visite mystère, coaching, charte, enquête). */
class MetierDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (DiagnosticTemplate::query()->exists()) {
            return;
        }
        $coach = User::query()->where('email', 'formatrice@prime.test')->first() ?? User::query()->first();

        $this->diagnostic();
        $this->mystery($coach);
        $this->coaching($coach);
        $this->charter();
        $this->survey();

        OnsiteSession::query()->create([
            'title' => 'Atelier accueil et conseil au comptoir', 'kind' => 'team_building', 'location' => 'Ouagadougou, salle partenaire',
            'starts_at' => now()->addWeeks(2)->setTime(9, 0), 'ends_at' => now()->addWeeks(2)->setTime(16, 0), 'capacity' => 20,
            'facilitator' => 'Aissata Aisha BELEM épouse SOULAMA', 'agenda' => "09h00 Accueil et brise-glace\n10h00 Jeux de rôle au comptoir\n13h00 Déjeuner\n14h00 Défi d’équipe et engagements",
        ]);
    }

    private function diagnostic(): void
    {
        $dims = [
            ['key' => 'accueil', 'label' => 'Accueil et relation patient', 'weight' => 2, 'criteria' => [['key' => 'a1', 'label' => 'Le patient est salué et orienté dès son entrée'], ['key' => 'a2', 'label' => 'L’attente est maîtrisée et expliquée']]],
            ['key' => 'conseil', 'label' => 'Conseil pharmaceutique', 'weight' => 3, 'criteria' => [['key' => 'c1', 'label' => 'Les posologies sont expliquées clairement'], ['key' => 'c2', 'label' => 'Le conseil est adapté à chaque patient'], ['key' => 'c3', 'label' => 'Les interactions sont vérifiées']]],
            ['key' => 'gestion', 'label' => 'Gestion du stock et des ordonnances', 'weight' => 2, 'criteria' => [['key' => 'g1', 'label' => 'Les ruptures de stock sont rares'], ['key' => 'g2', 'label' => 'Les ordonnances sont traitées sans erreur']]],
            ['key' => 'equipe', 'label' => 'Management et esprit d’équipe', 'weight' => 1, 'criteria' => [['key' => 'e1', 'label' => 'Les rôles sont clairs'], ['key' => 'e2', 'label' => 'Les réunions d’équipe sont régulières']]],
        ];
        $open = ['Quel est le point fort principal de la pharmacie ?', 'Quelle amélioration apporterait le plus à vos patients ?'];
        $tpl = DiagnosticTemplate::query()->create(['name' => 'Pharmacie', 'sector' => 'Santé — officine', 'description' => 'Diagnostic 360° d’une officine : accueil, conseil, gestion, management.', 'dimensions' => $dims, 'open_questions' => $open]);
        $d = Diagnostic::query()->create([
            'template_id' => $tpl->id, 'title' => 'Diagnostic 360° — Pharmacie du Faso', 'client_name' => 'Pharmacie du Faso',
            'template_snapshot' => ['name' => 'Pharmacie', 'dimensions' => $dims, 'open_questions' => $open], 'status' => DiagnosticStatus::Collecting,
        ]);
        $sets = [
            ['internal', 'Responsable', ['a1' => 5, 'a2' => 4, 'c1' => 5, 'c2' => 4, 'c3' => 5, 'g1' => 3, 'g2' => 4, 'e1' => 4, 'e2' => 3], ['Le sérieux du conseil.', 'Réduire l’attente aux heures de pointe.']],
            ['internal', 'Préparatrice', ['a1' => 4, 'a2' => 3, 'c1' => 4, 'c2' => 4, 'c3' => 4, 'g1' => 3, 'g2' => 4, 'e1' => 3, 'e2' => 2], ['Une équipe soudée.', 'Mieux organiser les réunions.']],
            ['external', 'Patient fidèle', ['a1' => 3, 'a2' => 2, 'c1' => 4, 'c2' => 3, 'c3' => 3, 'g1' => 2, 'g2' => 4, 'e1' => 3, 'e2' => 3], ['Le pharmacien prend le temps d’expliquer.', 'Moins d’attente.']],
            ['external', 'Fournisseur', ['a1' => 4, 'a2' => 3, 'c1' => 4, 'c2' => 4, 'c3' => 4, 'g1' => 3, 'g2' => 3, 'e1' => 4, 'e2' => 3], ['Paiement ponctuel.', 'Commandes plus régulières.']],
        ];
        foreach ($sets as [$kind, $name, $scores, $answers]) {
            $d->evaluators()->create(['name' => $name, 'kind' => $kind, 'responded_at' => now()]);
            $d->responses()->create(['kind' => $kind, 'scores' => $scores, 'answers' => $answers]);
        }
        $d->load('responses');
        $d->update(['status' => DiagnosticStatus::Completed, 'completed_at' => now(), 'recommendations' => ScoreCalculator::recommendations(ScoreCalculator::diagnostic($d->template_snapshot, $d->responses))]);
    }

    private function mystery(?User $evaluator): void
    {
        $crit = fn (string $p, array $labels) => collect($labels)->map(fn ($l, $i) => ['key' => $p.($i + 1), 'label' => $l, 'weight' => 1, 'proof' => false])->all();
        $sections = [
            ['key' => 'accueil', 'label' => 'Accueil', 'weight' => 2, 'criteria' => $crit('ac', ['Salutation dans les 30 secondes', 'Sourire et écoute', 'Tenue du personnel'])],
            ['key' => 'attente', 'label' => 'Temps d’attente', 'weight' => 1, 'criteria' => $crit('at', ['Attente inférieure à 5 minutes', 'Information en cas d’attente longue'])],
            ['key' => 'conseil', 'label' => 'Conseil', 'weight' => 3, 'criteria' => $crit('co', ['Questions sur les symptômes et allergies', 'Posologie expliquée', 'Proposition d’une alternative moins chère'])],
            ['key' => 'confidentialite', 'label' => 'Confidentialité', 'weight' => 2, 'criteria' => $crit('cf', ['Échange discret au comptoir', 'Ordonnance non lisible par les autres clients'])],
            ['key' => 'proprete', 'label' => 'Propreté', 'weight' => 1, 'criteria' => $crit('pr', ['Comptoir et sol propres', 'Rayons rangés'])],
        ];
        $grid = MysteryGrid::query()->create(['name' => 'Pharmacies — parcours patient', 'sector' => 'Santé — officine', 'sections' => $sections]);
        $notes = ['ac1' => 4, 'ac2' => 5, 'ac3' => 5, 'at1' => 3, 'at2' => 2, 'co1' => 4, 'co2' => 5, 'co3' => 3, 'cf1' => 3, 'cf2' => 4, 'pr1' => 5, 'pr2' => 4];
        $answers = collect($notes)->map(fn ($n) => ['note' => $n, 'comment' => $n <= 3 ? 'À améliorer.' : null])->all();
        $score = ScoreCalculator::mystery($sections, $answers);
        MysteryVisit::query()->create([
            'grid_id' => $grid->id, 'site_name' => 'Pharmacie du Faso — Ouaga 2000', 'site_address' => 'Avenue Kwame N’Krumah, Ouagadougou', 'visit_date' => now()->subWeeks(2)->toDateString(),
            'evaluator_id' => $evaluator?->id, 'status' => VisitStatus::Submitted, 'grid_snapshot' => ['name' => $grid->name, 'sections' => $sections], 'answers' => $answers,
            'general_comment' => 'Équipe aimable ; l’attente et la discrétion au comptoir sont à travailler.', 'score_global' => $score['global'], 'section_scores' => $score['sections'], 'submitted_at' => now()->subWeeks(2),
        ]);
    }

    private function coaching(?User $coach): void
    {
        $p = CoachingProgram::query()->create([
            'kind' => ProgramKind::Individual, 'title' => 'Coaching de la responsable d’officine', 'coach_user_id' => $coach?->id, 'coachee_name' => 'Mariam Ouédraogo',
            'objectives' => "Déléguer davantage à l’équipe.\nAnimer une réunion hebdomadaire de 20 minutes.", 'planned_sessions' => 6, 'starts_on' => now()->subMonth()->toDateString(), 'status' => 'active',
        ]);
        $p->sessions()->create([
            'held_on' => now()->subWeeks(3)->toDateString(), 'duration_min' => 60, 'shared_summary' => 'Clarification des objectifs et des priorités du trimestre.',
            'coach_notes' => 'Très investie ; difficulté à lâcher prise sur la caisse.',
            'action_plan' => [['label' => 'Lister les tâches déléguables', 'due' => now()->subWeeks(2)->toDateString(), 'done' => true], ['label' => 'Fixer le créneau de réunion d’équipe', 'due' => now()->subWeek()->toDateString(), 'done' => false]],
        ]);
        $p->sessions()->create([
            'held_on' => now()->subWeek()->toDateString(), 'duration_min' => 75, 'shared_summary' => 'Premier bilan : réunion de 15 minutes tenue deux fois.',
            'coach_notes' => 'Progrès nets sur la délégation ; travailler le feedback.',
            'action_plan' => [['label' => 'Donner un retour positif à chaque membre', 'due' => now()->addWeek()->toDateString(), 'done' => false]],
        ]);
    }

    private function charter(): void
    {
        $blocks = [
            ['title' => 'Accueillir chaque patient', 'body' => 'Nous saluons chaque personne dans les 30 secondes et lui proposons de l’aide.'],
            ['title' => 'Respecter la confidentialité', 'body' => 'Les échanges se font à voix basse ; aucune ordonnance n’est lisible par un autre client.'],
            ['title' => 'Conseiller avec clarté', 'body' => 'Nous expliquons chaque posologie et vérifions les interactions avant la délivrance.'],
            ['title' => 'Informer sur l’attente', 'body' => 'Au-delà de 5 minutes, nous prévenons le patient du temps estimé.'],
        ];
        $c = Charter::query()->create(['title' => 'Charte d’accueil patient', 'sector' => 'Santé — officine', 'version' => 1, 'blocks' => $blocks]);
        $c->versions()->create(['version' => 1, 'blocks' => $blocks, 'note' => 'Version initiale']);
        $d = $c->distributions()->create(['version' => 1, 'organization_name' => 'Pharmacie du Faso']);
        $d->acknowledgements()->create(['name' => 'Mariam Ouédraogo', 'email' => 'mariam@pharmacie-faso.test', 'acknowledged_at' => now()->subDays(3)]);
    }

    private function survey(): void
    {
        $questions = [
            ['key' => 'q1', 'type' => 'rating', 'label' => 'Comment évaluez-vous l’accueil ?', 'required' => true],
            ['key' => 'q2', 'type' => 'rating', 'label' => 'Comment évaluez-vous le temps d’attente ?', 'required' => true],
            ['key' => 'q3', 'type' => 'choice', 'label' => 'Recommanderiez-vous cette pharmacie ?', 'options' => ['Oui', 'Peut-être', 'Non'], 'required' => false],
            ['key' => 'q4', 'type' => 'text', 'label' => 'Un commentaire pour nous aider à progresser ?', 'required' => false],
        ];
        $before = Survey::query()->create(['title' => 'Satisfaction patients — avant accompagnement', 'description' => 'Enquête anonyme de 2 minutes.', 'anonymous' => true, 'status' => SurveyStatus::Closed, 'questions' => $questions]);
        $after = Survey::query()->create(['title' => 'Satisfaction patients — après accompagnement', 'description' => 'Enquête anonyme de 2 minutes.', 'anonymous' => true, 'status' => SurveyStatus::Open, 'questions' => $questions, 'before_survey_id' => $before->id]);
        $fill = function (Survey $s, array $rows): void {
            foreach ($rows as [$q1, $q2, $q3, $q4]) {
                $s->responses()->create(['answers' => ['q1' => $q1, 'q2' => $q2, 'q3' => $q3] + ($q4 ? ['q4' => $q4] : [])]);
            }
        };
        $fill($before, [[3, 2, 'Peut-être', 'Trop d’attente.'], [4, 2, 'Oui', null], [3, 3, 'Peut-être', null], [2, 2, 'Non', 'Personne ne m’a salué.'], [4, 3, 'Oui', null]]);
        $fill($after, [[4, 4, 'Oui', 'Accueil bien meilleur.'], [5, 3, 'Oui', null], [4, 4, 'Oui', null], [4, 3, 'Peut-être', null], [5, 4, 'Oui', 'Merci à l’équipe.']]);

        $i = ImpactIndicator::query()->create(['name' => 'Taux de patients satisfaits', 'unit' => '%', 'baseline' => 52, 'target' => 85]);
        foreach ([['-3 months', 52], ['-2 months', 61], ['-1 month', 70], ['now', 76]] as [$when, $v]) {
            $i->measurements()->create(['measured_on' => now()->modify($when)->toDateString(), 'value' => $v]);
        }
    }
}
