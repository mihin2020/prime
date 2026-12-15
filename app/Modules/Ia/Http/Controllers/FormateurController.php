<?php

declare(strict_types=1);

namespace App\Modules\Ia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ia\Http\Requests\GenerateRequest;
use App\Modules\Ia\Services\AiProviderRegistry;
use App\Modules\Ia\Services\AiService;
use App\Modules\Ia\Services\AiSettings;
use App\Modules\Ia\Services\DraftValidator;
use App\Modules\Ia\Services\Features;
use App\Modules\Ia\Services\Providers\AiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Atelier de génération assistée pour les formateurs : le résultat est toujours un brouillon (§15.4). */
class FormateurController extends Controller
{
    public function index(Request $request, AiSettings $settings, AiService $ai, AiProviderRegistry $registry): Response
    {
        $features = collect(Features::INSTRUCTOR)->filter(fn ($f) => $settings->featureEnabled($f))
            ->map(fn ($f) => ['key' => $f, 'label' => Features::LABELS[$f]])->values();

        return Inertia::render('Formateur/Ia/Index', [
            'enabled' => $settings->enabled(),
            'features' => $features,
            'provider' => $registry->active()->label(),
            'remaining' => $ai->remainingToday($request->user()),
            'maxInput' => $settings->maxInput(),
        ]);
    }

    public function generate(GenerateRequest $request, AiService $ai, DraftValidator $validator): JsonResponse
    {
        $feature = $request->string('feature')->toString();
        // Seul le contenu pédagogique est transmis : jamais le nom, l'e-mail ou le téléphone de l'utilisateur.
        $content = trim(implode("\n", array_filter([
            $request->filled('subject') ? 'Sujet : '.$request->string('subject') : null,
            $request->filled('audience') ? 'Public : '.$request->string('audience') : null,
            $request->filled('text') ? "Texte :\n".$request->string('text') : null,
        ])));

        try {
            $result = $ai->run($request->user(), $feature, $content);
            $payload = ['text' => $result->text];
            try {
                if ($feature === 'quiz') {
                    $payload['quiz'] = $validator->quiz($result->text);
                    $payload['text'] = $validator->quizText($payload['quiz']);
                } elseif ($feature === 'plan') {
                    $payload['plan'] = $validator->plan($result->text);
                    $payload['text'] = $validator->planText($payload['plan']);
                }
            } catch (AiException $e) {
                $ai->markInvalid($request->user(), $feature);
                throw $e;
            }
        } catch (AiException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json([
            'draft' => true,
            'feature' => $feature,
            'label' => Features::LABELS[$feature],
            'remaining' => $ai->remainingToday($request->user()),
            ...$payload,
        ]);
    }
}
