<?php

declare(strict_types=1);

namespace App\Modules\Crm\Database\Seeders;

use App\Models\User;
use App\Modules\Crm\Enums\OpportunityStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Opportunity;
use App\Modules\Crm\Models\Organization;
use App\Modules\Crm\Models\Quote;
use App\Modules\Crm\Services\QuoteDecisionService;
use App\Modules\Crm\Services\QuoteService;
use Illuminate\Database\Seeder;

/** Données de démonstration : 4 organisations, 6 opportunités, 2 devis et 1 mission. */
class CrmDemoSeeder extends Seeder
{
    public function run(QuoteService $quotes, QuoteDecisionService $decisions): void
    {
        if (Organization::query()->exists()) {
            return;
        }
        $orgUser = User::query()->where('email', 'organisation@prime.test')->first();

        $data = [
            ['Mutuelle Wend-Panga', 'mutual', 'Protection sociale', 'Ouagadougou', 'Salimata Ouédraogo', 'Présidente du conseil', '+226 70 11 22 33', 'contact@wend-panga.example'],
            ['Pharmacie du Progrès', 'health', 'Santé et pharmacie', 'Bobo-Dioulasso', 'Dr Ibrahim Traoré', 'Pharmacien titulaire', '+226 76 44 55 66', 'progres.pharma@example.com'],
            ['Direction de la protection sociale du Centre', 'social_protection', 'Organisme de protection sociale', 'Ouagadougou', 'Mariam Zongo', 'Directrice adjointe', '+226 25 30 40 50', 'dps.centre@example.com'],
            ['Faso Distribution SARL', 'company', 'Commerce et distribution', 'Koudougou', 'Paul Kaboré', 'Responsable administratif et financier', '+226 78 90 12 34', 'raf@faso-distribution.example'],
        ];
        $orgs = [];
        foreach ($data as $i => [$name, $type, $sector, $city, $contact, $role, $phone, $email]) {
            $org = Organization::query()->create([
                'name' => $name, 'type' => $type, 'sector' => $sector, 'city' => $city, 'phone' => $phone, 'email' => $email,
                'user_id' => $i === 0 ? $orgUser?->id : null,
            ]);
            Contact::query()->create(['organization_id' => $org->id, 'name' => $contact, 'role' => $role, 'phone' => $phone, 'email' => $email, 'is_primary' => true]);
            $orgs[] = $org;
        }

        $rows = [
            [0, 'Formation des gestionnaires de la mutuelle', OpportunityStatus::Won, 24, 1800000],
            [1, 'Accompagnement de l’officine : tiers payant', OpportunityStatus::QuoteSent, 6, 950000],
            [2, 'Renforcement des capacités des agents', OpportunityStatus::MeetingPlanned, 40, 3200000],
            [3, 'Certificat en comptabilité pour l’équipe finance', OpportunityStatus::Contacted, 8, 1200000],
            [0, 'Formation des élus de la mutuelle', OpportunityStatus::New, 15, null],
            [3, 'Coaching de l’équipe commerciale', OpportunityStatus::Lost, 12, 800000],
        ];
        $opps = [];
        foreach ($rows as [$o, $title, $status, $participants, $amount]) {
            $opps[] = Opportunity::query()->create([
                'organization_id' => $orgs[$o]->id, 'title' => $title, 'status' => $status === OpportunityStatus::Won ? OpportunityStatus::QuoteSent : $status,
                'source' => ['site', 'whatsapp', 'recommandation', 'salon'][$o % 4], 'participants' => $participants, 'amount_estimate' => $amount,
                'lost_reason' => $status === OpportunityStatus::Lost ? 'Budget reporté à l’exercice suivant' : null,
                'closed_at' => $status === OpportunityStatus::Lost ? now()->subDays(5) : null,
                'meeting_at' => $status === OpportunityStatus::MeetingPlanned ? now()->addDays(3)->setTime(10, 0) : null,
            ]);
            end($opps)->interactions()->create(['kind' => 'note', 'body' => 'Opportunité enregistrée.', 'occurred_at' => now()->subDays(10)]);
        }
        $opps[3]->tasks()->create(['title' => 'Relancer pour fixer l’entretien de cadrage', 'due_on' => now()->addDays(2)->toDateString()]);

        // Devis envoyé (pharmacie).
        $sent = $quotes->create($orgs[1], $opps[1], [
            'title' => 'Accompagnement tiers payant', 'terms' => 'Paiement : 50 % à la commande, solde à la livraison.',
            'lines' => [
                ['description' => 'Diagnostic du circuit de facturation du tiers payant', 'quantity' => 2, 'unit_price' => 150000, 'discount_percent' => 0],
                ['description' => 'Formation de l’équipe officinale (journée)', 'quantity' => 3, 'unit_price' => 200000, 'discount_percent' => 10],
            ],
        ]);
        $quotes->markSent($sent);

        // Devis accepté (mutuelle).
        $accepted = $quotes->create($orgs[0], $opps[0], [
            'title' => 'Formation des gestionnaires', 'terms' => 'Paiement : 50 % à la commande, solde à la livraison.',
            'lines' => [['description' => 'Programme de formation en gestion mutualiste (24 participants)', 'quantity' => 24, 'unit_price' => 75000, 'discount_percent' => 0]],
        ]);
        $quotes->markSent($accepted);
        $decisions->accept(Quote::query()->findOrFail($accepted->id), 'Salimata Ouédraogo', '127.0.0.1');
    }
}
