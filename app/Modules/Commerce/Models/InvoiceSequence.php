<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Models;

use Illuminate\Database\Eloquent\Model;

/** Compteur de numérotation par série et par année (INV-01), lu sous verrou. */
class InvoiceSequence extends Model
{
    protected $fillable = ['series', 'year', 'last_number'];
}
