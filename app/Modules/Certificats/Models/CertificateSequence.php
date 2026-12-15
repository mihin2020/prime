<?php

declare(strict_types=1);

namespace App\Modules\Certificats\Models;

use Illuminate\Database\Eloquent\Model;

/** Compteur de numérotation par série et par année, lu sous verrou (SELECT … FOR UPDATE). */
class CertificateSequence extends Model
{
    protected $fillable = ['series', 'year', 'last_number'];

    protected function casts(): array
    {
        return ['year' => 'integer', 'last_number' => 'integer'];
    }
}
