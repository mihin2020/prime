<?php

declare(strict_types=1);

namespace App\Modules\Crm\Services;

use App\Core\Settings\SettingsRepository;
use App\Modules\Crm\Enums\OpportunityStatus;
use App\Modules\Crm\Enums\QuoteStatus;
use App\Modules\Crm\Models\Quote;
use App\Modules\Crm\Notifications\QuoteDecided;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Acceptation ou refus d'un devis par le client (CRM-06, CRM-07). */
class QuoteDecisionService
{
    public function __construct(private readonly QuoteService $quotes, private readonly SettingsRepository $settings) {}

    /** @return bool faux si le devis n'est plus décidable (déjà traité, expiré ou brouillon) */
    public function accept(Quote $quote, string $name, ?string $ip): bool
    {
        return DB::transaction(function () use ($quote, $name, $ip): bool {
            $quote = Quote::query()->whereKey($quote->id)->lockForUpdate()->firstOrFail();
            if ($quote->status !== QuoteStatus::Sent || $quote->isExpired()) {
                return false;
            }
            $quote->forceFill(['status' => QuoteStatus::Accepted, 'decided_at' => now(), 'decided_by_name' => $name, 'decided_ip' => $ip])->save();
            $opp = $quote->loadMissing('opportunity')->opportunity;
            if ($opp !== null) {
                $opp->forceFill(['status' => OpportunityStatus::Won, 'closed_at' => now(), 'lost_reason' => null])->save();
                $opp->interactions()->create(['kind' => 'note', 'body' => 'Devis '.$quote->number.' accepté en ligne par '.$name.'.', 'occurred_at' => now()]);
            }
            $this->quotes->syncRequest($quote, 'won');
            $this->notifyTeam($quote);

            return true;
        });
    }

    public function refuse(Quote $quote, string $reason, ?string $ip): bool
    {
        return DB::transaction(function () use ($quote, $reason, $ip): bool {
            $quote = Quote::query()->whereKey($quote->id)->lockForUpdate()->firstOrFail();
            if ($quote->status !== QuoteStatus::Sent || $quote->isExpired()) {
                return false;
            }
            $quote->forceFill(['status' => QuoteStatus::Refused, 'decided_at' => now(), 'decided_ip' => $ip, 'refusal_reason' => $reason])->save();
            $quote->loadMissing('opportunity')->opportunity?->interactions()->create(['kind' => 'note', 'body' => 'Devis '.$quote->number.' refusé : '.$reason, 'occurred_at' => now()]);
            $this->quotes->syncRequest($quote, 'lost');
            $this->notifyTeam($quote);

            return true;
        });
    }

    /** Prévient l'équipe (adresse e-mail du site) de la décision du client. */
    private function notifyTeam(Quote $quote): void
    {
        $to = (string) $this->settings->get('email');
        if ($to !== '') {
            Notification::route('mail', $to)->notify((new QuoteDecided($quote))->afterCommit());
        }
    }
}
