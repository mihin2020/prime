<?php

declare(strict_types=1);

namespace App\Core\Support;

use HTMLPurifier_HTMLDefinition;
use Stevebauman\Purify\Definitions\Definition;
use Stevebauman\Purify\Definitions\Html5Definition;

/** HTML5 plus le plein écran des vidéos intégrées (les adresses d'iframe restent limitées par la configuration). */
class PurifyDefinition implements Definition
{
    public static function apply(HTMLPurifier_HTMLDefinition $definition): void
    {
        Html5Definition::apply($definition);
        $definition->addAttribute('iframe', 'allowfullscreen', 'Bool');
    }
}
