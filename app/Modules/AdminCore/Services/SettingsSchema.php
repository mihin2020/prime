<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Services;

/**
 * Description des paramètres modifiables (CDC §13.4) : groupe, type, secret éventuel.
 * `store` : clé réelle en base quand elle diffère du nom du champ. L'envoi des e-mails se règle dans le fichier .env.
 */
class SettingsSchema
{
    /** @return array<string, array{label: string, fields: array<string, array{label: string, type: string, secret?: bool, store?: string}>}> */
    public static function groups(): array
    {
        return [
            'identity' => ['label' => 'Identité du site', 'fields' => [
                'logo_with_name' => ['label' => 'Afficher le nom du site à côté du logo', 'type' => 'boolean'],
                'site_name' => ['label' => 'Nom du site', 'type' => 'text'],
                'motto' => ['label' => 'Devise (pied de page et connexion)', 'type' => 'text'],
                'tagline' => ['label' => 'Slogan', 'type' => 'text'],
                'phone' => ['label' => 'Téléphone', 'type' => 'text'],
                'whatsapp' => ['label' => 'WhatsApp (numéro international sans +)', 'type' => 'text'],
                'email' => ['label' => 'E-mail de contact', 'type' => 'email'],
                'address' => ['label' => 'Adresse', 'type' => 'text'],
                'facebook' => ['label' => 'Facebook (URL)', 'type' => 'url'],
                'linkedin' => ['label' => 'LinkedIn (URL)', 'type' => 'url'],
                'youtube' => ['label' => 'YouTube (URL)', 'type' => 'url'],
                'instagram' => ['label' => 'Instagram (URL)', 'type' => 'url'],
            ]],
            'legal' => ['label' => 'Légal et facturation', 'fields' => [
                'legal_name' => ['label' => 'Raison sociale', 'store' => 'commerce.legal_name', 'type' => 'text'],
                'legal_address' => ['label' => 'Adresse du siège', 'store' => 'commerce.legal_address', 'type' => 'text'],
                'ifu' => ['label' => 'IFU', 'store' => 'commerce.legal_ifu', 'type' => 'text'],
                'rccm' => ['label' => 'RCCM', 'store' => 'commerce.legal_rccm', 'type' => 'text'],
                'vat_rate' => ['label' => 'Taux de TVA (%)', 'store' => 'commerce.tax_rate', 'type' => 'number'],
            ]],
            'seo' => ['label' => 'Référencement (SEO)', 'fields' => [
                'seo_title' => ['label' => 'Titre par défaut', 'type' => 'text'],
                'seo_description' => ['label' => 'Description par défaut', 'type' => 'textarea'],
            ]],
            'auth' => ['label' => 'Connexion avec Google', 'fields' => [
                'google_login_enabled' => ['label' => 'Permettre aux apprenants de se connecter et de s’inscrire avec Google', 'type' => 'boolean'],
                'google_login_client_id' => ['label' => 'Identifiant client Google', 'type' => 'text'],
                'google_login_client_secret' => ['label' => 'Secret client Google', 'type' => 'password', 'secret' => true],
            ]],
            'maintenance' => ['label' => 'Maintenance', 'fields' => [
                'maintenance_enabled' => ['label' => 'Activer le mode maintenance', 'type' => 'boolean'],
                'maintenance_message' => ['label' => 'Message affiché', 'type' => 'textarea'],
            ]],
        ];
    }

    /** @return array<string, array{label: string, type: string, secret?: bool, store?: string, group: string}> */
    public static function flat(): array
    {
        $out = [];
        foreach (self::groups() as $group => $def) {
            foreach ($def['fields'] as $key => $field) {
                $out[$key] = [...$field, 'group' => $group];
            }
        }

        return $out;
    }
}
