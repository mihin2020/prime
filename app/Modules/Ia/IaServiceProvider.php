<?php

declare(strict_types=1);

namespace App\Modules\Ia;

use App\Core\Modules\BaseModuleServiceProvider;

/** Module IA (CourseAI) : assistants formateur et apprenant, garde-fous et journal d'usage (CDC §15.4, §20.9). */
class IaServiceProvider extends BaseModuleServiceProvider
{
    protected string $slug = 'ia';
}
