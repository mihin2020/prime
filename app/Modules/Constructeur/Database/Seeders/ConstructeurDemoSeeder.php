<?php

declare(strict_types=1);

namespace App\Modules\Constructeur\Database\Seeders;

use App\Modules\Constructeur\Enums\PageStatus;
use App\Modules\Constructeur\Models\Form;
use App\Modules\Constructeur\Models\Menu;
use App\Modules\Constructeur\Models\Page;
use App\Modules\Constructeur\Support\BlockSanitizer;
use App\Modules\Constructeur\Support\MenuStore;
use Illuminate\Database\Seeder;

class ConstructeurDemoSeeder extends Seeder
{
    public function run(): void
    {
        $form = Form::query()->firstOrCreate(['name' => 'Demande d’information'], [
            'fields' => [
                ['key' => 'f0_nom', 'label' => 'Nom', 'type' => 'text', 'required' => true, 'help' => null, 'options' => []],
                ['key' => 'f1_nom', 'label' => 'Prénom', 'type' => 'text', 'required' => true, 'help' => null, 'options' => []],
                ['key' => 'f2_mail', 'label' => 'Adresse e-mail', 'type' => 'email', 'required' => true, 'help' => null, 'options' => []],
                ['key' => 'f3_tel', 'label' => 'Téléphone (WhatsApp)', 'type' => 'phone', 'required' => false, 'help' => 'Indicatif +226 par défaut.', 'options' => []],
                ['key' => 'f4_prog', 'label' => 'Certificat qui vous intéresse', 'type' => 'select', 'required' => true, 'help' => null, 'options' => ['PCMS', 'Gestion des mutuelles', 'Je ne sais pas encore']],
                ['key' => 'f5_msg', 'label' => 'Votre question', 'type' => 'textarea', 'required' => false, 'help' => null, 'options' => []],
                ['key' => 'f6_ok', 'label' => 'J’accepte que PRIME RISE ACADEMY me recontacte au sujet de ma demande.', 'type' => 'consent', 'required' => true, 'help' => null, 'options' => []],
            ],
            'submit_label' => 'Envoyer ma demande',
            'success_message' => 'Merci, votre demande est bien reçue. Nous vous répondons sous 24 h ouvrées.',
        ]);

        $step = fn (string $icon, string $title, string $text) => ['icon' => $icon, 'title' => $title, 'text' => $text, 'url' => ''];
        $blocks = [
            ['type' => 'hero', 'props' => [
                'title' => 'Notre démarche en 5 étapes',
                'subtitle' => 'Du premier échange à la remise de votre certificat : un parcours clair, accompagné à chaque étape.',
                'btn1_label' => 'Nous contacter', 'btn1_url' => '/contact', 'btn2_label' => 'Voir les certificats', 'btn2_url' => '/certificats',
            ], 'style' => ['bg' => 'gradient', 'padding' => 'lg', 'align' => 'center']],
            ['type' => 'heading', 'props' => ['title' => 'Cinq étapes, un seul objectif : votre réussite', 'subtitle' => 'Chaque étape est suivie par un formateur dédié.', 'level' => '2'], 'style' => ['align' => 'center', 'padding' => 'md']],
            ['type' => 'cards', 'props' => ['columns' => 3, 'items' => [
                $step('target', '1. Diagnostic', 'Nous analysons votre situation et vos objectifs avec vous.'),
                $step('book-open', '2. Choix du parcours', 'Nous vous orientons vers le certificat ou la formule adaptée.'),
                $step('calendar', '3. Inscription', 'Réservez votre place et choisissez votre mode de paiement.'),
                $step('video', '4. Formation en direct', 'Séances en direct sur Zoom, toutes enregistrées, avec exercices pratiques.'),
                $step('award', '5. Certification', 'Évaluation finale puis remise d’un certificat vérifiable par QR code.'),
            ]], 'style' => ['padding' => 'md']],
            ['type' => 'cta', 'props' => ['title' => 'Prêt à démarrer ?', 'text' => 'Parlez-nous de votre projet : nous vous répondons sous 24 h ouvrées.', 'label' => 'Demander des informations', 'url' => '/contact'], 'style' => ['bg' => 'navy', 'padding' => 'lg', 'align' => 'center']],
            ['type' => 'form', 'props' => ['form_id' => $form->ulid], 'style' => ['padding' => 'md']],
        ];

        $page = Page::query()->firstOrNew(['slug' => 'notre-demarche']);
        if (! $page->exists) {
            $clean = (new BlockSanitizer)->clean($blocks);
            $page->fill([
                'title' => 'Notre démarche en 5 étapes', 'status' => PageStatus::Published, 'blocks' => $clean, 'published_at' => now(),
                'seo_title' => 'Notre démarche en 5 étapes · PRIME RISE ACADEMY',
                'seo_description' => 'Découvrez le parcours PRIME RISE : diagnostic, choix du certificat, inscription, formation en direct et certification.',
            ])->save();
        }

        if (! Menu::query()->where('location', 'main')->exists()) {
            Menu::query()->create(['location' => 'main', 'items' => [
                ['label' => 'Accueil', 'url' => '/', 'external' => false, 'children' => []],
                ['label' => 'À propos', 'url' => '/a-propos', 'external' => false, 'children' => []],
                ['label' => 'Services', 'url' => '/services', 'external' => false, 'children' => []],
                ['label' => 'Formations', 'url' => '/formations', 'external' => false, 'children' => []],
                ['label' => 'Certificats', 'url' => '/certificats', 'external' => false, 'children' => []],
                ['label' => 'Offres', 'url' => '/offres', 'external' => false, 'children' => []],
                ['label' => 'Agenda', 'url' => '/agenda', 'external' => false, 'children' => []],
                ['label' => 'Blog', 'url' => '/blog', 'external' => false, 'children' => []],
                ['label' => 'Contact', 'url' => '/contact', 'external' => false, 'children' => []],
            ]]);
            MenuStore::forget();
        }
    }
}
