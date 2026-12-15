<?php

declare(strict_types=1);

namespace App\Modules\Metier;

use App\Core\Modules\BaseModuleServiceProvider;

/** Module « Services métier » (CDC §16.3 à §16.8). */
class MetierServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'metier';
}
