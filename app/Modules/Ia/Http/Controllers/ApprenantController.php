<?php

declare(strict_types=1);

namespace App\Modules\Ia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ia\Http\Requests\AskRequest;
use App\Modules\Ia\Services\AiService;
use App\Modules\Ia\Services\AiSettings;
use App\Modules\Ia\Services\CourseContext;
use App\Modules\Ia\Services\Providers\AiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Assistant de l'apprenant : questions sur ses cours et parcours conseillé. */
class ApprenantController extends Controller
{
    public function index(Request $request, AiSettings $settings, AiService $ai, CourseContext $courses): Response
    {
        return Inertia::render('Apprenant/Ia/Index', [
            'enabled' => $settings->enabled(),
            'qa' => $settings->featureEnabled('qa'),
            'path' => $settings->featureEnabled('path'),
            'courses' => collect($courses->enrolled($request->user()))->map(fn ($c) => ['ulid' => $c['ulid'], 'title' => $c['title']])->all(),
            'remaining' => $ai->remainingToday($request->user()),
        ]);
    }

    public function ask(AskRequest $request, AiService $ai, CourseContext $courses): JsonResponse
    {
        $course = $courses->text($request->user(), $request->string('course')->toString());
        if ($course === null) {
            return response()->json(['message' => 'Vous n’êtes pas inscrit à ce cours.'], 403);
        }
        try {
            $result = $ai->run($request->user(), 'qa', $request->string('question')->toString(), $course['text'] === '' ? 'Aucun contenu de leçon disponible.' : $course['text']);
        } catch (AiException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json(['answer' => $result->text, 'course' => $course['title'], 'remaining' => $ai->remainingToday($request->user())]);
    }

    public function path(Request $request, AiService $ai, CourseContext $courses): JsonResponse
    {
        $list = fn (array $titles): string => $titles === [] ? '- (aucun)' : implode("\n", array_map(fn ($t) => '- '.$t, $titles));
        // Seuls des titres de cours sont transmis, aucune donnée personnelle.
        $content = "Cours terminés :\n".$list($courses->completedTitles($request->user()))."\nCatalogue :\n".$list($courses->catalogueTitles());

        try {
            $result = $ai->run($request->user(), 'path', $content);
        } catch (AiException $e) {
            return response()->json(['message' => $e->getMessage()], $e->status);
        }

        return response()->json(['text' => $result->text, 'remaining' => $ai->remainingToday($request->user())]);
    }
}
