<?php

declare(strict_types=1);

namespace App\Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Commerce\Services\WebhookProcessor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Réception des webhooks des prestataires (PAY-02) : corps brut transmis tel quel au contrôle de signature. */
class WebhookController extends Controller
{
    public function __invoke(Request $request, string $driver, WebhookProcessor $processor): JsonResponse
    {
        $result = $processor->handle($driver, $request->getContent(), $request->headers->all(), $request->ip());

        return response()->json(['message' => $result['message']], $result['status']);
    }
}
