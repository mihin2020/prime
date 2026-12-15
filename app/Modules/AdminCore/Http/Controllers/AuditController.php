<?php

declare(strict_types=1);

namespace App\Modules\AdminCore\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Journal d'audit en lecture seule (CDC §20.10). */
class AuditController
{
    public function index(Request $request): Response
    {
        $logs = $this->filtered($request)->with('causer')->latest('id')->paginate(25)->withQueryString();

        return Inertia::render('Admin/Audit/Index', [
            'logs' => $logs->through(fn (Activity $a): array => [
                'id' => $a->id, 'module' => $a->log_name, 'event' => $a->event, 'description' => $a->description,
                'user' => $a->causer instanceof User ? ['name' => $a->causer->name, 'ulid' => $a->causer->ulid] : null,
                'subject' => $a->subject_type ? class_basename($a->subject_type).' #'.$a->subject_id : null,
                'properties' => $a->properties?->toArray() ?? [], 'created_at' => $a->created_at?->toIso8601String(),
            ]),
            'filters' => $request->only(['q', 'module', 'event', 'user', 'from', 'to']),
            'modules' => Activity::query()->whereNotNull('log_name')->distinct()->orderBy('log_name')->pluck('log_name'),
            'events' => Activity::query()->whereNotNull('event')->distinct()->orderBy('event')->pluck('event'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with('causer')->latest('id');

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Date', 'Module', 'Événement', 'Utilisateur', 'Description', 'Objet', 'Détails'], ';');
            $query->limit(10000)->each(function (Activity $a) use ($out): void {
                fputcsv($out, [$a->created_at?->toDateTimeString(), $a->log_name, $a->event, $a->causer instanceof User ? $a->causer->email : '', $a->description,
                    $a->subject_type ? class_basename($a->subject_type).' #'.$a->subject_id : '', json_encode($a->properties?->toArray() ?? [], JSON_UNESCAPED_UNICODE)], ';');
            });
            fclose($out);
        }, 'journal-audit-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request): Builder
    {
        return Activity::query()
            ->when($request->query('module'), fn (Builder $q, string $v) => $q->where('log_name', $v))
            ->when($request->query('event'), fn (Builder $q, string $v) => $q->where('event', $v))
            ->when($request->query('from'), fn (Builder $q, string $v) => $q->whereDate('created_at', '>=', $v))
            ->when($request->query('to'), fn (Builder $q, string $v) => $q->whereDate('created_at', '<=', $v))
            ->when($request->query('user'), fn (Builder $q, string $v) => $q->where('causer_type', User::class)
                ->whereIn('causer_id', User::query()->where('email', 'like', "%{$v}%")->orWhere('name', 'like', "%{$v}%")->select('id')))
            ->when($request->query('q'), fn (Builder $q, string $v) => $q->where(fn (Builder $w) => $w->where('description', 'like', "%{$v}%")->orWhere('properties', 'like', "%{$v}%")));
    }
}
