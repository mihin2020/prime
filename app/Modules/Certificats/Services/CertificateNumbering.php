<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Services;

use App\Modules\Certificats\Models\CertificateSequence;
use Illuminate\Support\Facades\DB;

/**
 * Numérotation continue des certificats par année (PRA-CERT-2027-00001).
 * La ligne de compteur est verrouillée (SELECT … FOR UPDATE) jusqu'à la fin de la
 * transaction englobante : deux délivrances simultanées ne peuvent pas obtenir le même numéro.
 */
class CertificateNumbering
{
    public const SERIES = 'PRA-CERT';

    /** @return array{number: string, year: int, sequence: int} */
    public function next(int $year, string $series = self::SERIES): array
    {
        return DB::transaction(function () use ($series, $year): array {
            CertificateSequence::query()->insertOrIgnore([
                'series' => $series, 'year' => $year, 'last_number' => 0, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $counter = CertificateSequence::query()->where(['series' => $series, 'year' => $year])->lockForUpdate()->firstOrFail();
            $next = $counter->last_number + 1;
            $counter->update(['last_number' => $next]);

            return ['number' => sprintf('%s-%d-%05d', $series, $year, $next), 'year' => $year, 'sequence' => $next];
        });
    }
}
