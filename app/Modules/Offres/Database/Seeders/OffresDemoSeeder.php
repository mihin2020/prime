<?php

declare(strict_types=1);

namespace App\Modules\Offres\Database\Seeders;

use App\Modules\Offres\Actions\RecordFormulaVersion;
use App\Modules\Offres\Models\DiscountRule;
use App\Modules\Offres\Models\Formula;
use App\Modules\Offres\Models\OfferItem;
use App\Modules\Offres\Models\Sector;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration du module Offres (CDC §2.2, lignes 262-332) :
 * secteurs servis, catalogue pharmacies 2027 et ses formules, offres pour les mutuelles,
 * remise de 10 % dès 3 établissements. Rejouable sans doublon (clé : slug).
 */
class OffresDemoSeeder extends Seeder
{
    private const CONDITIONS_PHARMA = 'Prix hors taxes pour une officine de 12 personnes au plus. Sessions inter-structures à prix réduit. Paiement 50 % à la commande, 50 % à la fin, par Orange Money ou virement. Frais de salle, de repas et de déplacement en sus.';

    public function run(): void
    {
        $sectors = $this->sectors();
        $items = $this->items($sectors);
        $this->formulas($sectors, $items);

        DiscountRule::query()->updateOrCreate(
            ['name' => 'Réseau de pharmacies : 10 % dès 3 établissements'],
            [
                'scope' => 'sector',
                'offer_sector_id' => $sectors['pharmacies']->id,
                'offer_formula_id' => null,
                'type' => 'volume',
                'threshold' => 3,
                'percent' => 10,
                'is_active' => true,
            ],
        );
    }

    /** @return array<string, Sector> */
    private function sectors(): array
    {
        $rows = [
            'mutuelles' => ['Mutuelles sociales et unions', 'mutuelles-sociales', 'users', 'Élus, gérants, gestionnaires, comptables et porteurs de projets de mutuelle : création, agrément, gouvernance, comptabilité PCMS, formation des élus et des agents.'],
            'protection' => ['Protection sociale et CSU', 'protection-sociale-csu', 'shield', 'Ministères, caisses de sécurité sociale, organismes de gestion de l’AMU, ONG, partenaires techniques et financiers, étudiants : formations intra, appui à la cartographie du système et à ses priorités.'],
            'pharmacies' => ['Pharmacies et structures de santé', 'pharmacies-sante', 'heart-pulse', 'Titulaires, assistants, préparateurs, caissiers et personnel d’accueil : diagnostic 360°, accueil et relation patient, AMU et tiers payant, visites mystère, charte d’accueil.'],
            'entreprises' => ['Entreprises et organisations', 'entreprises-organisations', 'briefcase', 'Directions, RH, managers et équipes : relations humaines, cohésion d’équipe, team building, coaching et leadership.'],
            'particuliers' => ['Particuliers', 'particuliers', 'user', 'Professionnels en reconversion ou en montée en compétence : achat individuel de certificats et de modules en autonomie.'],
        ];

        $sectors = [];
        $position = 0;
        foreach ($rows as $key => [$name, $slug, $icon, $description]) {
            $sectors[$key] = Sector::query()->updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'icon' => $icon,
                'description' => $description,
                'position' => $position++,
                'status' => 'published',
                'seo_title' => $name.' · PRIME RISE ACADEMY',
                'seo_description' => $description,
            ]);
        }

        return $sectors;
    }

    /**
     * @param  array<string, Sector>  $sectors
     * @return array<string, OfferItem>
     */
    private function items(array $sectors): array
    {
        $faqDiag = [
            ['question' => 'Le diagnostic perturbe-t-il le service ?', 'answer' => 'Non. L’observation est discrète et les entretiens sont planifiés en dehors des heures de forte affluence.'],
            ['question' => 'Les réponses de l’équipe sont-elles anonymes ?', 'answer' => 'Oui. Les questionnaires sont anonymes et les résultats ne sont présentés qu’à partir de 5 réponses.'],
        ];

        $rows = [
            // 01 à 09 : catalogue pharmacies 2027 (prix « à partir de », HT)
            'diagnostic-360' => [
                'type' => 'diagnostic', 'title' => 'Diagnostic Pharmacie 360°', 'slug' => 'diagnostic-pharmacie-360',
                'summary' => 'Un état des lieux pour identifier les forces, les difficultés et les axes d’amélioration de votre pharmacie.',
                'objective' => 'Identifier les forces, les difficultés et les axes d’amélioration de l’officine, puis bâtir un plan d’amélioration réaliste.',
                'contents' => ['Qualité de l’accueil et de la relation patient', 'Communication entre les collaborateurs', 'Esprit d’équipe et cohésion', 'Situations difficiles et réclamations', 'Motivation et engagement du personnel', 'Qualité du management et du leadership'],
                'steps' => [
                    ['title' => 'Observation', 'text' => 'Au comptoir, aux heures normales et de forte affluence.'],
                    ['title' => 'Entretiens', 'text' => 'Avec le titulaire et chaque collaborateur, en toute confidentialité.'],
                    ['title' => 'Questionnaires anonymes', 'text' => 'Remplis sur téléphone par l’équipe, résultats à partir de 5 réponses.'],
                    ['title' => 'Restitution', 'text' => 'Rapport, recommandations et plan d’amélioration remis dans votre espace.'],
                ],
                'format' => '3 à 5 jours : observation, entretiens, questionnaires', 'deliverable' => 'Rapport, recommandations, plan d’amélioration',
                'audience' => 'Toute l’équipe', 'unit' => 'flat', 'unit_quantity' => 1, 'base_price' => 250000, 'price_display' => 'from', 'faq' => $faqDiag, 'is_featured' => true,
                'sectors' => ['pharmacies'],
            ],
            'accueil' => [
                'type' => 'training', 'title' => 'Excellence de l’accueil et relation patient', 'slug' => 'excellence-accueil-relation-patient',
                'summary' => 'Une équipe orientée patient : accueil, écoute, gestion de l’attente et des situations délicates au comptoir.',
                'objective' => 'Installer des pratiques d’accueil homogènes et chaleureuses dans toute l’équipe.',
                'contents' => ['Les premières secondes de l’accueil', 'Écoute active et reformulation', 'Gestion de l’attente et de l’affluence', 'Patients mécontents et réclamations'],
                'format' => '2 à 4 jours, ou modules de 3 h', 'deliverable' => 'Équipe orientée patient ; attestation',
                'audience' => 'Assistants, préparateurs, caissiers, personnel d’accueil', 'unit' => 'day', 'unit_quantity' => 1, 'base_price' => 300000, 'price_display' => 'from', 'is_featured' => true,
                'sectors' => ['pharmacies'],
            ],
            'team-building' => [
                'type' => 'team_building', 'title' => 'Team building « Cohésion et esprit d’équipe »', 'slug' => 'team-building-cohesion',
                'summary' => 'Renforcer les liens pour une équipe soudée et solidaire.',
                'objective' => 'Améliorer la collaboration et réduire les tensions au sein de l’équipe.',
                'contents' => ['Jeux coopératifs et mises en situation', 'Communication et confiance', 'Engagements collectifs'],
                'format' => '1 journée ou 2 demi-journées', 'deliverable' => 'Meilleure collaboration',
                'audience' => 'Toute l’équipe', 'unit' => 'day', 'unit_quantity' => 1, 'base_price' => 400000, 'price_display' => 'from',
                'sectors' => ['pharmacies', 'entreprises'],
            ],
            'coaching' => [
                'type' => 'coaching', 'title' => 'Coaching individuel et professionnel', 'slug' => 'coaching-individuel-professionnel',
                'summary' => 'Révéler le potentiel de chaque collaborateur et responsable.',
                'objective' => 'Accompagner une personne vers ses objectifs professionnels avec un plan de développement.',
                'contents' => ['Clarification des objectifs', 'Forces et axes de progrès', 'Plan d’action et suivi'],
                'format' => '6 séances d’1 h', 'deliverable' => 'Plan de développement',
                'audience' => 'Titulaires, responsables, collaborateurs', 'unit' => 'cycle', 'unit_quantity' => 1, 'base_price' => 180000, 'price_display' => 'from', 'is_featured' => true,
                'sectors' => ['pharmacies', 'entreprises', 'particuliers'],
            ],
            'amu' => [
                'type' => 'training', 'title' => 'Pharmacie et protection sociale (AMU)', 'slug' => 'pharmacie-protection-sociale-amu',
                'summary' => 'Bien accueillir les assurés et sécuriser le tiers payant.',
                'objective' => 'Maîtriser les règles de l’assurance maladie universelle et du tiers payant au comptoir.',
                'contents' => ['L’AMU et ses bénéficiaires', 'Contrôle des droits et pièces justificatives', 'Tiers payant : erreurs fréquentes et rejets'],
                'format' => '1 à 2 jours', 'deliverable' => 'Fiche réflexe du comptoir',
                'audience' => 'Titulaires, assistants, caissiers', 'unit' => 'day', 'unit_quantity' => 1, 'base_price' => 300000, 'price_display' => 'from',
                'sectors' => ['pharmacies', 'protection'],
            ],
            'visite-mystere' => [
                'type' => 'mystery_visit', 'title' => 'Visite mystère « Patient mystère »', 'slug' => 'visite-mystere-patient-mystere',
                'summary' => 'L’accueil tel que les patients le vivent, mesuré avant et après.',
                'objective' => 'Mesurer objectivement la qualité de l’accueil avant et après l’accompagnement.',
                'contents' => ['Grille d’observation standardisée', 'Visites avant et après', 'Score d’accueil et comparaison'],
                'format' => '3 à 5 visites, avant et après', 'deliverable' => 'Score d’accueil',
                'audience' => 'Officine', 'unit' => 'visit', 'unit_quantity' => 3, 'base_price' => 150000, 'price_display' => 'from',
                'sectors' => ['pharmacies'],
            ],
            'leadership' => [
                'type' => 'programme', 'title' => 'Programme Leadership du titulaire', 'slug' => 'programme-leadership-titulaire',
                'summary' => 'Ateliers et coaching pour piloter l’équipe et l’officine avec méthode.',
                'objective' => 'Doter le titulaire d’un plan de management et de pratiques de leadership.',
                'contents' => ['Rôle et posture du titulaire', 'Déléguer et suivre', 'Conduire les entretiens', 'Plan de management'],
                'format' => '4 ateliers de 3 h + 2 coachings', 'deliverable' => 'Plan de management',
                'audience' => 'Titulaires', 'unit' => 'participant', 'unit_quantity' => 1, 'base_price' => 450000, 'price_display' => 'from',
                'sectors' => ['pharmacies'],
            ],
            'charte' => [
                'type' => 'workshop', 'title' => 'Charte d’accueil et standards de service', 'slug' => 'charte-accueil-standards-service',
                'summary' => 'Co-construire avec l’équipe les engagements d’accueil de l’officine.',
                'objective' => 'Formaliser des standards de service partagés et signés par toute l’équipe.',
                'contents' => ['Atelier de co-construction', 'Rédaction des standards', 'Signature et affichage'],
                'format' => '2 ateliers de 3 h', 'deliverable' => 'Charte signée',
                'audience' => 'Toute l’équipe', 'unit' => 'flat', 'unit_quantity' => 1, 'base_price' => 200000, 'price_display' => 'from',
                'sectors' => ['pharmacies'],
            ],
            'formation-en-ligne' => [
                'type' => 'training', 'title' => 'Formation en ligne sur l’accueil patient', 'slug' => 'formation-en-ligne-accueil-patient',
                'summary' => 'Séances en direct pour se former à l’accueil patient sans quitter l’officine.',
                'objective' => 'Acquérir les fondamentaux de l’accueil patient et obtenir un certificat.',
                'contents' => ['Accueil et posture', 'Communication avec le patient', 'Cas pratiques au comptoir'],
                'format' => 'Séances en direct', 'deliverable' => 'Certificat',
                'audience' => 'Tout collaborateur d’officine', 'unit' => 'participant', 'unit_quantity' => 1, 'base_price' => 100000, 'price_display' => 'exact',
                'sectors' => ['pharmacies', 'particuliers'],
            ],
            // Mutuelles sociales : sur devis
            'diag-mutuelle' => [
                'type' => 'diagnostic', 'title' => 'Diagnostic de la mutuelle', 'slug' => 'diagnostic-mutuelle',
                'summary' => 'Faire le point sur l’organisation, la gouvernance et les comptes de la mutuelle.',
                'objective' => 'Établir un état des lieux de la mutuelle et un plan d’amélioration priorisé.',
                'contents' => ['Revue de la gouvernance', 'Revue comptable selon le PCMS', 'Plan d’amélioration'],
                'format' => 'Sur site et à distance', 'deliverable' => 'Rapport de diagnostic et plan d’amélioration',
                'audience' => 'Élus et gérants de mutuelle', 'unit' => 'flat', 'unit_quantity' => 1, 'base_price' => null, 'price_display' => 'quote', 'is_featured' => true,
                'sectors' => ['mutuelles'],
            ],
            'agrement' => [
                'type' => 'support', 'title' => 'Accompagnement à l’agrément', 'slug' => 'accompagnement-agrement',
                'summary' => 'Appui aux projets de mutuelle jusqu’au dépôt d’un dossier d’agrément complet, conforme au règlement n°07/2009/CM/UEMOA.',
                'objective' => 'Déposer un dossier d’agrément complet et conforme.',
                'contents' => ['Étude de faisabilité et cotisation d’équilibre', 'Statuts et règlement intérieur', 'Revue du dossier d’agrément', 'Suivi jusqu’au dépôt'],
                'format' => 'Sur mesure', 'deliverable' => 'Dossier d’agrément complet',
                'audience' => 'Porteurs de projets de mutuelle', 'unit' => 'flat', 'unit_quantity' => 1, 'base_price' => null, 'price_display' => 'quote',
                'sectors' => ['mutuelles'],
            ],
            'elus-agents' => [
                'type' => 'training', 'title' => 'Formation des élus et agents', 'slug' => 'formation-elus-agents',
                'summary' => 'Modules au choix pour les élus et les agents d’une mutuelle en activité, en ligne ou sur site.',
                'objective' => 'Renforcer les compétences de gouvernance et de gestion des élus et des agents.',
                'contents' => ['Rôles et responsabilités des élus', 'Gestion des adhérents et des cotisations', 'Comptabilité PCMS pour non-comptables'],
                'format' => 'En ligne ou sur site', 'deliverable' => 'Attestations',
                'audience' => 'Élus, gérants, agents', 'unit' => 'session', 'unit_quantity' => 1, 'base_price' => null, 'price_display' => 'quote',
                'sectors' => ['mutuelles'],
            ],
            'cartographie' => [
                'type' => 'support', 'title' => 'Appui à la cartographie et aux priorités', 'slug' => 'appui-cartographie-priorites',
                'summary' => 'Cartographier le système de protection sociale d’un pays et en dégager les priorités.',
                'objective' => 'Disposer d’une cartographie partagée du système et d’une liste de priorités argumentée.',
                'contents' => ['Revue documentaire', 'Ateliers avec les parties prenantes', 'Cartographie et priorités'],
                'format' => 'Ateliers et revue documentaire', 'deliverable' => 'Cartographie du système',
                'audience' => 'Ministères, caisses, ONG, partenaires', 'unit' => 'flat', 'unit_quantity' => 1, 'base_price' => null, 'price_display' => 'quote',
                'sectors' => ['protection'],
            ],
        ];

        $items = [];
        $position = 0;
        foreach ($rows as $key => $row) {
            $sectorKeys = $row['sectors'];
            unset($row['sectors']);
            $row += ['steps' => null, 'faq' => null, 'is_featured' => false];
            $item = OfferItem::query()->updateOrCreate(['slug' => $row['slug']], [...$row, 'status' => 'published', 'position' => $position++]);
            $item->sectors()->sync(array_map(fn (string $k) => $sectors[$k]->id, $sectorKeys));
            $items[$key] = $item;
        }

        return $items;
    }

    /**
     * @param  array<string, Sector>  $sectors
     * @param  array<string, OfferItem>  $items
     */
    private function formulas(array $sectors, array $items): void
    {
        $rows = [
            [
                'sectors' => ['pharmacies'], 'name' => 'Découverte', 'slug' => 'pharmacies-decouverte', 'badge' => '1 à 2 semaines',
                'audience' => 'Petite officine, premier résultat rapide.', 'duration' => '1 à 2 semaines',
                'description' => 'Un premier pas concret : un regard extérieur sur l’accueil et une journée de formation de toute l’équipe.',
                'pricing_mode' => 'flat_options', 'price' => 350000, 'price_display' => 'from', 'installments' => ['full', 'half'], 'is_featured' => false,
                'compose' => [['accueil', 'included', 1, null], ['charte', 'option', 1, null], ['visite-mystere', 'option', 1, null]],
            ],
            [
                'sectors' => ['pharmacies'], 'name' => 'Essentiel', 'slug' => 'pharmacies-essentiel', 'badge' => '3 mois',
                'audience' => 'Amélioration durable de l’accueil.', 'duration' => '3 mois',
                'description' => 'Diagnostic complet, formation de l’équipe à l’accueil et charte de service, avec un suivi à 3 mois.',
                'pricing_mode' => 'flat_options', 'price' => 1400000, 'price_display' => 'from', 'installments' => ['full', 'half'], 'is_featured' => true,
                'compose' => [['diagnostic-360', 'included', 1, null], ['accueil', 'included', 2, null], ['charte', 'included', 1, null], ['amu', 'option', 1, 280000], ['formation-en-ligne', 'option', 1, null]],
            ],
            [
                'sectors' => ['pharmacies'], 'name' => 'Excellence', 'slug' => 'pharmacies-excellence', 'badge' => 'La plus complète',
                'audience' => 'Grande officine, groupement ou réseau.', 'duration' => '6 mois · paiement en 3 fois',
                'description' => 'Tout Essentiel, plus les visites mystère, le team building, le coaching et le volet protection sociale, avec un suivi à 6 mois.',
                'pricing_mode' => 'flat_options', 'price' => 2500000, 'price_display' => 'from', 'installments' => ['three', 'half'], 'is_featured' => true,
                'compose' => [['diagnostic-360', 'included', 1, null], ['accueil', 'included', 3, null], ['charte', 'included', 1, null], ['visite-mystere', 'included', 2, null], ['team-building', 'included', 1, null], ['coaching', 'included', 1, null], ['amu', 'included', 1, null], ['leadership', 'option', 1, 400000]],
            ],
            [
                'sectors' => ['mutuelles'], 'name' => 'Diagnostic de la mutuelle', 'slug' => 'mutuelles-diagnostic', 'badge' => 'Diagnostic',
                'audience' => 'Faire le point sur l’organisation et les comptes.', 'duration' => 'Selon la taille de la mutuelle',
                'pricing_mode' => 'quote', 'price' => null, 'price_display' => 'quote', 'installments' => ['half'], 'is_featured' => true,
                'compose' => [['diag-mutuelle', 'included', 1, null], ['elus-agents', 'option', 1, null]],
            ],
            [
                'sectors' => ['mutuelles'], 'name' => 'Accompagnement à l’agrément', 'slug' => 'mutuelles-accompagnement-agrement', 'badge' => 'Agrément',
                'audience' => 'Pour les projets de mutuelle.', 'duration' => 'Jusqu’au dépôt du dossier',
                'pricing_mode' => 'quote', 'price' => null, 'price_display' => 'quote', 'installments' => ['half', 'three'], 'is_featured' => false,
                'compose' => [['agrement', 'included', 1, null], ['diag-mutuelle', 'option', 1, null]],
            ],
            [
                'sectors' => ['mutuelles'], 'name' => 'Formation des élus et agents', 'slug' => 'mutuelles-formation-elus-agents', 'badge' => 'Équipe',
                'audience' => 'Pour une mutuelle en activité.', 'duration' => 'Sur mesure',
                'pricing_mode' => 'quote', 'price' => null, 'price_display' => 'quote', 'installments' => ['full'], 'is_featured' => false,
                'compose' => [['elus-agents', 'included', 1, null]],
            ],
            [
                'sectors' => ['particuliers'], 'name' => 'Accueil patient en ligne · inscription individuelle', 'slug' => 'particuliers-accueil-patient-en-ligne', 'badge' => 'En ligne',
                'audience' => 'Professionnels de santé qui se forment à titre personnel.', 'duration' => 'Séances en direct',
                'pricing_mode' => 'per_participant', 'price' => 100000, 'price_display' => 'exact', 'installments' => ['full'], 'is_featured' => false,
                'compose' => [['formation-en-ligne', 'included', 1, null]],
            ],
        ];

        $versions = app(RecordFormulaVersion::class);
        foreach ($rows as $position => $row) {
            $formula = Formula::query()->updateOrCreate(['slug' => $row['slug']], [
                'name' => $row['name'],
                'badge' => $row['badge'],
                'audience' => $row['audience'],
                'duration' => $row['duration'],
                'description' => $row['description'] ?? null,
                'pricing_mode' => $row['pricing_mode'],
                'price' => $row['price'],
                'price_display' => $row['price_display'],
                'show_details' => true,
                'installments' => $row['installments'],
                'conditions' => in_array('pharmacies', $row['sectors'], true) ? self::CONDITIONS_PHARMA : 'Frais de salle, de repas et de déplacement en sus. Paiement par Orange Money ou virement.',
                'status' => 'published',
                'is_featured' => $row['is_featured'],
                'position' => $position,
            ]);
            $formula->sectors()->sync(array_map(fn (string $k) => $sectors[$k]->id, $row['sectors']));

            $keep = [];
            foreach ($row['compose'] as $i => [$key, $kind, $quantity, $optionPrice]) {
                $keep[] = $items[$key]->id;
                $formula->formulaItems()->updateOrCreate(['offer_item_id' => $items[$key]->id], [
                    'kind' => $kind, 'quantity' => $quantity, 'option_price' => $optionPrice, 'position' => $i,
                ]);
            }
            $formula->formulaItems()->whereNotIn('offer_item_id', $keep)->delete();
            $versions->handle($formula);
        }
    }
}
