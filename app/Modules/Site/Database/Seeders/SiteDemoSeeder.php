<?php

declare(strict_types=1);

namespace App\Modules\Site\Database\Seeders;

use App\Models\User;
use App\Modules\Site\Enums\PostStatus;
use App\Modules\Site\Models\Faq;
use App\Modules\Site\Models\KeyFigure;
use App\Modules\Site\Models\Post;
use App\Modules\Site\Models\PostCategory;
use App\Modules\Site\Models\Testimonial;
use App\Modules\Site\Support\LegalPages;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration du site public (local uniquement, via DemoSeeder).
 * Idempotent : peut être relancé sans créer de doublons.
 */
class SiteDemoSeeder extends Seeder
{
    public function run(): void
    {
        LegalPages::ensure();
        $this->figures();
        $this->testimonials();
        $this->faqs();
        $this->posts();
    }

    private function figures(): void
    {
        // Seuls les deux chiffres attestés par le CDC sont publiés ; les deux autres restent à compléter (masqués).
        $rows = [
            ['17', 'ans', 'd’expérience en mutualité et protection sociale', true],
            ['2013', null, 'formatrice depuis', true],
            [null, null, 'organisations accompagnées (à compléter)', false],
            [null, null, 'professionnels formés (à compléter)', false],
        ];
        foreach ($rows as $i => [$value, $suffix, $label, $published]) {
            KeyFigure::query()->updateOrCreate(['label' => $label], ['value' => $value, 'suffix' => $suffix, 'position' => $i + 1, 'is_published' => $published]);
        }
    }

    private function testimonials(): void
    {
        // EXEMPLES FICTIFS de démonstration (is_example = true) : à remplacer par de vrais
        // témoignages recueillis avec l'accord écrit des personnes avant la mise en ligne.
        $rows = [
            ['Mariam Ouédraogo', 'Gestionnaire', 'Mutuelle sociale Wend-Panga', 'Ouagadougou, Burkina Faso',
                'Après le certificat PCMS, j’ai repris toutes nos imputations de l’exercice. Nos états financiers ont été déposés à temps et sans remarque de la tutelle.'],
            ['Issouf Sawadogo', 'Pharmacien titulaire', 'Officine partenaire', 'Bobo-Dioulasso, Burkina Faso',
                'L’atelier sur l’accueil et le tiers payant a changé l’ambiance au comptoir. Les rejets de factures ont nettement baissé en trois mois.'],
            ['Salimata Traoré', 'Présidente', 'Union de mutuelles de santé', 'Koudougou, Burkina Faso',
                'Nous avons enfin un dossier d’agrément complet, avec des statuts conformes au règlement UEMOA. L’accompagnement a été clair et patient.'],
            ['Adama Compaoré', 'Chargé de programme protection sociale', 'Institution publique', 'Ouagadougou, Burkina Faso',
                'Une formation qui fait la différence entre assurance, assistance et mutualité, avec des cas concrets de la sous-région. Nos équipes parlent désormais le même langage.'],
            ['Rasmata Kaboré', 'Responsable des ressources humaines', 'Clinique privée', 'Ouagadougou, Burkina Faso',
                'Le team building a permis de crever des abcès anciens. La charte d’équipe signée à la fin est affichée dans tous nos services.'],
            ['Boureima Zongo', 'Trésorier', 'Mutuelle communautaire', 'Kaya, Burkina Faso',
                'Les séances du soir sur Zoom m’ont permis de suivre la formation sans quitter mon travail. Les enregistrements m’ont sauvé plus d’une fois.'],
        ];
        foreach ($rows as $i => [$name, $role, $org, $location, $quote]) {
            Testimonial::query()->updateOrCreate(['author_name' => $name], [
                'author_role' => $role, 'organization' => $org, 'location' => $location, 'quote' => $quote,
                'rating' => 5, 'position' => $i + 1, 'is_published' => true, 'is_example' => true,
            ]);
        }
    }

    private function faqs(): void
    {
        $rows = [
            ['Inscription et paiement', 'Comment payer ma formation ?', 'Par Orange Money, Moov Money, carte bancaire ou virement. Pour les formules d’accompagnement, le paiement se fait 50 % à la signature et 50 % à la fin.', true],
            ['Inscription et paiement', 'Puis-je obtenir une facture au nom de mon organisation ?', 'Oui. Indiquez le nom de votre structure lors de l’inscription ou de la demande de devis : la facture est établie à son nom et disponible dans votre espace.', false],
            ['Inscription et paiement', 'Quand mon accès est-il ouvert ?', 'Dès la confirmation de votre paiement. Vous recevez un e-mail et retrouvez la formation dans votre espace apprenant.', false],
            ['Certificats', 'Comment le certificat est-il délivré ?', 'Selon les règles de chaque programme : présence aux séances en direct (80 % pour les certificats de 12 semaines) et validation finale. Il est téléchargeable dans votre espace.', false],
            ['Certificats', 'Comment un employeur vérifie-t-il mon certificat ?', 'Chaque certificat porte un numéro unique et un QR code. Toute personne peut vérifier son authenticité sur la page « Vérifier un certificat », sans voir d’autres données personnelles.', false],
            ['Certificats', 'Les programmes sont-ils conformes au cadre régional ?', 'Oui. Les programmes sur la mutualité s’appuient sur le règlement n°07/2009/CM/UEMOA et sur les textes nationaux en vigueur.', false],
            ['Séances en direct', 'Les séances en direct sont-elles enregistrées ?', 'Oui. Chaque séance sur Zoom est enregistrée et publiée dans votre espace, pour suivre le programme en autonomie.', true],
            ['Séances en direct', 'À quelle heure ont lieu les séances ?', 'Le soir, de 19 h à 20 h (GMT, heure de Ouagadougou), deux fois par semaine selon le programme. L’heure locale de votre pays est affichée sur l’agenda.', false],
            ['Séances en direct', 'Ma connexion est faible : puis-je suivre quand même ?', 'Oui. Les vidéos sont légères et adaptées à la 3G, et les enregistrements restent disponibles si vous manquez une séance.', false],
            ['Organisations', 'Proposez-vous des tarifs de groupe pour une organisation ?', 'Oui. Les formules sectorielles et les inscriptions d’équipe bénéficient de tarifs de groupe. Demandez un devis : le premier entretien de cadrage est offert.', true],
            ['Organisations', 'Pouvez-vous intervenir dans nos locaux ?', 'Oui, à Ouagadougou, à Bobo-Dioulasso et ailleurs en Afrique de l’Ouest selon le devis, ou entièrement en ligne.', false],
            ['Organisations', 'Comment suivre la progression de nos collaborateurs ?', 'L’espace organisation affiche la progression, la présence et les certificats de chaque collaborateur inscrit, ainsi que les indicateurs d’impact de l’accompagnement.', false],
        ];
        foreach ($rows as $i => [$theme, $question, $answer, $home]) {
            Faq::query()->updateOrCreate(['question' => $question], [
                'theme' => $theme, 'answer' => $answer, 'position' => $i + 1, 'is_published' => true, 'show_on_home' => $home,
            ]);
        }
    }

    private function posts(): void
    {
        $author = User::query()->where('email', 'admin@prime.test')->first();
        $cats = [];
        foreach (['Mutualité sociale' => 'mutualite-sociale', 'Comptabilité des mutuelles' => 'comptabilite-des-mutuelles', 'Protection sociale et CSU' => 'protection-sociale-csu'] as $name => $slug) {
            $cats[$slug] = PostCategory::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'position' => count($cats) + 1]);
        }

        $rows = [
            [
                'mutualite-sociale', 'creer-une-mutuelle-sociale-les-etapes-vers-l-agrement',
                'Créer une mutuelle sociale : les étapes vers l’agrément',
                'De l’étude de faisabilité au dossier d’agrément, le chemin d’une mutuelle conforme au règlement UEMOA.',
                ['mutualité', 'agrément', 'UEMOA'], true, 3,
                '<p>Une mutuelle sociale naît d’un besoin partagé : se protéger ensemble contre la maladie et les coups durs. Mais pour durer, elle doit respecter un cadre précis, fixé dans l’espace UEMOA par le règlement n°07/2009/CM/UEMOA et précisé par les textes nationaux.</p>'
                .'<h2>Pourquoi l’agrément change tout</h2>'
                .'<p>L’agrément reconnaît officiellement la mutuelle. Il lui donne une existence juridique, rassure les adhérents et les partenaires, et ouvre la porte aux conventions avec les prestataires de soins et aux dispositifs nationaux de couverture.</p>'
                .'<h2>Les étapes clés</h2>'
                .'<h3>1. L’étude de faisabilité</h3>'
                .'<p>Qui sont les futurs adhérents ? Quels risques couvrir ? Quelle cotisation est réaliste ? L’étude répond à ces questions avec des chiffres, et sert de base à toutes les décisions suivantes.</p>'
                .'<h3>2. L’assemblée générale constitutive</h3>'
                .'<p>Les membres fondateurs adoptent les statuts et le règlement intérieur, puis élisent les organes de gestion et de contrôle.</p>'
                .'<h3>3. Des statuts conformes</h3>'
                .'<p>Objet, garanties, droits et devoirs des membres, fonctionnement des organes, gestion financière : chaque point doit respecter le règlement régional. Un écart, même mineur, peut retarder l’agrément.</p>'
                .'<h3>4. Le dossier d’agrément</h3>'
                .'<p>Il rassemble les statuts, le règlement intérieur, le procès-verbal de l’assemblée constitutive, la liste des dirigeants et l’étude de faisabilité. Il est déposé auprès de l’autorité nationale chargée de la mutualité.</p>'
                .'<blockquote>Un dossier complet dès le premier dépôt fait gagner des mois.</blockquote>'
                .'<h2>À retenir</h2>'
                .'<ul><li>Partir des besoins réels des adhérents.</li><li>Rédiger des statuts conformes au règlement n°07/2009/CM/UEMOA.</li><li>Constituer un dossier complet avant le dépôt.</li></ul>',
            ],
            [
                'comptabilite-des-mutuelles', 'comptabilite-des-mutuelles-5-erreurs-d-imputation-frequentes',
                'Comptabilité des mutuelles : 5 erreurs d’imputation fréquentes',
                'Cotisations, prestations, frais de gestion : les confusions qui faussent les états financiers selon le PCMS, et comment les corriger.',
                ['PCMS', 'comptabilité', 'états financiers'], false, 10,
                '<p>Le plan comptable des mutuelles sociales (PCMS) donne un cadre commun aux mutuelles de l’espace UEMOA. Pourtant, quelques erreurs reviennent souvent et faussent la lecture des comptes par les élus comme par la tutelle.</p>'
                .'<h2>1. Confondre cotisations encaissées et cotisations acquises</h2>'
                .'<p>Une cotisation encaissée en décembre pour l’année suivante ne doit pas gonfler le résultat de l’exercice. Elle se rattache à la période qu’elle couvre.</p>'
                .'<h2>2. Mélanger prestations et frais de gestion</h2>'
                .'<p>Les remboursements de soins et les dépenses de fonctionnement n’ont pas la même nature. Les séparer permet de suivre le ratio de prestations, indicateur clé de la santé d’une mutuelle.</p>'
                .'<h2>3. Oublier les prestations à payer</h2>'
                .'<p>Les factures de soins reçues après la clôture mais relatives à l’exercice doivent être provisionnées.</p>'
                .'<h2>4. Négliger les fonds propres et réserves</h2>'
                .'<p>Les règles de constitution des réserves sont fixées par la réglementation. Leur suivi rigoureux protège la mutuelle en cas d’année difficile.</p>'
                .'<h2>5. Ne pas rapprocher la banque chaque mois</h2>'
                .'<p>Le rapprochement bancaire mensuel détecte tôt les écarts, les doublons et les oublis.</p>'
                .'<h2>À retenir</h2>'
                .'<p>Une imputation juste, un rapprochement mensuel et un calendrier de clôture partagé suffisent à éviter la plupart des corrections de fin d’année.</p>',
            ],
            [
                'protection-sociale-csu', 'csu-amu-mutualite-qui-fait-quoi',
                'CSU, AMU, mutualité : qui fait quoi ?',
                'Assurance, assistance, services sociaux : des mots qui circulent partout, souvent confondus. Petit guide pour s’y retrouver.',
                ['CSU', 'AMU', 'protection sociale'], false, 20,
                '<p>Couverture sanitaire universelle, assurance maladie universelle, filets sociaux, mutualité : ces termes reviennent dans tous les échanges sur la santé et la protection sociale, mais ne désignent pas la même chose.</p>'
                .'<h2>La protection sociale, le cadre général</h2>'
                .'<p>Elle regroupe l’ensemble des mécanismes qui protègent les personnes face aux risques de la vie : maladie, vieillesse, accidents, chômage, pauvreté. Elle combine assurance (on cotise pour être couvert), assistance (l’État ou la solidarité aide les plus vulnérables) et services sociaux.</p>'
                .'<h2>La CSU, un objectif</h2>'
                .'<p>La couverture sanitaire universelle vise à ce que chacun accède aux soins dont il a besoin sans tomber dans la pauvreté. C’est un objectif de politique publique, pas un organisme.</p>'
                .'<h2>L’AMU, un régime</h2>'
                .'<p>L’assurance maladie universelle est l’un des outils pour atteindre la CSU : un régime obligatoire, organisé par l’État, avec ses règles d’affiliation, de cotisation et de prise en charge.</p>'
                .'<h2>La mutualité, un acteur de proximité</h2>'
                .'<p>Les mutuelles sociales, régies dans l’espace UEMOA par le règlement n°07/2009/CM/UEMOA, sont des groupements de personnes qui s’organisent pour se protéger ensemble. Elles peuvent compléter le régime obligatoire et jouer un rôle d’intermédiaire auprès des populations.</p>'
                .'<h2>À retenir</h2>'
                .'<ul><li>La CSU est l’objectif.</li><li>L’AMU est un régime public pour l’atteindre.</li><li>Les mutuelles sont des acteurs de proximité, complémentaires.</li></ul>',
            ],
        ];

        foreach ($rows as [$cat, $slug, $title, $excerpt, $tags, $featured, $daysAgo, $body]) {
            $post = Post::query()->withTrashed()->firstOrNew(['slug' => $slug]);
            $post->fill([
                'post_category_id' => $cats[$cat]->id, 'title' => $title, 'excerpt' => $excerpt, 'body' => $body,
                'tags' => $tags, 'status' => PostStatus::Published, 'published_at' => now()->subDays($daysAgo)->setTime(8, 0),
                'is_featured' => $featured,
                'cta_label' => 'Allez plus loin avec nos programmes certifiants', 'cta_url' => '/devis',
            ]);
            $post->author_id = $author?->id;
            $post->save();
        }
    }
}
