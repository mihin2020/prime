<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organisation\Services\Insights;
use App\Modules\Organisation\Services\OrganizationContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Téléchargement des attestations des collaborateurs de SON organisation uniquement. */
class CertificateController extends Controller
{
    public function download(Request $request, string $certificate, OrganizationContext $context, Insights $insights): Response
    {
        $org = $context->require($request->user());
        $modelClass = 'App\\Modules\\Certificats\\Models\\Certificate';
        $rendererClass = 'App\\Modules\\Certificats\\Services\\CertificateRenderer';
        abort_unless(class_exists($modelClass) && class_exists($rendererClass), 404);

        $model = $modelClass::query()->where('ulid', $certificate)->whereIn('user_id', $insights->memberUserIds($org))->firstOrFail();
        abort_unless($model->isValid(), 403, 'Cette attestation a été révoquée.');

        return response(app($rendererClass)->contents($model), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$model->fileName().'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
