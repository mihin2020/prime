<?php

declare(strict_types=1);

namespace App\Modules\LiveClass\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\LiveClass\Models\LiveEvent;
use App\Modules\LiveClass\Services\ZoomWebhook;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Webhook Zoom : validation d'URL, signature HMAC, idempotence (empreinte du corps). */
class WebhookController extends Controller
{
    public function __invoke(Request $request, ZoomWebhook $webhook): JsonResponse
    {
        $body = $request->getContent();
        $payload = json_decode($body, true);
        if (! is_array($payload) || ! is_string($payload['event'] ?? null)) {
            return response()->json(['message' => 'Corps invalide.'], 400);
        }

        // Validation d'URL : prouve seulement la connaissance du jeton secret.
        if ($payload['event'] === 'endpoint.url_validation') {
            $plain = $payload['payload']['plainToken'] ?? null;
            if (! is_string($plain) || $webhook->secret() === '') {
                return response()->json(['message' => 'Jeton secret non configuré.'], 401);
            }

            return response()->json($webhook->validationResponse($plain));
        }

        if (! $webhook->validSignature($body, $request->header('x-zm-signature'), $request->header('x-zm-request-timestamp'))) {
            return response()->json(['message' => 'Signature invalide.'], 401);
        }

        try {
            $event = LiveEvent::query()->create([
                'provider' => 'zoom',
                'event_key' => hash('sha256', $body),
                'type' => $payload['event'],
                'meeting_id' => isset($payload['payload']['object']['id']) ? (string) $payload['payload']['object']['id'] : null,
            ]);
        } catch (UniqueConstraintViolationException) {
            return response()->json(['status' => 'duplicate']);
        }

        $webhook->handle($payload, $event);

        return response()->json(['status' => $event->status]);
    }
}
