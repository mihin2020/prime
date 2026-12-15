<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Modules\Crm\Enums\OpportunityStatus;
use App\Modules\Crm\Models\Contact;
use App\Modules\Crm\Models\Opportunity;
use App\Modules\Crm\Models\Organization;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alimente le pipeline à partir des demandes de devis du module Site (CRM-01).
 * Lecture SQL de la table `quote_requests` : aucune classe du module Site n'est importée.
 */
class PipelineImporter
{
    /** @return int nombre d'opportunités créées */
    public function import(?int $onlyId = null): int
    {
        if (! Schema::hasTable('quote_requests')) {
            return 0;
        }
        $created = 0;
        $rows = DB::table('quote_requests')
            ->when($onlyId, fn ($q) => $q->where('id', $onlyId))
            ->whereNotIn('id', DB::table('crm_opportunities')->whereNotNull('quote_request_id')->select('quote_request_id'))
            ->orderBy('id')->get();

        foreach ($rows as $r) {
            DB::transaction(function () use ($r, &$created): void {
                if (Opportunity::query()->where('quote_request_id', $r->id)->exists()) {
                    return;
                }
                $org = Organization::query()->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $r->organization_name)])->first()
                    ?? Organization::query()->create([
                        'name' => $r->organization_name, 'type' => $r->organization_type, 'city' => $r->location,
                        'phone' => $r->contact_phone, 'email' => $r->contact_email,
                    ]);
                $hasContact = $org->contacts()->where('email', $r->contact_email)->exists();
                if (! $hasContact) {
                    Contact::query()->create([
                        'organization_id' => $org->id, 'name' => $r->contact_name, 'role' => $r->contact_role,
                        'phone' => $r->contact_phone, 'email' => $r->contact_email, 'is_primary' => ! $org->contacts()->exists(),
                    ]);
                }
                $status = OpportunityStatus::tryFrom((string) $r->status) ?? OpportunityStatus::New;
                $opp = Opportunity::query()->create([
                    'organization_id' => $org->id, 'quote_request_id' => $r->id, 'title' => 'Demande '.$r->reference.' : '.$r->organization_name,
                    'status' => $status, 'source' => $r->source ?: 'site', 'participants' => $r->participants,
                    'formula_slug' => $r->formula_slug, 'description' => $r->objectives, 'notes' => $r->internal_notes ?? null,
                    'meeting_at' => $r->meeting_at,
                ]);
                $opp->interactions()->create(['kind' => 'note', 'body' => 'Demande de devis '.$r->reference.' reçue par le site.', 'occurred_at' => $r->created_at ?? now()]);
                $created++;
            });
        }

        return $created;
    }
}
