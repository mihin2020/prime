<?php

declare(strict_types=1);

namespace App\Modules\Offres\Http\Controllers\Public;

use App\Modules\Offres\Enums\PublishStatus;
use Illuminate\Http\Request;

/** Un brouillon n'est visible que par le personnel autorisé (prévisualisation, OFF-10). */
trait ChecksPreview
{
    protected function ensureVisible(Request $request, PublishStatus $status): bool
    {
        if ($status === PublishStatus::Published) {
            return false;
        }
        abort_unless($request->user()?->can('offers.offer.view') ?? false, 404);

        return true;
    }
}
