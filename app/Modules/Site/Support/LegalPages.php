<?php

declare(strict_types=1);

namespace App\Modules\Site\Support;

use App\Modules\Site\Models\Page;

/**
 * Textes PROVISOIRES des pages légales (CDC §5.1, §20.12). Ils sont créés
 * à l'installation pour que les liens du pied de page fonctionnent, mais
 * restent à faire valider par un juriste avant le lancement (`needs_legal_review`).
 */
class LegalPages
{
    private const WARNING = '<p><strong>Texte provisoire, à faire valider par un juriste avant la mise en ligne.</strong> Les éléments entre crochets sont à compléter.</p>';

    /** Crée les pages manquantes sans écraser une page déjà modifiée. */
    public static function ensure(): void
    {
        foreach (self::defaults() as $slug => [$title, $summary, $body]) {
            Page::withTrashed()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'summary' => $summary,
                'body' => self::WARNING.$body,
                'needs_legal_review' => true,
            ]);
        }
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> */
    public static function defaults(): array
    {
        return [
            'mentions-legales' => [
                'Mentions légales',
                'Éditeur, hébergeur et propriété intellectuelle du site PRIME RISE ACADEMY.',
                '<h2>Éditeur du site</h2>'
                .'<p>PRIME RISE ACADEMY, cabinet de formation, d’accompagnement et de transformation, Ouagadougou, Burkina Faso.<br>'
                .'Forme juridique : [à compléter] · RCCM : [à compléter] · IFU : [à compléter].<br>'
                .'Directrice de la publication : Aissata Aisha BELEM épouse SOULAMA, fondatrice et gérante.<br>'
                .'Contact : +226 66 37 94 84 (téléphone et WhatsApp) · aishabelem2022@gmail.com.</p>'
                .'<h2>Hébergement</h2>'
                .'<p>Hébergeur : [nom, adresse et téléphone de l’hébergeur à compléter après son choix].</p>'
                .'<h2>Propriété intellectuelle</h2>'
                .'<p>Les textes, programmes, supports de formation, logos et visuels publiés sur ce site sont la propriété de PRIME RISE ACADEMY ou utilisés avec l’accord de leurs auteurs. Toute reproduction sans autorisation écrite est interdite.</p>'
                .'<h2>Responsabilité</h2>'
                .'<p>Les informations publiées sont fournies à titre indicatif. Les textes réglementaires cités (notamment le règlement n°07/2009/CM/UEMOA) font foi dans leur version officielle.</p>',
            ],
            'confidentialite' => [
                'Politique de confidentialité',
                'Comment PRIME RISE ACADEMY collecte, utilise et protège vos données personnelles.',
                '<h2>Responsable du traitement</h2>'
                .'<p>PRIME RISE ACADEMY, Ouagadougou, Burkina Faso, représentée par sa gérante. Contact pour toute question relative à vos données : aishabelem2022@gmail.com.</p>'
                .'<h2>Données collectées et finalités</h2>'
                .'<ul>'
                .'<li><strong>Formulaire de contact</strong> : nom, e-mail, téléphone facultatif, message, pour répondre à votre demande.</li>'
                .'<li><strong>Demande de devis</strong> : organisation, besoins, coordonnées professionnelles et créneau souhaité, pour préparer l’entretien de cadrage et le devis.</li>'
                .'<li><strong>Lettre d’information</strong> : adresse e-mail, avec votre consentement confirmé par e-mail (double confirmation).</li>'
                .'<li><strong>Compte apprenant ou organisation</strong> : identité, progression, résultats et certificats, pour délivrer les formations.</li>'
                .'<li><strong>Paiements</strong> : références de transaction ; les numéros de carte et de compte mobile sont traités par le prestataire de paiement, jamais par PRIME RISE ACADEMY.</li>'
                .'</ul>'
                .'<p>Seules les données nécessaires sont collectées. Les contenus de coaching et de diagnostic sont confidentiels.</p>'
                .'<h2>Durées de conservation</h2>'
                .'<p>Prospects non convertis : 3 ans après le dernier contact. Journaux techniques : 12 mois. Comptes inactifs : notification puis anonymisation après 3 ans. Factures : durée légale de conservation comptable. [Durées à confirmer.]</p>'
                .'<h2>Destinataires et sous-traitants</h2>'
                .'<p>Vos données sont destinées à l’équipe de PRIME RISE ACADEMY. Liste des sous-traitants (hébergeur, envoi d’e-mails, paiement, visioconférence) : [à compléter].</p>'
                .'<h2>Vos droits</h2>'
                .'<p>Vous disposez d’un droit d’accès, de rectification, de suppression et d’opposition, ainsi que du droit de retirer votre consentement à tout moment (lien de désinscription dans chaque lettre). Écrivez-nous à l’adresse ci-dessus.</p>'
                .'<h2>Cadre légal et autorité de contrôle</h2>'
                .'<p>Le traitement relève de la législation burkinabè sur la protection des données personnelles. Texte applicable et autorité compétente à confirmer : la loi n°001-2021/AN a été annoncée comme remplacée par la loi n°037-2026/ALP. [À vérifier par un juriste.]</p>'
                .'<h2>Cookies</h2>'
                .'<p>Voir notre politique cookies.</p>',
            ],
            'cgv' => [
                'Conditions générales de vente',
                'Conditions applicables aux inscriptions, formules et prestations de PRIME RISE ACADEMY.',
                '<h2>Objet</h2>'
                .'<p>Les présentes conditions s’appliquent aux formations en ligne, programmes certifiants, ateliers, accompagnements et coachings proposés par PRIME RISE ACADEMY.</p>'
                .'<h2>Prix</h2>'
                .'<p>Les prix sont indiqués en francs CFA (FCFA), toutes taxes comprises le cas échéant [régime de TVA à préciser]. Les prestations « sur devis » font l’objet d’une proposition écrite.</p>'
                .'<h2>Paiement</h2>'
                .'<p>Moyens acceptés : Orange Money, Moov Money, carte bancaire et virement. Pour les formules d’accompagnement : 50 % à la signature et 50 % à la fin, sauf échéancier prévu au devis. L’accès à une formation en ligne est ouvert après confirmation du paiement.</p>'
                .'<h2>Certificats</h2>'
                .'<p>Le certificat est délivré selon les règles propres à chaque programme (présence, évaluations, validation finale). Il est vérifiable en ligne par QR code.</p>'
                .'<h2>Annulation et report</h2>'
                .'<p>[Conditions d’annulation, de report et de remboursement à définir et à faire valider.]</p>'
                .'<h2>Droit applicable</h2>'
                .'<p>Les présentes conditions sont soumises au droit burkinabè. [Juridiction compétente à préciser.]</p>',
            ],
            'cookies' => [
                'Politique cookies',
                'Les cookies utilisés sur le site et la gestion de votre consentement.',
                '<h2>Qu’est-ce qu’un cookie ?</h2>'
                .'<p>Un cookie est un petit fichier déposé sur votre appareil lors de la visite d’un site. Aucun cookie non essentiel n’est déposé avant votre accord.</p>'
                .'<h2>Cookies utilisés</h2>'
                .'<ul>'
                .'<li><strong>Nécessaires</strong> (toujours actifs) : session, sécurité des formulaires, panier, mémorisation de votre choix de cookies.</li>'
                .'<li><strong>Mesure d’audience</strong> (avec votre accord) : statistiques de fréquentation anonymisées. [Outil à préciser.]</li>'
                .'<li><strong>Discussion en ligne</strong> (avec votre accord) : fenêtre de discussion instantanée. [Outil à préciser.]</li>'
                .'</ul>'
                .'<h2>Durée et modification de votre choix</h2>'
                .'<p>Votre choix est conservé 6 mois. Vous pouvez le modifier à tout moment avec le bouton « Gérer mes cookies » de cette page.</p>',
            ],
        ];
    }
}
