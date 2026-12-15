<?php

declare(strict_types=1);

namespace App\Modules\Ia\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Ia\Http\Requests\SettingsRequest;
use App\Modules\Ia\Models\AiUsageLog;
use App\Modules\Ia\Services\AiProviderRegistry;
use App\Modules\Ia\Services\AiSettings;
use App\Modules\Ia\Services\Features;
use App\Modules\Ia\Services\Providers\AiException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Administration de l'IA : configuration, garde-fous et rapport d'usage (§20.9). */
class AdminController extends Controller
{
    public function index(Request $request, AiSettings $s, AiProviderRegistry $registry): Response
    {
        $user = $request->user();
        $canSettings = $user->can('ia.settings.manage');
        $canUsage = $user->can('ia.usage.view');
        abort_unless($canSettings || $canUsage, 403);

        return Inertia::render('Admin/Ia/Index', [
            'canSettings' => $canSettings,
            'canUsage' => $canUsage,
            'activeProvider' => $registry->active()->label(),
            'featureLabels' => Features::LABELS,
            'settings' => $canSettings ? [
                'enabled' => $s->enabled(), 'driver' => $s->driver(),
                'anthropic_key_mask' => $s->mask('anthropic_key'), 'anthropic_model' => (string) $s->get('anthropic_model', 'claude-sonnet-5-5'),
                'openai_url' => (string) $s->get('openai_url', ''), 'openai_key_mask' => $s->mask('openai_key'), 'openai_model' => (string) $s->get('openai_model', ''),
                'limit_student' => (int) $s->get('limit_student', 20), 'limit_instructor' => (int) $s->get('limit_instructor', 60), 'limit_staff' => (int) $s->get('limit_staff', 100),
                'max_input' => $s->maxInput(), 'max_output' => $s->maxOutput(),
                'cost_in' => (float) $s->get('cost_in', 2), 'cost_out' => (float) $s->get('cost_out', 10),
                'features' => $s->features(),
            ] : null,
            'usage' => $canUsage ? $this->usage() : null,
        ]);
    }

    /** @return array<string, mixed> */
    private function usage(): array
    {
        $since = now()->subDays(29)->startOfDay();
        $base = fn () => AiUsageLog::query()->where('ai_usage_logs.created_at', '>=', $since);
        $sums = 'count(*) as requests, sum(input_tokens + output_tokens) as tokens, sum(cost_fcfa) as cost';

        return [
            'days' => 30,
            'total' => (clone $base())->selectRaw($sums)->first()?->toArray() ?? [],
            'byDay' => $base()->selectRaw("date(created_at) as label, $sums")->groupBy('label')->orderByDesc('label')->get()->toArray(),
            'byFeature' => $base()->selectRaw("feature as label, $sums")->groupBy('feature')->orderByDesc('requests')->get()
                ->map(fn ($r) => [...$r->toArray(), 'label' => Features::LABELS[$r->label] ?? $r->label])->all(),
            'byUser' => $base()->leftJoin('users', 'users.id', '=', 'ai_usage_logs.user_id')
                ->selectRaw("coalesce(users.name, 'Compte supprimé') as label, count(*) as requests, sum(input_tokens + output_tokens) as tokens, sum(cost_fcfa) as cost")
                ->groupBy('ai_usage_logs.user_id', 'users.name')->orderByDesc('requests')->limit(50)->get()->toArray(),
        ];
    }

    public function settings(SettingsRequest $request, AiSettings $s): RedirectResponse
    {
        $v = $request->validated();
        foreach (['enabled', 'driver', 'anthropic_model', 'openai_url', 'openai_model', 'limit_student', 'limit_instructor', 'limit_staff', 'max_input', 'max_output', 'cost_in', 'cost_out', 'features'] as $key) {
            $s->set($key, $v[$key] ?? null);
        }
        // Une clé laissée vide est conservée ; elle n'est jamais renvoyée au navigateur.
        foreach (AiSettings::SECRET_KEYS as $key) {
            if (! empty($v[$key])) {
                $s->set($key, $v[$key]);
            }
        }
        activity('ia')->causedBy($request->user())->log('settings.updated');

        return back()->with('success', 'Configuration de l’IA enregistrée.');
    }

    public function test(AiProviderRegistry $registry): RedirectResponse
    {
        $provider = $registry->active();
        try {
            $provider->generate('Réponds uniquement par le mot OK.', 'Test de connexion.', 20, 'test');
        } catch (AiException $e) {
            return back()->with('error', 'Test échoué ('.$provider->label().') : '.$e->getMessage());
        }

        return back()->with('success', 'Connexion réussie avec le pilote : '.$provider->label().'.');
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('ia.usage.view'), 403);
        $safe = fn (?string $v): string => ($v !== null && $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true)) ? "'".$v : (string) $v;

        return response()->streamDownload(function () use ($safe): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Utilisateur', 'Fonctionnalité', 'Fournisseur', 'Statut', 'Jetons entrée', 'Jetons sortie', 'Coût estimé (FCFA)'], ';');
            AiUsageLog::query()->leftJoin('users', 'users.id', '=', 'ai_usage_logs.user_id')
                ->orderByDesc('ai_usage_logs.id')->select('ai_usage_logs.*', 'users.name as user_name')->limit(50000)
                ->each(function ($r) use ($out, $safe): void {
                    fputcsv($out, [$r->created_at?->format('Y-m-d H:i'), $safe($r->user_name), $r->feature, $r->provider, $r->status, $r->input_tokens, $r->output_tokens, $r->cost_fcfa], ';');
                });
            fclose($out);
        }, 'usage-ia-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
