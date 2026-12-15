<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

/** Modèles d'e-mails fournis par défaut (CDC §12.2). Le lien de visioconférence n'y figure jamais. */
class DefaultTemplates
{
    public const VARIABLES = [
        'prenom' => 'Prénom du destinataire',
        'nom' => 'Prénom et nom du destinataire',
        'programme' => 'Programme',
        'cohorte' => 'Cohorte',
        'seance' => 'Titre de la séance',
        'date' => 'Date de la séance',
        'heure' => 'Heure de début (GMT)',
        'ancienne_date' => 'Ancienne date (report)',
        'lien_espace' => 'Lien vers l’espace apprenant',
        'lien_whatsapp' => 'Lien WhatsApp de la formation',
        'sujet' => 'Sujet du ticket',
        'site' => 'Nom du site',
    ];

    /** @return array<string, array{name: string, subject: string, body: string, variables: list<string>}> */
    public static function all(): array
    {
        $session = ['prenom', 'programme', 'cohorte', 'seance', 'date', 'heure', 'lien_espace', 'lien_whatsapp', 'site'];

        return [
            'welcome' => [
                'name' => 'Bienvenue',
                'subject' => 'Bienvenue sur {{site}}',
                'body' => "Bonjour {{prenom}},\n\nVotre compte est activé. Retrouvez vos formations, vos séances en direct et vos certificats dans votre espace : {{lien_espace}}\n\nÀ très vite,\nL'équipe {{site}}",
                'variables' => ['prenom', 'nom', 'lien_espace', 'site'],
            ],
            'session_reminder_24h' => [
                'name' => 'Rappel de séance (24 h avant)',
                'subject' => 'Demain : {{seance}} ({{programme}})',
                'body' => "Bonjour {{prenom}},\n\nRappel : la séance « {{seance}} » de la cohorte {{cohorte}} a lieu le {{date}} à {{heure}} (GMT).\n\nLe lien de connexion est disponible dans votre espace apprenant, 15 minutes avant le début : {{lien_espace}}\n\n{{lien_whatsapp}}\n\nL'équipe {{site}}",
                'variables' => $session,
            ],
            'session_reminder_1h' => [
                'name' => 'Rappel de séance (1 h avant)',
                'subject' => 'Dans une heure : {{seance}}',
                'body' => "Bonjour {{prenom}},\n\nLa séance « {{seance}} » commence à {{heure}} (GMT). Rejoignez-la depuis votre espace apprenant : {{lien_espace}}\n\n{{lien_whatsapp}}\n\nL'équipe {{site}}",
                'variables' => $session,
            ],
            'session_rescheduled' => [
                'name' => 'Report de séance',
                'subject' => 'Séance reportée : {{seance}}',
                'body' => "Bonjour {{prenom}},\n\nLa séance « {{seance}} » de la cohorte {{cohorte}}, prévue le {{ancienne_date}}, est reportée au {{date}} à {{heure}} (GMT).\n\nVotre calendrier est à jour dans votre espace : {{lien_espace}}\n\nL'équipe {{site}}",
                'variables' => [...$session, 'ancienne_date'],
            ],
        ];
    }
}
