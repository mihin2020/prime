<?php

declare(strict_types=1);

namespace App\Modules\Organisation\Services;

use App\Core\Contracts\PurchasableResolver;
use App\Modules\Organisation\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Suivi de l'organisation : lecture SQL (gardée par Schema::hasTable) des tables des autres modules,
 * toujours restreinte aux utilisateurs et aux commandes de CETTE organisation.
 */
class Insights
{
    /** @return array<int, int> identifiants utilisateurs des collaborateurs actifs */
    public function memberUserIds(Organization $org): array
    {
        return $org->members()->where('status', 'active')->whereNotNull('user_id')->pluck('user_id')->map(fn ($i) => (int) $i)->all();
    }

    /** @return array<int, int> propriétaire et administrateurs actifs (acheteurs possibles) */
    public function buyerIds(Organization $org): array
    {
        return array_values(array_unique([$org->owner_user_id, ...$org->members()->where('role', 'admin')->where('status', 'active')->whereNotNull('user_id')->pluck('user_id')->map(fn ($i) => (int) $i)->all()]));
    }

    /** @return array<string, mixed> */
    public function summary(Organization $org): array
    {
        $members = $org->members()->orderBy('name')->get();
        $userIds = $this->memberUserIds($org);
        $rows = $this->learners($members->where('status', 'active')->whereNotNull('user_id'), $userIds);
        $withAttendance = array_filter(array_column($rows, 'attendance_rate'), fn ($v) => $v !== null);
        $withProgress = array_filter(array_column($rows, 'progress'), fn ($v) => $v !== null);

        return [
            'organization' => ['name' => $org->name, 'sector' => $org->sector, 'city' => $org->city],
            'counts' => [
                'members' => $members->count(), 'active' => $members->where('status', 'active')->count(), 'invited' => $members->where('status', 'invited')->count(),
                'certificates' => $this->certificateCount($userIds),
                'seats_available' => $org->seats()->where('status', 'available')->count(),
            ],
            'avg_attendance' => $withAttendance === [] ? null : (int) round(array_sum($withAttendance) / count($withAttendance)),
            'avg_progress' => $withProgress === [] ? null : (int) round(array_sum($withProgress) / count($withProgress)),
            'has_attendance' => Schema::hasTable('cohort_attendances'),
            'has_progress' => Schema::hasTable('course_enrollments'),
            'learners' => $rows,
            'missions' => $this->missions($org),
            'unpaid_orders' => $this->orders($org)['unpaid'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function learners($members, array $userIds): array
    {
        $attendance = [];
        if ($userIds !== [] && Schema::hasTable('cohort_attendances')) {
            foreach (DB::table('cohort_attendances')->whereIn('user_id', $userIds)->selectRaw('user_id, COUNT(*) as total, SUM(present) as present')->groupBy('user_id')->get() as $r) {
                $attendance[(int) $r->user_id] = $r->total > 0 ? (int) round(100 * $r->present / $r->total) : null;
            }
        }
        $progress = [];
        $courses = [];
        if ($userIds !== [] && Schema::hasTable('course_enrollments')) {
            foreach (DB::table('course_enrollments')->whereIn('user_id', $userIds)->selectRaw('user_id, AVG(progress_percent) as avg_p, COUNT(*) as n')->groupBy('user_id')->get() as $r) {
                $progress[(int) $r->user_id] = (int) round((float) $r->avg_p);
                $courses[(int) $r->user_id] = (int) $r->n;
            }
        }
        $cohorts = [];
        if ($userIds !== [] && Schema::hasTable('cohort_enrollments')) {
            foreach (DB::table('cohort_enrollments')->whereIn('user_id', $userIds)->where('status', 'active')->selectRaw('user_id, COUNT(*) as n')->groupBy('user_id')->get() as $r) {
                $cohorts[(int) $r->user_id] = (int) $r->n;
            }
        }
        $certs = [];
        if ($userIds !== [] && Schema::hasTable('certificates')) {
            foreach (DB::table('certificates')->whereIn('user_id', $userIds)->where('status', 'valid')->selectRaw('user_id, COUNT(*) as n')->groupBy('user_id')->get() as $r) {
                $certs[(int) $r->user_id] = (int) $r->n;
            }
        }

        return $members->map(fn ($m) => [
            'id' => $m->ulid, 'name' => $m->name, 'email' => $m->email,
            'cohorts' => $cohorts[$m->user_id] ?? 0, 'courses' => $courses[$m->user_id] ?? 0,
            'attendance_rate' => $attendance[$m->user_id] ?? null, 'progress' => $progress[$m->user_id] ?? null,
            'certificates' => $certs[$m->user_id] ?? 0,
        ])->values()->all();
    }

    private function certificateCount(array $userIds): int
    {
        return $userIds !== [] && Schema::hasTable('certificates') ? DB::table('certificates')->whereIn('user_id', $userIds)->where('status', 'valid')->count() : 0;
    }

    /** @return array<int, array<string, mixed>> */
    public function certificates(Organization $org): array
    {
        $userIds = $this->memberUserIds($org);
        if ($userIds === [] || ! Schema::hasTable('certificates')) {
            return [];
        }

        return DB::table('certificates')->whereIn('user_id', $userIds)->where('status', 'valid')->orderByDesc('issued_at')->get(['ulid', 'number', 'title', 'holder_name', 'issued_at'])
            ->map(fn ($c) => ['id' => $c->ulid, 'number' => $c->number, 'title' => $c->title, 'holder' => $c->holder_name, 'issued_at' => (string) $c->issued_at])->all();
    }

    /** @return array{orders: array<int, array<string, mixed>>, invoices: array<int, array<string, mixed>>, unpaid: int} */
    public function orders(Organization $org): array
    {
        if (! Schema::hasTable('orders')) {
            return ['orders' => [], 'invoices' => [], 'unpaid' => 0];
        }
        $buyers = $this->buyerIds($org);
        $orders = DB::table('orders')->whereIn('user_id', $buyers)->orderByDesc('id')->limit(50)->get();
        $unpaid = $orders->filter(fn ($o) => in_array($o->status, ['pending', 'pending_payment', 'awaiting_payment', 'partially_paid'], true))->count();
        $invoices = [];
        if (Schema::hasTable('invoices') && $orders->isNotEmpty()) {
            $invoices = DB::table('invoices')->whereIn('order_id', $orders->pluck('id'))->orderByDesc('id')->get()
                ->map(fn ($i) => ['id' => $i->ulid, 'number' => $i->number, 'type' => $i->type, 'total' => (int) $i->total_amount, 'issued_at' => (string) $i->issued_at, 'mine' => false, 'user_id' => (int) $i->user_id])->all();
        }

        return [
            'orders' => $orders->map(fn ($o) => ['id' => $o->ulid, 'reference' => $o->reference, 'status' => $o->status, 'total' => (int) $o->total_amount, 'paid' => (int) $o->paid_amount, 'created_at' => (string) $o->created_at])->all(),
            'invoices' => $invoices, 'unpaid' => $unpaid,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function quotes(Organization $org): array
    {
        if (! Schema::hasTable('crm_quotes') || ! Schema::hasTable('crm_organizations')) {
            return [];
        }

        return DB::table('crm_quotes')->join('crm_organizations', 'crm_organizations.id', '=', 'crm_quotes.organization_id')
            ->where('crm_organizations.user_id', $org->owner_user_id)->where('crm_quotes.status', '!=', 'draft')
            ->orderByDesc('crm_quotes.id')->get(['crm_quotes.number', 'crm_quotes.title', 'crm_quotes.status', 'crm_quotes.total_amount', 'crm_quotes.valid_until', 'crm_quotes.token'])
            ->map(fn ($q) => ['number' => $q->number, 'title' => $q->title, 'status' => $q->status, 'total' => (int) $q->total_amount, 'valid_until' => (string) $q->valid_until, 'url' => route('devis.client', ['token' => $q->token])])->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function missions(Organization $org): array
    {
        if (! Schema::hasTable('crm_missions') || ! Schema::hasTable('crm_organizations')) {
            return [];
        }
        $missions = DB::table('crm_missions')->join('crm_organizations', 'crm_organizations.id', '=', 'crm_missions.organization_id')
            ->where('crm_organizations.user_id', $org->owner_user_id)->orderByDesc('crm_missions.id')
            ->get(['crm_missions.id', 'crm_missions.title', 'crm_missions.status', 'crm_missions.starts_on', 'crm_missions.ends_on']);
        $steps = Schema::hasTable('crm_mission_steps') ? DB::table('crm_mission_steps')->whereIn('mission_id', $missions->pluck('id'))->orderBy('position')->get()->groupBy('mission_id') : collect();

        return $missions->map(fn ($m) => [
            'title' => $m->title, 'status' => $m->status, 'starts_on' => $m->starts_on, 'ends_on' => $m->ends_on,
            'steps' => ($steps[$m->id] ?? collect())->map(fn ($s) => ['title' => $s->title, 'done' => $s->done_at !== null])->values()->all(),
        ])->all();
    }

    /** @return array<string, array<int, array<string, mixed>>> cohortes et cours ouverts à l'achat de groupe */
    public function catalogue(): array
    {
        $resolver = app(PurchasableResolver::class);
        $out = ['cohorts' => [], 'courses' => []];
        if ($resolver->has('cohort') && Schema::hasTable('cohorts') && Schema::hasTable('programmes')) {
            $rows = DB::table('cohorts')->join('programmes', 'programmes.id', '=', 'cohorts.programme_id')->where('cohorts.status', 'open')->whereNull('cohorts.deleted_at')
                ->orderBy('cohorts.starts_on')->limit(40)->get(['cohorts.ulid', 'cohorts.name', 'cohorts.starts_on', 'programmes.title']);
            foreach ($rows as $r) {
                $item = $resolver->find('cohort', $r->ulid);
                if ($item?->isPurchasable()) {
                    $out['cohorts'][] = ['ulid' => $r->ulid, 'title' => $r->title.' : '.$r->name, 'starts_on' => (string) $r->starts_on, 'price' => $item->purchasablePrice()];
                }
            }
        }
        if ($resolver->has('course') && Schema::hasTable('courses')) {
            $rows = DB::table('courses')->where('status', 'published')->when(Schema::hasColumn('courses', 'deleted_at'), fn ($q) => $q->whereNull('deleted_at'))->orderBy('title')->limit(40)->get(['ulid', 'title']);
            foreach ($rows as $r) {
                $item = $resolver->find('course', $r->ulid);
                if ($item?->isPurchasable()) {
                    $out['courses'][] = ['ulid' => $r->ulid, 'title' => $r->title, 'starts_on' => null, 'price' => $item->purchasablePrice()];
                }
            }
        }

        return $out;
    }
}
