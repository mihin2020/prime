<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Database\Seeders;

use App\Models\User;
use App\Modules\Certificats\Enums\CertificateKind;
use App\Modules\Certificats\Models\CertificateTemplate;
use App\Modules\Certificats\Services\CertificateIssuer;
use App\Modules\Certificats\Services\TemplateDefaults;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Modèles par défaut (certificat, attestation de suivi) et un certificat délivré à l'apprenante de démonstration. */
class CertificatsDemoSeeder extends Seeder
{
    public function run(CertificateIssuer $issuer): void
    {
        foreach (TemplateDefaults::library() as $attrs) {
            $template = CertificateTemplate::query()->firstOrCreate(['name' => $attrs['name']], [...$attrs, 'is_active' => true]);
            // Modèles déjà présents avant l'ajout des mises en page.
            $template->update(['design' => $attrs['design']]);
        }
        foreach (['Certificat de réussite', 'Attestation de suivi'] as $name) {
            CertificateTemplate::query()->where('name', $name)->first()?->makeDefault();
        }

        $student = User::query()->where('email', 'apprenant@prime.test')->first();
        if ($student === null) {
            return;
        }

        $title = 'Introduction à la protection sociale';
        $issuer->issue($student, [
            'subject_type' => 'course',
            'subject_ulid' => $this->courseUlid($title),
            'title' => $title,
            'kind' => CertificateKind::Certificate,
            'instructor' => 'Aissata Aisha BELEM ép. SOULAMA',
            'hours' => 6.0,
            'score' => 88.0,
        ], notify: false);
    }

    /** ULID du cours s'il existe déjà (module Cours), sinon un ULID fictif stable. */
    private function courseUlid(string $title): string
    {
        if (Schema::hasTable('courses') && Schema::hasColumn('courses', 'ulid') && Schema::hasColumn('courses', 'title')) {
            $ulid = DB::table('courses')->where('title', 'like', '%'.$title.'%')->value('ulid');
            if (is_string($ulid) && $ulid !== '') {
                return $ulid;
            }
        }

        return '01JDEMO'.strtoupper(Str::substr(md5($title), 0, 19));
    }
}
