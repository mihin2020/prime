<?php

declare(strict_types=1);

use App\Modules\Site\Support\LegalPages;
use Illuminate\Database\Migrations\Migration;

/**
 * Crée les quatre pages légales provisoires (liens du pied de page),
 * à faire valider par un juriste. Une page existante n'est jamais écrasée.
 */
return new class extends Migration
{
    public function up(): void
    {
        LegalPages::ensure();
    }

    public function down(): void
    {
        // Contenus éditoriaux : conservés.
    }
};
